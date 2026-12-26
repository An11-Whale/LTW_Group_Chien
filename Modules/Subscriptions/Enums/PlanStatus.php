<?php

namespace Modules\\Subscriptions\\Enums;

enum PlanStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Published = 'published';
    case Retired = 'retired';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Nháp',
            self::PendingApproval => 'Chờ phê duyệt',
            self::Approved => 'Đã phê duyệt',
            self::Published => 'Đã công bố',
            self::Retired => 'Ngừng bán',
            self::Rejected => 'Bị từ chối',
        };
    }
}
