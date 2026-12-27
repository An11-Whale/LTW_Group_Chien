<?php

declare(strict_types=1);

namespace Modules\CRM\Domain;

use Modules\CRM\Models\Opportunity;

/**
 * State Machine quản lý vòng đời giai đoạn Cơ hội (CRM-MF-03 / CRM-RQ-CORE-03 / CRM-AC-03).
 *
 * - Không phụ thuộc kiểu ENUM CSDL; mọi giai đoạn là chuỗi chuẩn hóa từ Opportunity::STAGE_*.
 * - Kiểm tra optimistic locking (`version`) trước mọi chuyển bước để trả 409 Conflict khi sửa đồng thời.
 * - Bắt buộc có căn cứ (`evidence_reason`) khi chuyển sang `won` hoặc `lost`.
 * - Mở lại cơ hội (`reopen`) phải đi qua luồng riêng để bảo toàn lịch sử kết quả cũ và tăng `reopened_count`.
 */
final class OpportunityStageMachine
{
    /**
     * Bảng chuyển giai đoạn hợp lệ trong luồng thông thường.
     * Cơ hội đã đóng (`won`/`lost`) không chuyển trực tiếp mà phải gọi `validateReopen()`.
     *
     * @var array<string, list<string>>
     */
    public const ALLOWED_TRANSITIONS = [
        Opportunity::STAGE_DISCOVERY => [
            Opportunity::STAGE_PROPOSAL,
            Opportunity::STAGE_NEGOTIATION,
            Opportunity::STAGE_LOST,
        ],
        Opportunity::STAGE_PROPOSAL => [
            Opportunity::STAGE_DISCOVERY,
            Opportunity::STAGE_NEGOTIATION,
            Opportunity::STAGE_WON,
            Opportunity::STAGE_LOST,
        ],
        Opportunity::STAGE_NEGOTIATION => [
            Opportunity::STAGE_PROPOSAL,
            Opportunity::STAGE_WON,
            Opportunity::STAGE_LOST,
        ],
        Opportunity::STAGE_WON => [],
        Opportunity::STAGE_LOST => [],
    ];

    /**
     * Các giai đoạn được phép chọn khi mở lại (reopen) một cơ hội đã đóng.
     *
     * @var list<string>
     */
    public const REOPEN_TARGET_STAGES = [
        Opportunity::STAGE_DISCOVERY,
        Opportunity::STAGE_PROPOSAL,
        Opportunity::STAGE_NEGOTIATION,
    ];

    /**
     * Siêu dữ liệu hiển thị cho các giai đoạn (xác suất mặc định là giá trị tạm chờ chốt G0).
     *
     * @return array<string, array{label: string, default_probability: int, is_closed: bool, badge_class: string}>
     */
    public static function stagesMetadata(): array
    {
        return [
            Opportunity::STAGE_DISCOVERY => [
                'label' => 'Khảo sát',
                'default_probability' => 20,
                'is_closed' => false,
                'badge_class' => 'bg-sky-100 text-sky-800',
            ],
            Opportunity::STAGE_PROPOSAL => [
                'label' => 'Đề xuất',
                'default_probability' => 50,
                'is_closed' => false,
                'badge_class' => 'bg-indigo-100 text-indigo-800',
            ],
            Opportunity::STAGE_NEGOTIATION => [
                'label' => 'Đàm phán',
                'default_probability' => 75,
                'is_closed' => false,
                'badge_class' => 'bg-amber-100 text-amber-800',
            ],
            Opportunity::STAGE_WON => [
                'label' => 'Thắng',
                'default_probability' => 100,
                'is_closed' => true,
                'badge_class' => 'bg-emerald-100 text-emerald-800',
            ],
            Opportunity::STAGE_LOST => [
                'label' => 'Thua',
                'default_probability' => 0,
                'is_closed' => true,
                'badge_class' => 'bg-rose-100 text-rose-800',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public function allowedNextStages(string $currentStage): array
    {
        return self::ALLOWED_TRANSITIONS[$currentStage] ?? [];
    }

    public function validateTransition(
        Opportunity $opportunity,
        string $toStage,
        int $expectedVersion,
        ?string $evidenceReason = null,
    ): StageTransitionResult {
        if (! $opportunity->matchesVersion($expectedVersion)) {
            return StageTransitionResult::reject(
                httpStatus: 409,
                errorCode: 'VERSION_CONFLICT',
                message: sprintf(
                    'Hồ sơ cơ hội đã thay đổi bởi người khác (phiên bản gửi lên: %d, hiện tại: %d). Vui lòng tải lại dữ liệu trước khi chuyển giai đoạn.',
                    $expectedVersion,
                    (int) $opportunity->version,
                ),
            );
        }

        if (! in_array($toStage, Opportunity::STAGES, true)) {
            return StageTransitionResult::reject(
                httpStatus: 422,
                errorCode: 'INVALID_STAGE',
                message: 'Giai đoạn đích không hợp lệ.',
            );
        }

        if ($opportunity->stage === $toStage) {
            return StageTransitionResult::reject(
                httpStatus: 422,
                errorCode: 'SAME_STAGE',
                message: 'Cơ hội đang ở đúng giai đoạn này.',
            );
        }

        if ($opportunity->isClosed()) {
            return StageTransitionResult::reject(
                httpStatus: 422,
                errorCode: 'USE_REOPEN_ACTION',
                message: 'Cơ hội đã đóng (Thắng/Thua). Vui lòng dùng chức năng Mở lại cơ hội (Reopen) kèm lý do để giữ lịch sử kết quả cũ.',
            );
        }

        if (! in_array($toStage, $this->allowedNextStages((string) $opportunity->stage), true)) {
            return StageTransitionResult::reject(
                httpStatus: 422,
                errorCode: 'TRANSITION_NOT_ALLOWED',
                message: sprintf(
                    'Không được phép chuyển trực tiếp từ giai đoạn "%s" sang "%s".',
                    $opportunity->stage,
                    $toStage,
                ),
            );
        }

        if (in_array($toStage, Opportunity::CLOSED_STAGES, true) && trim((string) $evidenceReason) === '') {
            return StageTransitionResult::reject(
                httpStatus: 422,
                errorCode: 'EVIDENCE_REQUIRED',
                message: 'Bắt buộc nhập căn cứ/lý do khi xác nhận cơ hội Thắng hoặc Thua (CRM-AC-03).',
            );
        }

        return StageTransitionResult::allow();
    }

    public function validateReopen(
        Opportunity $opportunity,
        string $targetStage,
        int $expectedVersion,
        ?string $reopenReason,
    ): StageTransitionResult {
        if (! $opportunity->matchesVersion($expectedVersion)) {
            return StageTransitionResult::reject(
                httpStatus: 409,
                errorCode: 'VERSION_CONFLICT',
                message: sprintf(
                    'Hồ sơ cơ hội đã thay đổi bởi người khác (phiên bản gửi lên: %d, hiện tại: %d). Vui lòng tải lại trước khi mở lại cơ hội.',
                    $expectedVersion,
                    (int) $opportunity->version,
                ),
            );
        }

        if (! $opportunity->isClosed()) {
            return StageTransitionResult::reject(
                httpStatus: 422,
                errorCode: 'OPPORTUNITY_NOT_CLOSED',
                message: 'Chỉ được mở lại cơ hội đang ở trạng thái Thắng hoặc Thua.',
            );
        }

        if (! in_array($targetStage, self::REOPEN_TARGET_STAGES, true)) {
            return StageTransitionResult::reject(
                httpStatus: 422,
                errorCode: 'INVALID_REOPEN_STAGE',
                message: 'Giai đoạn mở lại phải thuộc nhóm đang mở (discovery, proposal hoặc negotiation).',
            );
        }

        if (trim((string) $reopenReason) === '') {
            return StageTransitionResult::reject(
                httpStatus: 422,
                errorCode: 'REOPEN_REASON_REQUIRED',
                message: 'Bắt buộc nhập lý do mở lại cơ hội để lưu lịch sử đối chiếu với kết quả cũ.',
            );
        }

        return StageTransitionResult::allow();
    }
}
