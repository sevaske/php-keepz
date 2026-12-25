<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Support;

use Sevaske\Keepz\Exception\InvalidArgumentException;

/**
 * @internal
 */
final class Text
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/iD';

    /**
     * Returns the trimmed string, or null when the value is not a string or is blank.
     *
     * @param mixed $value
     */
    public static function nonEmptyOrNull($value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * @param string $label human-readable name of the value for the error message
     */
    public static function requireNonEmpty(string $value, string $label): string
    {
        $value = trim($value);

        if ($value === '') {
            throw new InvalidArgumentException(sprintf('%s must not be empty.', $label));
        }

        return $value;
    }

    /**
     * @param string $label human-readable name of the value for the error message
     */
    public static function requireUuid(string $value, string $label): string
    {
        $value = trim($value);

        if (preg_match(self::UUID_PATTERN, $value) !== 1) {
            throw new InvalidArgumentException(sprintf('%s must be a UUID, "%s" given.', $label, $value));
        }

        return $value;
    }

    /**
     * @param string $label human-readable name of the value for the error message
     */
    public static function requireUrl(string $value, string $label): string
    {
        $value = trim($value);
        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));

        if (filter_var($value, FILTER_VALIDATE_URL) === false || !in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException(sprintf('%s must be an HTTP(S) URL, "%s" given.', $label, $value));
        }

        return $value;
    }

    /**
     * Uppercase IBAN without spaces.
     */
    public static function normalizeIban(string $iban): string
    {
        return strtoupper((string) preg_replace('/\s+/', '', $iban));
    }
}
