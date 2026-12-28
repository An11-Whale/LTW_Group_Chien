<?php

namespace Modules\Subscriptions\Exceptions;

use RuntimeException;

class PlanCodeConflictException extends RuntimeException
{
    public const ERROR_CODE = 'PLAN_CODE_CONFLICT';

    public function __construct()
    {
        parent::__construct('Mã gói dịch vụ đã tồn tại.');
    }

    public function render()
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => self::ERROR_CODE,
        ], 409);
    }
}
