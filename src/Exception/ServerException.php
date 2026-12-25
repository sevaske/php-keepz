<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Exception;

/**
 * Thrown on Keepz internal or bank / provider errors (exception groups 4, 6 and 7, HTTP 5xx).
 */
class ServerException extends ApiException {}
