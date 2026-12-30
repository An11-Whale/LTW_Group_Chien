<?php

namespace Modules\Subscriptions\Enums;

enum PlanStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Retired = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Nháp',
            self::Active => 'Đang bán',
            self::Retired => 'Ngừng bán',
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Draft => $next === self::Active,
            self::Active => $next === self::Retired,
            self::Retired => false,
        };
    }
}

