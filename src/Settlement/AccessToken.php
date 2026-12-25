<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Settlement;

/**
 * OAuth 2.0 access token of the Direct Settlements API.
 */
final class AccessToken
{
    /**
     * Seconds before the expiration when the token is already considered expired.
     */
    private const EXPIRATION_MARGIN = 60;

    private string $value;

    private int $expiresAt;

    /**
     * @param int $expiresAt Unix timestamp
     */
    public function __construct(
        #[\SensitiveParameter]
        string $value,
        int $expiresAt
    ) {
        $this->value = $value;
        $this->expiresAt = $expiresAt;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * Unix timestamp.
     */
    public function getExpiresAt(): int
    {
        return $this->expiresAt;
    }

    public function isExpired(): bool
    {
        return time() >= $this->expiresAt - self::EXPIRATION_MARGIN;
    }
}
