<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Exception;

/**
 * Thrown when the order, card, subscription or receiver does not exist (exception group 5, HTTP 404).
 */
class NotFoundException extends ApiException {}
