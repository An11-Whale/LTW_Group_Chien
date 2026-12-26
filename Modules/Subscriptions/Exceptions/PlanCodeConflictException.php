<?php

namespace Modules\Subscriptions\Exceptions;

use RuntimeException;

class PlanCodeConflictException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Mã gói dịch vụ đã tồn tại.', 409);
    }

    public function response(): array
    {
        return [
            'message' => 'Mã gói dịch vụ đã tồn tại.',
            'code' => 'PLAN_CODE_CONFLICT',
        ];
    }
}
