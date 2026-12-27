<?php

declare(strict_types=1);

namespace Modules\Invoicing\Services\Money;

/**
 * Khung bộ tính tiền/thuế (W1-C2).
 * Logic đầy đủ và test làm tròn bổ sung ở W2-C1; đọc cấu hình từ Config/options.php.
 */
final class MoneyService
{
    public function __construct(
        private readonly array $options = []
    ) {}
}
