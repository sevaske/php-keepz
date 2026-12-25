<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Support;

use Sevaske\Keepz\Exception\InvalidArgumentException;

/**
 * @internal
 */
final class Json
{
    /**
     * @param array<array-key, mixed> $payload
     */
    public static function encode(array $payload): string
    {
        // With a legacy "serialize_precision = 17" the amount 0.1 would be encoded as 0.10000000000000001.
        $precision = ini_set('serialize_precision', '-1');

        try {
            return json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            $message = 'Failed to encode request payload as JSON: ' . $e->getMessage();

            throw new InvalidArgumentException($message, 0, $e);
        } finally {
            if ($precision !== false) {
                ini_set('serialize_precision', $precision);
            }
        }
    }

    /**
     * @return array<array-key, mixed>|null null when the text is not a JSON object or array
     */
    public static function decode(string $json): ?array
    {
        // Large numeric IDs stay strings instead of losing precision as floats.
        $data = json_decode($json, true, 512, JSON_BIGINT_AS_STRING);

        return is_array($data) ? $data : null;
    }
}
