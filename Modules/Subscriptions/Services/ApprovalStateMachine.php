<?php

namespace Modules\Subscriptions\Services;

use DomainException;
use Modules\Subscriptions\Enums\ApprovalAction;
use Modules\Subscriptions\Enums\PlanVersionStatus;

class ApprovalStateMachine
{
    /**
     * Xác định trạng thái tiếp theo dựa trên trạng thái hiện tại
     * và hành động được thực hiện.
     */
    public function transition(
        PlanVersionStatus $currentStatus,
        ApprovalAction $action
    ): PlanVersionStatus {
        return match ([$currentStatus, $action]) {
            [PlanVersionStatus::Draft, ApprovalAction::Submit]
                => PlanVersionStatus::PendingApproval,

            [PlanVersionStatus::PendingApproval, ApprovalAction::Approve]
                => PlanVersionStatus::Approved,

            [PlanVersionStatus::PendingApproval, ApprovalAction::Reject]
                => PlanVersionStatus::Rejected,

            [PlanVersionStatus::Rejected, ApprovalAction::Revise]
                => PlanVersionStatus::Draft,

            [PlanVersionStatus::Approved, ApprovalAction::Publish]
                => PlanVersionStatus::Published,

            [PlanVersionStatus::Published, ApprovalAction::Retire]
                => PlanVersionStatus::Retired,

            default => throw new DomainException(
                "Hành động '{$action->value}' không hợp lệ " .
                "khi phiên bản đang ở trạng thái '{$currentStatus->value}'."
            ),
        };
    }
}
