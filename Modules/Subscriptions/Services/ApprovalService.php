<?php

namespace Modules\Subscriptions\Services;

use Illuminate\Support\Facades\DB;
use Modules\Subscriptions\Enums\ApprovalAction;
use Modules\Subscriptions\Enums\PlanVersionStatus;
use Modules\Subscriptions\Models\SubPlanApproval;

class ApprovalService
{
    public function __construct(
        private ApprovalStateMachine $stateMachine
    ) {}

    public function submit(
        int $planId,
        int $versionId,
        int $actorId,
        string $idempotencyKey
    ): SubPlanApproval {
        return $this->transition(
            $planId,
            $versionId,
            $actorId,
            ApprovalAction::Submit,
            $idempotencyKey
        );
    }

    public function approve(
        int $planId,
        int $versionId,
        int $actorId,
        string $idempotencyKey
    ): SubPlanApproval {
        return $this->transition(
            $planId,
            $versionId,
            $actorId,
            ApprovalAction::Approve,
            $idempotencyKey
        );
    }

    public function reject(
        int $planId,
        int $versionId,
        int $actorId,
        string $idempotencyKey,
        string $reason
    ): SubPlanApproval {
        return $this->transition(
            $planId,
            $versionId,
            $actorId,
            ApprovalAction::Reject,
            $idempotencyKey,
            $reason
        );
    }

    public function retire(
        int $planId,
        int $versionId,
        int $actorId,
        string $idempotencyKey,
        ?string $reason = null
    ): SubPlanApproval {
        return $this->transition(
            $planId,
            $versionId,
            $actorId,
            ApprovalAction::Retire,
            $idempotencyKey,
            $reason
        );
    }

    private function transition(
        int $planId,
        int $versionId,
        int $actorId,
        ApprovalAction $action,
        string $idempotencyKey,
        ?string $reason = null
    ): SubPlanApproval {
        return DB::transaction(function () use (
            $planId,
            $versionId,
            $actorId,
            $action,
            $idempotencyKey,
            $reason
        ): SubPlanApproval {

            // 1. Kiểm tra Version có thuộc Plan trên URL không.
            $version = DB::table('sub_plan_versions')
                ->where('id', $versionId)
                ->where('plan_id', $planId)
                ->first();

            abort_unless(
                $version,
                404,
                'Không tìm thấy phiên bản thuộc gói dịch vụ này.'
            );

            // 2. Kiểm tra idempotency key đã được sử dụng chưa.
            $existing = SubPlanApproval::query()
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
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

                return $existing;
            }

            // 3. Lấy trạng thái thực tế từ database.
            $currentStatus = PlanVersionStatus::tryFrom(
                (string) $version->status
            );

            abort_unless(
                $currentStatus !== null,
                409,
                'Trạng thái phiên bản không hợp lệ.'
            );

            // 4. Xác định trạng thái tiếp theo.
            try {
                $nextStatus = $this->stateMachine->transition(
                    $currentStatus,
                    $action
                );
            } catch (\DomainException $exception) {
                abort(409, $exception->getMessage());
            }

            // 5. Cập nhật trạng thái phiên bản.
            $updates = [
                'status' => $nextStatus->value,
            ];

            if ($action === ApprovalAction::Approve) {
                $updates['approved_by'] = $actorId;
                $updates['approved_at'] = now();
            }

            DB::table('sub_plan_versions')
                ->where('id', $versionId)
                ->update($updates);

            // 6. Ghi lịch sử Approval.
            return SubPlanApproval::query()->create([
                'plan_version_id' => $versionId,
                'action' => $action,
                'from_status' => $currentStatus,
                'to_status' => $nextStatus,
                'actor_id' => $actorId,
                'idempotency_key' => $idempotencyKey,
                'reason' => $reason,
                'created_at' => now(),
            ]);
        });
    }
}
