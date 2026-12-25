<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Contracts;

use Sevaske\Keepz\Settlement\AccessToken;

/**
 * Storage of Direct Settlements access tokens.
 *
 * Tokens live for one hour: implement it on top of your cache to share a token between requests.
 */
interface TokenStore
{
    /**
     * @param string $key unique per client ID and environment
     */
    public function get(string $key): ?AccessToken;

    public function put(string $key, AccessToken $token): void;

    public function forget(string $key): void;
}
