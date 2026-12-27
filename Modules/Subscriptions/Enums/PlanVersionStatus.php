<?php

namespace Modules\Subscriptions\Enums;

enum PlanVersionStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Published = 'published';
    case Rejected = 'rejected';
    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Draft => $next === self::PendingApproval,
            self::PendingApproval => in_array($next, [self::Approved, self::Rejected], true),
            self::Approved => $next === self::Published,
            self::Published, self::Rejected => false,
        };
    }
    public function isEditable(): bool
    {
        return $this === self::Draft;
    }
    public function isLocked(): bool
    {
        return in_array($this, [self::Published, self::Rejected], true);
    }
}