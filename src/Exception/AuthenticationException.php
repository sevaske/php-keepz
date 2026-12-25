<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Exception;

/**
 * Thrown when the credentials or the access token are rejected (HTTP 401, Direct Settlements error 5021).
 */
class AuthenticationException extends ApiException {}
