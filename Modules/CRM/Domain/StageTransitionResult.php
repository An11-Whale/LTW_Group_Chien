<?php

declare(strict_types=1);

namespace Modules\CRM\Domain;

/**
 * Kết quả kiểm tra hợp lệ khi chuyển trạng thái (State Machine).
 */
final readonly class StageTransitionResult
{
    public function __construct(
        public bool $allowed,
        public int $httpStatus = 200,
        public ?string $errorCode = null,
        public ?string $message = null,
    ) {}

    public static function allow(): self
    {
        return new self(allowed: true, httpStatus: 200);
    }

    public static function reject(int $httpStatus, string $errorCode, string $message): self
    {
        return new self(
            allowed: false,
            httpStatus: $httpStatus,
            errorCode: $errorCode,
            message: $message,
        );
    }
}
