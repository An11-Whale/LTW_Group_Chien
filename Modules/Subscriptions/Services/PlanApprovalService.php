<?php

namespace Modules\Subscriptions\Services;

use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Modules\Subscriptions\Enums\ApprovalAction;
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

    public function revise(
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
            ApprovalAction::Revise,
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

    public function retire(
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
            ApprovalAction::Retire,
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

                // 1. Lock the plan.
                $plan = $this->repository->lockPlan($planId);

                abort_unless(
                    $plan,
                    404,
                    'Không tìm thấy gói dịch vụ.'
                );

                // 2. Lock the version and verify ownership.
                $version = $this->repository->lockVersion(
                    $planId,
                    $versionId
                );

                abort_unless(
                    $version,
                    404,
                    'Không tìm thấy phiên bản thuộc gói dịch vụ này.'
                );

                // 3. Handle an already processed idempotency key.
                $existing = $this->repository->findByIdempotencyKey(
                    $idempotencyKey
                );

                if ($existing) {
                    $this->assertSameRequest(
                        $existing,
                        $versionId,
                        $actorId,
                        $action,
                        $reason
                    );

                    return $existing;
                }

                // 4. Reject stale revisions.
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

                // 5. Reject and Revise require a reason.
                if (in_array(
                    $action,
                    [
                        ApprovalAction::Reject,
                        ApprovalAction::Revise,
                    ],
                    true
                )) {
                    abort_unless(
                        $reason !== null,
                        422,
                        'Hành động này bắt buộc phải có lý do.'
                    );
                }

                // 6. Validate required billing fields before Submit.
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

                    // If an end date exists, it must follow the start date.
                    if (
                        $version->effective_from !== null
                        && $version->effective_to !== null
                    ) {
                        $start = strtotime(
                            (string) $version->effective_from
                        );

                        $end = strtotime(
                            (string) $version->effective_to
                        );

                        abort_if(
                            $start === false
                            || $end === false
                            || $end <= $start,
                            422,
                            'effective_to phải sau effective_from.'
                        );
                    }
                }

                // 7. Apply the action through the State Machine.
                try {
                    $nextStatus = $this->stateMachine->transition(
                        $currentStatus,
                        $action
                    );
                } catch (DomainException $exception) {
                    abort(409, $exception->getMessage());
                }

                abort_unless(
                    $currentStatus->canMoveTo($nextStatus),
                    409,
                    'Chuyển trạng thái không hợp lệ.'
                );

                // 8. Do not retire the active version.
                if ($action === ApprovalAction::Retire) {
                    $activeVersionId = $plan->active_version_id === null
                        ? null
                        : (int) $plan->active_version_id;

                    abort_if(
                        $activeVersionId === $versionId,
                        409,
                        'Không thể Retire phiên bản đang hoạt động. '
                        . 'Hãy Publish phiên bản thay thế trước.'
                    );
                }

                // 9. Prepare the version update.
                $now = now();

                $versionUpdates = [
                    'status' => $nextStatus->value,
                    'revision' => $expectedRevision + 1,
                    'updated_by' => $actorId,
                    'updated_at' => $now,
                ];

                if ($action === ApprovalAction::Approve) {
                    $versionUpdates['approved_by'] = $actorId;
                    $versionUpdates['approved_at'] = $now;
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

                // 10. Publish updates the plan's active version.
                if ($action === ApprovalAction::Publish) {
                    $planUpdated = $this->repository->updateActiveVersion(
                        $planId,
                        $versionId
                    );

                    abort_unless(
                        $planUpdated === 1,
                        409,
                        'Không thể cập nhật phiên bản đang hoạt động của gói.'
                    );
                }

                // 11. Save history in the same transaction.
                return $this->repository->createHistory([
                    'plan_version_id' => $versionId,
                    'action' => $action,
                    'from_status' => $currentStatus,
                    'to_status' => $nextStatus,
                    'actor_id' => $actorId,
                    'idempotency_key' => $idempotencyKey,
                    'reason' => $reason,
                    'created_at' => $now,
                ]);
            }, 3);
        } catch (QueryException $exception) {
            // The unique key protects against duplicate writes.
            if (!$this->isUniqueConstraintViolation($exception)) {
                throw $exception;
            }

            $existing = $this->repository->findByIdempotencyKey(
                $idempotencyKey
            );

            if (!$existing) {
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
            && (int) $existing->actor_id === $actorId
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