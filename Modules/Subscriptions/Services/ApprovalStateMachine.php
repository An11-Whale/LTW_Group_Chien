<?php

namespace Modules\Subscriptions\Services;

use DomainException;
use Modules\Subscriptions\Enums\ApprovalAction;
use Modules\Subscriptions\Enums\PlanVersionStatus;

class ApprovalStateMachine
{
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

            [PlanVersionStatus::Approved, ApprovalAction::Publish]
                => PlanVersionStatus::Published,

            default => throw new DomainException(
                "Action '{$action->value}' is invalid for version status '{$currentStatus->value}'."
            ),
        };
    }
}