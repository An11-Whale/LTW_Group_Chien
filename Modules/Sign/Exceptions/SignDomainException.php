<?php

namespace Modules\Sign\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Sign\Support\ApiResponse;
use RuntimeException;

class SignDomainException extends RuntimeException
{
    public function __construct(
        private readonly string $errorCode,
        string $message,
        private readonly int $statusCode = 400,
        private readonly array $details = [],
    ) {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    public function details(): array
    {
        return $this->details;
    }

    public function render(Request $request): JsonResponse
    {
        return ApiResponse::error($this->errorCode, $this->getMessage(), $this->statusCode, $this->details);
    }
}
