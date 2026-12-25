<?php

namespace Modules\Subscriptions\Enums;

enum PlanVersionStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Published = 'published';
    case Retired = 'retired';
    case Rejected = 'rejected';

    /**
     * Kiểm tra trạng thái tiếp theo có hợp lệ không.
     */
    public function canMoveTo(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Draft => [
                self::PendingApproval,
            ],

            self::PendingApproval => [
                self::Approved,
                self::Rejected,
            ],

            self::Approved => [
                self::Published,
            ],

            self::Published => [
                self::Retired,
            ],

            self::Rejected => [
                self::Draft,
            ],

            self::Retired => [],
        }, true);
    }
}