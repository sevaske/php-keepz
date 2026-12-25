<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Exception;

/**
 * Thrown when a request cannot be encrypted or a successful response cannot be decrypted.
 *
 * When decryption fails, Keepz has already processed the request: check the order status before retrying.
 */
class EncryptionException extends \RuntimeException implements KeepzException {}
