<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Exception;

/**
 * Thrown on HTTP 429 Too Many Requests without a Keepz exception group.
 */
class RateLimitException extends ApiException {}
