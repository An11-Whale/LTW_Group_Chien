<?php

namespace Modules\\Subscriptions\\Enums;

enum PlanStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Discontinued = 'discontinued';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Nháp',
            self::Active => 'Đang hoạt động',
            self::Discontinued => 'Ngừng bán',
        };
    }
}
