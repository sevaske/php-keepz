<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Response\Concerns;

use Sevaske\Keepz\Exception\UnexpectedResponseException;

/**
 * Tolerant readers for decoded API payloads.
 *
 * @internal
 */
trait ReadsData
{
    /**
     * @var array<array-key, mixed>
     */
    private array $data;

    /**
     * Raw decoded data.
     *
     * @return array<array-key, mixed>
     */
    public function toArray(): array
    {
        return $this->data;
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private static function readString(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            // Unlike a cast, it depends neither on the locale nor on the "precision" ini setting.
            return rtrim(rtrim(number_format($value, 8, '.', ''), '0'), '.');
        }

        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @throws UnexpectedResponseException when the field is missing
     */
    private static function requireString(array $data, string $key): string
    {
        $value = self::readString($data, $key);

        if ($value === null) {
            throw UnexpectedResponseException::missingField($key, $data);
        }

        return $value;
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private static function readInt(array $data, string $key): ?int
    {
        $value = $data[$key] ?? null;

        return is_numeric($value) ? (int) $value : null;
    }
}
