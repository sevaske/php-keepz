<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Exception;

/**
 * Thrown when Keepz has not enabled the used feature for your account (exception group 3, HTTP 403).
 */
class ForbiddenException extends ApiException {}
