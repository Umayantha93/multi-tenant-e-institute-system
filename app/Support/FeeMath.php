<?php

namespace App\Support;

use App\Enums\DiscountType;

class FeeMath
{
    public static function expected(string $fee, DiscountType $type, string $discountValue): string
    {
        $result = match ($type) {
            DiscountType::None => self::money($fee),
            DiscountType::Percent => self::sub(self::money($fee), self::percentOf($fee, $discountValue)),
            DiscountType::Amount => self::sub(self::money($fee), self::money($discountValue)),
            DiscountType::Half => self::fromCents(intdiv(self::cents($fee) + 1, 2)),
            DiscountType::Free => '0.00',
        };

        return self::cents($result) < 0 ? '0.00' : $result;
    }

    public static function percentOf(string|int|float|null $amount, string|int|float|null $percent): string
    {
        $value = self::cents($amount) * self::cents($percent);

        return self::fromCents(intdiv($value + 5000, 10000));
    }

    public static function add(string|int|float|null $left, string|int|float|null $right): string
    {
        return self::fromCents(self::cents($left) + self::cents($right));
    }

    public static function sub(string|int|float|null $left, string|int|float|null $right): string
    {
        return self::fromCents(self::cents($left) - self::cents($right));
    }

    public static function mul(string|int|float|null $amount, int $quantity): string
    {
        return self::fromCents(self::cents($amount) * $quantity);
    }

    public static function clampZero(string $amount): string
    {
        return self::cents($amount) < 0 ? '0.00' : self::money($amount);
    }

    public static function money(string|int|float|null $amount): string
    {
        return self::fromCents(self::cents($amount));
    }

    public static function cents(string|int|float|null $amount): int
    {
        if ($amount === null || $amount === '') {
            return 0;
        }

        if (is_int($amount)) {
            return $amount * 100;
        }

        if (is_float($amount)) {
            return (int) round($amount * 100);
        }

        $normalized = trim($amount);
        $negative = str_starts_with($normalized, '-');
        $normalized = ltrim($normalized, '+-');

        if (! preg_match('/^\d+(\.\d+)?$/', $normalized)) {
            return 0;
        }

        [$whole, $fraction] = array_pad(explode('.', $normalized, 2), 2, '0');
        $fraction = substr(str_pad($fraction, 3, '0'), 0, 3);
        $cents = ((int) $whole * 100) + (int) substr($fraction, 0, 2);

        if ((int) substr($fraction, 2, 1) >= 5) {
            $cents++;
        }

        return $negative ? -$cents : $cents;
    }

    public static function fromCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $cents = abs($cents);

        return $sign.intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
