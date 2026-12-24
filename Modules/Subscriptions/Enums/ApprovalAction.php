<?php

namespace Modules\Subscriptions\Enums;

enum ApprovalAction: string
{
    case Submit = 'submit';
    case Approve = 'approve';
    case Reject = 'reject';
    case Publish = 'publish';
    case Retire = 'retire';
}