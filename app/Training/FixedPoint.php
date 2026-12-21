<?php

namespace App\Training;

use InvalidArgumentException;

/**
 * Tiền mẫu có 2 chữ số thập phân, biểu diễn bằng integer minor units.
 * Không (float)$input rồi làm tròn: 0.1 + 0.2 có thể sai ở nhị phân.
 * Production phải theo precision của currency đã được chủ nghiệp vụ xác nhận.
 */
final class FixedPoint
{
    public static function minor(string $amount): int
    {
        if (!preg_match('/^\d{1,7}(?:\.\d{1,2})?$/D', $amount)) {
            throw new InvalidArgumentException('Số tiền mẫu phải là chuỗi decimal không âm, tối đa 7 chữ số nguyên và 2 số lẻ.');
        }
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        return (int)$whole * 100 + (int)str_pad($fraction, 2, '0');
    }

    public static function display(int $minor): string
    {
        $sign = $minor < 0 ? '-' : '';
        $value = abs($minor);
        return $sign.intdiv($value, 100).'.'.str_pad((string)($value % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function basisPoints(int $value, int $bps): int
    {
        if ($value < 0 || $value > 50_000_000_000_000 || $bps < 0 || $bps > 10000) {
            throw new InvalidArgumentException('Ngoài miền số học an toàn của ví dụ.');
        }
        // Half-up được KHAI BÁO cho ví dụ; không mặc định là chính sách thuế thực tế.
        return intdiv($value * $bps + 5000, 10000);
    }
}
