<?php
namespace Modules\Subscriptions\Enums;
enum PlanStatus: string
{
    case Draft = 'draft';
    case  Active = 'active';
    case Retired = 'retired';
     public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Draft => $next === self::Active,
            self::Active => $next === self::Retired,
            self::Retired => false,
        };
    }
}