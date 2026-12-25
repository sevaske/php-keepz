<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Settlement;

use Sevaske\Keepz\Contracts\TokenStore;

/**
 * Default token storage: keeps tokens until the end of the PHP process.
 */
final class InMemoryTokenStore implements TokenStore
{
    /**
     * @var array<string, AccessToken>
     */
    private array $tokens = [];

    public function get(string $key): ?AccessToken
    {
        return $this->tokens[$key] ?? null;
    }

    public function put(string $key, AccessToken $token): void
    {
        $this->tokens[$key] = $token;
    }

    public function forget(string $key): void
    {
        unset($this->tokens[$key]);
    }
}
