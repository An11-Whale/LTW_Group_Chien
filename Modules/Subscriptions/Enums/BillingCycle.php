<?php

namespace Modules\Subscriptions\Enums;
enum BillingCycle: string
{
    case Day = 'day';
    case Month = 'month';
    case Year = 'year';
}