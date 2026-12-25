<?php

namespace Modules\Subscriptions\Enums;

enum ApprovalAction: string
{
    case Submit = 'submit';
    case Approve = 'approve';
    case Reject = 'reject';
    case Revise = 'revise';
    case Publish = 'publish';
    case Retire = 'retire';
}
