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
}