<?php

namespace Modules\Subscriptions\Services;

use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Modules\Subscriptions\Enums\ApprovalAction;
use Modules\Subscriptions\Enums\PlanStatus;
use Modules\Subscriptions\Enums\PlanVersionStatus;
use Modules\Subscriptions\Models\SubPlanApproval;
use Modules\Subscriptions\Repositories\PlanApprovalRepository;

class PlanApprovalService
{
    public function __construct(
        private ApprovalStateMachine $stateMachine,
        private PlanApprovalRepository $repository
    ) {}

    public function submit(
        int $planId,
        int $versionId,
        int $actorId,
        string $idempotencyKey,
        int $expectedRevision
    ): SubPlanApproval {
        return $this->transition(
            $planId,
            $versionId,
            $actorId,
            ApprovalAction::Submit,
            $idempotencyKey,
            $expectedRevision
        );
    }

    public function approve(
        int $planId,
        int $versionId,
        int $actorId,
        string $idempotencyKey,
        int $expectedRevision,
        ?string $reason = null
    ): SubPlanApproval {
        return $this->transition(
            $planId,
            $versionId,
            $actorId,
            ApprovalAction::Approve,
            $idempotencyKey,
            $expectedRevision,
            $reason
        );
    }

    public function reject(
        int $planId,
        int $versionId,
        int $actorId,
        string $idempotencyKey,
        int $expectedRevision,
        string $reason
    ): SubPlanApproval {
        return $this->transition(
            $planId,
            $versionId,
            $actorId,
            ApprovalAction::Reject,
            $idempotencyKey,
            $expectedRevision,
            $reason
        );
    }

    public function publish(
        int $planId,
        int $versionId,
        int $actorId,
        string $idempotencyKey,
        int $expectedRevision,
        ?string $reason = null
    ): SubPlanApproval {
        return $this->transition(
            $planId,
            $versionId,
            $actorId,
            ApprovalAction::Publish,
            $idempotencyKey,
            $expectedRevision,
            $reason
        );
    }

    private function transition(
        int $planId,
        int $versionId,
        int $actorId,
        ApprovalAction $action,
        string $idempotencyKey,
        int $expectedRevision,
        ?string $reason = null
    ): SubPlanApproval {
        $reason = $reason === null ? null : trim($reason);
        $reason = $reason === '' ? null : $reason;

        try {
            return DB::transaction(function () use (
                $planId,
                $versionId,
                $actorId,
                $action,
                $idempotencyKey,
                $expectedRevision,
                $reason
            ): SubPlanApproval {

                // 1. Lock the plan and its version.
                $plan = $this->repository->lockPlan($planId);

                abort_unless(
                    $plan,
                    404,
                    'Không tìm thấy gói dịch vụ.'
                );

                $version = $this->repository->lockVersion(
                    $planId,
                    $versionId
                );

                abort_unless(
                    $version,
                    404,
                    'Không tìm thấy phiên bản thuộc gói dịch vụ này.'
                );

                // 2. Handle an idempotent replay.
                $existing = $this->repository->findByIdempotencyKey(
                    $idempotencyKey
                );

                if ($existing !== null) {
                    $this->assertSameRequest(
                        $existing,
                        $versionId,
                        $actorId,
                        $action,
                        $reason
                    );

                    return $existing;
                }

                // 3. Check optimistic locking.
                abort_unless(
                    (int) $version->revision === $expectedRevision,
                    409,
                    'Phiên bản đã thay đổi. Hãy tải lại dữ liệu mới nhất.'
                );

                $currentStatus = PlanVersionStatus::tryFrom(
                    (string) $version->status
                );

                abort_unless(
                    $currentStatus !== null,
                    409,
                    'Trạng thái phiên bản không hợp lệ.'
                );

                // 4. Prevent the creator from approving their own version.
                if (
                    $action === ApprovalAction::Approve
                    && $version->created_by !== null
                ) {
                    abort_if(
                        (int) $version->created_by === $actorId,
                        403,
                        'Người tạo phiên bản không được tự phê duyệt.'
                    );
                }

                // 5. Reject requires a reason.
                if ($action === ApprovalAction::Reject) {
                    abort_unless(
                        $reason !== null,
                        422,
                        'Từ chối phiên bản bắt buộc phải có lý do.'
                    );
                }

                // 6. Validate billing terms before Submit.
                if ($action === ApprovalAction::Submit) {
                    $requiredFields = [
                        'price',
                        'currency',
                        'billing_cycle',
                        'effective_from',
                    ];

                    $missingFields = array_values(array_filter(
                        $requiredFields,
                        fn (string $field): bool =>
                            $version->{$field} === null
                            || $version->{$field} === ''
                    ));

                    abort_if(
                        $missingFields !== [],
                        422,
                        'Thiếu thông tin bắt buộc: '
                        . implode(', ', $missingFields)
                    );

                    abort_unless(
                        is_numeric($version->price)
                        && (float) $version->price >= 0,
                        422,
                        'Giá gói đăng ký không hợp lệ.'
                    );

                    abort_unless(
                        in_array($version->currency, ['VND', 'USD'], true),
                        422,
                        'Đơn vị tiền tệ không hợp lệ.'
                    );

                    abort_unless(
                        in_array(
                            $version->billing_cycle,
                            ['day', 'month', 'year'],
                            true
                        ),
                        422,
                        'Chu kỳ thanh toán không hợp lệ.'
                    );

                    if ($version->effective_to !== null) {
                        $start = strtotime((string) $version->effective_from);
                        $end = strtotime((string) $version->effective_to);

                        abort_if(
                            $start === false
                            || $end === false
                            || $end <= $start,
                            422,
                            'effective_to phải sau effective_from.'
                        );
                    }
                }

                // 7. Check Plan status before publishing a version.
                $planStatus = null;

                if ($action === ApprovalAction::Publish) {
                    $planStatus = PlanStatus::tryFrom(
                        (string) $plan->status
                    );

                    abort_unless(
                        $planStatus !== null,
                        409,
                        'Trạng thái gói đăng ký không hợp lệ.'
                    );

                    abort_if(
                        $planStatus === PlanStatus::Retired,
                        409,
                        'Không thể Publish phiên bản của gói đã ngừng hoạt động.'
                    );

                    if ($planStatus === PlanStatus::Draft) {
                        abort_unless(
                            $planStatus->canTransitionTo(PlanStatus::Active),
                            409,
                            'Không thể kích hoạt gói đăng ký.'
                        );
                    }
                }

                // 8. Apply the version state transition.
                try {
                    $nextStatus = $this->stateMachine->transition(
                        $currentStatus,
                        $action
                    );
                } catch (DomainException $exception) {
                    abort(409, $exception->getMessage());
                }

                abort_unless(
                    $currentStatus->canTransitionTo($nextStatus),
                    409,
                    'Chuyển trạng thái phiên bản không hợp lệ.'
                );

                // 9. Prepare version metadata.
                $now = now();

                $versionUpdates = [
                    'status' => $nextStatus->value,
                    'revision' => $expectedRevision + 1,
                    'updated_at' => $now,
                ];

                if ($action === ApprovalAction::Approve) {
                    $versionUpdates['approved_by'] = $actorId;
                    $versionUpdates['approved_at'] = $now;
                }

                if ($action === ApprovalAction::Publish) {
                    $versionUpdates['published_at'] = $now;
                }

                $updated = $this->repository->updateVersion(
                    $planId,
                    $versionId,
                    $currentStatus->value,
                    $expectedRevision,
                    $versionUpdates
                );

                abort_unless(
                    $updated === 1,
                    409,
                    'Phiên bản đã được thay đổi bởi một yêu cầu khác.'
                );

                // 10. Publish also activates the Plan.
                if ($action === ApprovalAction::Publish) {
                    $planUpdated = $this->repository->updateActiveVersion(
                        $planId,
                        $versionId,
                        $actorId
                    );

                    abort_unless(
                        $planUpdated === 1,
                        409,
                        'Không thể cập nhật phiên bản đang hoạt động của gói.'
                    );

                    $this->repository->createAudit([
                        'entity_type' => 'sub_plans',
                        'entity_id' => $planId,
                        'action' => 'publish_version',
                        'before_state' => [
                            'status' => $planStatus->value,
                            'active_version_id' => $plan->active_version_id,
                            'revision' => (int) $plan->revision,
                        ],
                        'after_state' => [
                            'status' => PlanStatus::Active->value,
                            'active_version_id' => $versionId,
                            'revision' => (int) $plan->revision + 1,
                        ],
                        'reason' => $reason,
                        'actor_id' => $actorId,
                        'created_at' => $now,
                    ]);
                }

                // 11. Save approval history in the same transaction.
                $approval = $this->repository->createHistory([
                    'plan_version_id' => $versionId,
                    'action' => $action->value,
                    'from_status' => $currentStatus->value,
                    'to_status' => $nextStatus->value,
                    'acted_by' => $actorId,
                    'idempotency_key' => $idempotencyKey,
                    'reason' => $reason,
                    'acted_at' => $now,
                ]);

                // 12. Save version audit in the same transaction.
                $beforeState = [
                    'status' => $currentStatus->value,
                    'revision' => $expectedRevision,
                    'approved_by' => $version->approved_by,
                    'approved_at' => $version->approved_at,
                    'published_at' => $version->published_at,
                ];

                $afterState = [
                    'status' => $nextStatus->value,
                    'revision' => $expectedRevision + 1,
                    'approved_by' => $versionUpdates['approved_by']
                        ?? $version->approved_by,
                    'approved_at' => $versionUpdates['approved_at']
                        ?? $version->approved_at,
                    'published_at' => $versionUpdates['published_at']
                        ?? $version->published_at,
                ];

                $this->repository->createAudit([
                    'entity_type' => 'sub_plan_versions',
                    'entity_id' => $versionId,
                    'action' => $action->value,
                    'before_state' => $beforeState,
                    'after_state' => $afterState,
                    'reason' => $reason,
                    'actor_id' => $actorId,
                    'created_at' => $now,
                ]);

                return $approval;
            }, 3);
        } catch (QueryException $exception) {
            // Recover an identical concurrent idempotent request.
            if (!$this->isUniqueConstraintViolation($exception)) {
                throw $exception;
            }

            $existing = $this->repository->findByIdempotencyKey(
                $idempotencyKey
            );

            if ($existing === null) {
                throw $exception;
            }

            $this->assertSameRequest(
                $existing,
                $versionId,
                $actorId,
                $action,
                $reason
            );

            return $existing;
        }
    }

    private function assertSameRequest(
        SubPlanApproval $existing,
        int $versionId,
        int $actorId,
        ApprovalAction $action,
        ?string $reason
    ): void {
        $sameRequest =
            (int) $existing->plan_version_id === $versionId
            && $existing->action === $action
            && (int) $existing->acted_by === $actorId
            && ($existing->reason ?? null) === $reason;

        abort_unless(
            $sameRequest,
            409,
            'Idempotency key đã được sử dụng cho yêu cầu khác.'
        );
    }

    private function isUniqueConstraintViolation(
        QueryException $exception
    ): bool {
        $sqlState = (string) (
            $exception->errorInfo[0] ?? $exception->getCode()
        );

        return in_array($sqlState, ['23000', '23505'], true);
    }
}