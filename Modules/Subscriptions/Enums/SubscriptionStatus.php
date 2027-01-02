<?php 
namespace Modules\Subscriptions\Enums;

enum SubscriptionsStatus: string 
{
    case Draft = 'draft';
    case Confirmed = 'confirmed';
    case PendingActivation = 'pending_activation';
    case Active = 'active';
    public function label (): string 
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Confirmed => 'Confirmed',
            self::PendingActivation => 'Pending Activation',
            self::Active => 'Active',
        };
    }
    public function canTransitionTo(self $next): bool 
    {
        return match ($this) {
            self::Draft => $next === self::Confirmed,
            self::Confirmed => in_array ($next, [self::PendingActivation, self::Active], true),
            self::PendingActivation => $next === self::Active,
            self::Active => false,
        };
    }
     public function isEditable(): bool
    {
        return $this === self::Draft;
    }
    public function isActive(): bool
    {
        return $this === self::Active;
    }
}