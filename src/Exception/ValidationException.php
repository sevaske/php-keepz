<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Exception;

/**
 * Thrown when Keepz rejects the request data (exception group 1, HTTP 400 / 422). Do not retry: fix the request.
 */
class ValidationException extends ApiException {}
