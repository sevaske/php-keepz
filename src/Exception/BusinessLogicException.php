<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Exception;

/**
 * Thrown when the operation is not allowed in the current state (exception group 2), e.g. the order is already paid.
 */
class BusinessLogicException extends ApiException {}
