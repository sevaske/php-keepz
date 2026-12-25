<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Support;

use Sevaske\Keepz\Exception\InvalidArgumentException;

/**
 * Money amount with at most two decimals, kept in minor units to avoid float rounding.
 *
 * @internal
 */
final class Amount
{
    private const PATTERN = '/^(\d{1,12})(?:\.(\d{1,2}))?$/D';

    /**
     * Difference up to which a float is considered to be a rounding artifact, e.g. 0.1 + 0.2.
     */
    private const FLOAT_TOLERANCE = 0.000001;

    private int $minorUnits;

    private function __construct(int $minorUnits)
    {
        $this->minorUnits = $minorUnits;
    }

    public static function zero(): self
    {
        return new self(0);
    }

    /**
     * Parses a positive amount like 100, 19.99 or "19.99".
     *
     * @param mixed $value
     */
    public static function positive($value): self
    {
        $text = self::toDecimalString($value);

        if ($text === null || preg_match(self::PATTERN, $text, $matches) !== 1) {
            throw new InvalidArgumentException('Amount must be a positive number with at most 2 decimals.');
        }

        $minorUnits = (int) $matches[1] * 100 + (int) str_pad($matches[2] ?? '', 2, '0');

        if ($minorUnits === 0) {
            throw new InvalidArgumentException('Amount must be greater than zero.');
        }

        return new self($minorUnits);
    }

    public function getMinorUnits(): int
    {
        return $this->minorUnits;
    }

    /**
     * Value for the JSON payload: Keepz expects a number.
     *
     * @return int|float
     */
    public function toNumber()
    {
        if ($this->minorUnits % 100 === 0) {
            return intdiv($this->minorUnits, 100);
        }

        return $this->minorUnits / 100;
    }

    /**
     * Decimal string, e.g. "19.99".
     */
    public function toString(): string
    {
        return sprintf('%d.%02d', intdiv($this->minorUnits, 100), $this->minorUnits % 100);
    }

    /**
     * @param mixed $value
     */
    private static function toDecimalString($value): ?string
    {
        if (is_int($value)) {
            return (string) $value;
        }

        if (is_string($value)) {
            return trim($value);
        }

        if (is_float($value) && is_finite($value) && abs($value - round($value, 2)) < self::FLOAT_TOLERANCE) {
            return number_format($value, 2, '.', '');
        }

        return null;
    }
}
