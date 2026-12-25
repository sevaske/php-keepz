<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Exception;

/**
 * Thrown when the client cannot be configured, e.g. an RSA key is invalid or no PSR-18 HTTP client is installed.
 */
class ConfigurationException extends \LogicException implements KeepzException {}
