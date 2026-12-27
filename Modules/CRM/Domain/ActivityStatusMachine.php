<?php

declare(strict_types=1);

namespace Modules\CRM\Domain;

use Modules\CRM\Models\Activity;

/**
 * State Machine quản lý vòng đời Hoạt động chăm sóc (CRM-MF-04 / CRM-RQ-CORE-04 / CRM-AC-04).
 *
 * - Không phụ thuộc kiểu ENUM CSDL; mọi trạng thái/loại hoạt động là chuỗi chuẩn hóa từ Activity::*.
 * - CRM-AC-04: Tuyệt đối KHÔNG tự động chuyển sang `completed` khi đến hoặc quá `due_at`.
 * - Hoàn thành bắt buộc ghi `outcome`; hủy/chuyển giao bắt buộc ghi lý do.
 * - Hỗ trợ tạo `reminder_key` định danh nhất quán để chống tạo nhắc việc trùng lặp khi cron chạy lại.
 */
final class ActivityStatusMachine
{
    /**
     * @var array<string, list<string>>
     */
    public const ALLOWED_TRANSITIONS = [
        Activity::STATUS_SCHEDULED => [
            Activity::STATUS_COMPLETED,
            Activity::STATUS_CANCELLED,
        ],
        Activity::STATUS_COMPLETED => [],
        Activity::STATUS_CANCELLED => [],
    ];

    /**
     * @return array<string, array{label: string, badge_class: string}>
     */
    public static function statusesMetadata(): array
    {
        return [
            Activity::STATUS_SCHEDULED => [
                'label' => 'Dự kiến',
                'badge_class' => 'bg-blue-100 text-blue-800',
            ],
            Activity::STATUS_COMPLETED => [
                'label' => 'Hoàn thành',
                'badge_class' => 'bg-emerald-100 text-emerald-800',
            ],
            Activity::STATUS_CANCELLED => [
                'label' => 'Đã hủy',
                'badge_class' => 'bg-slate-200 text-slate-700',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function typesMetadata(): array
    {
        return [
            Activity::TYPE_CALL => 'Gọi điện',
            Activity::TYPE_MEETING => 'Họp / Gặp mặt',
            Activity::TYPE_REMINDER => 'Nhắc việc',
            Activity::TYPE_EMAIL => 'Email chăm sóc',
            Activity::TYPE_TASK => 'Tác vụ khác',
        ];
    }

    public function validateComplete(
        Activity $activity,
        int $expectedVersion,
        ?string $outcome,
        bool $isAutomatedTrigger = false,
    ): StageTransitionResult {
        if ($isAutomatedTrigger) {
            return StageTransitionResult::reject(
                httpStatus: 422,
                errorCode: 'AUTO_COMPLETE_FORBIDDEN',
                message: 'Không được tự động đánh dấu hoàn thành hoạt động chỉ vì đã đến lịch nhắc (CRM-AC-04).',
            );
        }

        if (! $activity->matchesVersion($expectedVersion)) {
            return StageTransitionResult::reject(
                httpStatus: 409,
                errorCode: 'VERSION_CONFLICT',
                message: sprintf(
                    'Hoạt động đã được cập nhật bởi phiên khác (phiên bản gửi lên: %d, hiện tại: %d). Vui lòng tải lại.',
                    $expectedVersion,
                    (int) $activity->version,
                ),
            );
        }

        if ($activity->status !== Activity::STATUS_SCHEDULED) {
            return StageTransitionResult::reject(
                httpStatus: 422,
                errorCode: 'ACTIVITY_NOT_SCHEDULED',
                message: 'Chỉ được hoàn thành hoạt động đang ở trạng thái Dự kiến (scheduled).',
            );
        }

        if (trim((string) $outcome) === '') {
            return StageTransitionResult::reject(
                httpStatus: 422,
                errorCode: 'OUTCOME_REQUIRED',
                message: 'Bắt buộc ghi nhận kết quả thực tế (outcome) sau hoạt động trước khi hoàn thành.',
            );
        }

        return StageTransitionResult::allow();
    }

    public function validateCancel(
        Activity $activity,
        int $expectedVersion,
        ?string $reason,
    ): StageTransitionResult {
        if (! $activity->matchesVersion($expectedVersion)) {
            return StageTransitionResult::reject(
                httpStatus: 409,
                errorCode: 'VERSION_CONFLICT',
                message: sprintf(
                    'Hoạt động đã được cập nhật bởi phiên khác (phiên bản gửi lên: %d, hiện tại: %d). Vui lòng tải lại.',
                    $expectedVersion,
                    (int) $activity->version,
                ),
            );
        }

        if ($activity->status !== Activity::STATUS_SCHEDULED) {
            return StageTransitionResult::reject(
                httpStatus: 422,
                errorCode: 'ACTIVITY_NOT_SCHEDULED',
                message: 'Chỉ được hủy hoạt động đang ở trạng thái Dự kiến (scheduled).',
            );
        }

        if (trim((string) $reason) === '') {
            return StageTransitionResult::reject(
                httpStatus: 422,
                errorCode: 'CANCEL_REASON_REQUIRED',
                message: 'Bắt buộc ghi nhận lý do khi hủy/bỏ qua hoạt động.',
            );
        }

        return StageTransitionResult::allow();
    }

    public function validateDelegate(
        Activity $activity,
        int $expectedVersion,
        int $newAssigneeId,
        ?string $delegationReason,
    ): StageTransitionResult {
        if (! $activity->matchesVersion($expectedVersion)) {
            return StageTransitionResult::reject(
                httpStatus: 409,
                errorCode: 'VERSION_CONFLICT',
                message: sprintf(
                    'Hoạt động đã được cập nhật bởi phiên khác (phiên bản gửi lên: %d, hiện tại: %d). Vui lòng tải lại.',
                    $expectedVersion,
                    (int) $activity->version,
                ),
            );
        }

        if ($activity->status !== Activity::STATUS_SCHEDULED) {
            return StageTransitionResult::reject(
                httpStatus: 422,
                errorCode: 'ACTIVITY_NOT_SCHEDULED',
                message: 'Chỉ được chuyển giao hoạt động đang ở trạng thái Dự kiến (scheduled).',
            );
        }

        if ($newAssigneeId <= 0 || $newAssigneeId === (int) $activity->assignee_id) {
            return StageTransitionResult::reject(
                httpStatus: 422,
                errorCode: 'INVALID_DELEGATEE',
                message: 'Người nhận chuyển giao phải hợp lệ và khác người phụ trách hiện tại.',
            );
        }

        if (trim((string) $delegationReason) === '') {
            return StageTransitionResult::reject(
                httpStatus: 422,
                errorCode: 'DELEGATION_REASON_REQUIRED',
                message: 'Bắt buộc nhập lý do chuyển giao khi người phụ trách nghỉ (CRM-MF-04).',
            );
        }

        return StageTransitionResult::allow();
    }

    /**
     * Tạo khóa nhắc việc định danh nhất quán nhằm chống tạo trùng khi cron/scheduler chạy lại.
     */
    public function buildReminderKey(
        int $customerId,
        ?int $opportunityId,
        string $activityType,
        string $dueAtUtcIso,
        int $assigneeId,
    ): string {
        $raw = implode('|', [
            'crm-act',
            $customerId,
            $opportunityId ?? 0,
            strtolower(trim($activityType)),
            trim($dueAtUtcIso),
            $assigneeId,
        ]);

        return 'rem_'.substr(hash('sha256', $raw), 0, 40);
    }
}
