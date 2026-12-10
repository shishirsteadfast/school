<?php

namespace App\Support;

/**
 * Exact decimal arithmetic helper for BDT currency (scale 2 by default).
 * Avoids IEEE-754 floating-point rounding errors across financial ledgers.
 */
final class Money
{
    public const SCALE = 2;

    public static function normalize(string|int|float $amount): string
    {
        return bcadd((string) $amount, '0', self::SCALE);
    }

    public static function add(string|int|float $a, string|int|float $b): string
    {
        return bcadd(self::normalize($a), self::normalize($b), self::SCALE);
    }

    public static function sub(string|int|float $a, string|int|float $b): string
    {
        return bcsub(self::normalize($a), self::normalize($b), self::SCALE);
    }

    public static function mul(string|int|float $a, string|int|float $b): string
    {
        $raw = bcmul((string) $a, (string) $b, 6);

        return self::roundHalfUp($raw, self::SCALE);
    }

    public static function div(string|int|float $a, string|int|float $b): string
    {
        $divisor = self::normalize($b);
        if (bccomp($divisor, '0', self::SCALE) === 0) {
            throw new \InvalidArgumentException('Division by zero in Money::div.');
        }

        $raw = bcdiv((string) $a, (string) $b, 6);

        return self::roundHalfUp($raw, self::SCALE);
    }

    public static function percentage(string|int|float $amount, string|int|float $percent): string
    {
        $ratio = bcdiv((string) $percent, '100', 6);
        $raw = bcmul((string) $amount, $ratio, 6);

        return self::roundHalfUp($raw, self::SCALE);
    }

    public static function min(string|int|float $a, string|int|float $b): string
    {
        $na = self::normalize($a);
        $nb = self::normalize($b);

        return bccomp($na, $nb, self::SCALE) <= 0 ? $na : $nb;
    }

    public static function max(string|int|float $a, string|int|float $b): string
    {
        $na = self::normalize($a);
        $nb = self::normalize($b);

        return bccomp($na, $nb, self::SCALE) >= 0 ? $na : $nb;
    }

    public static function compare(string|int|float $a, string|int|float $b): int
    {
        return bccomp(self::normalize($a), self::normalize($b), self::SCALE);
    }

    public static function roundHalfUp(string $value, int $scale = self::SCALE): string
    {
        $negative = str_starts_with($value, '-');
        $abs = ltrim($value, '-+');

        $factor = '0.'.str_repeat('0', $scale).'5';
        $adjusted = bcadd($abs, $factor, $scale + 2);
        $truncated = bcadd($adjusted, '0', $scale);

        return $negative && bccomp($truncated, '0', $scale) !== 0
            ? '-'.$truncated
            : $truncated;
    }
}
