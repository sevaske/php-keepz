<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Enum;

/**
 * Direct Settlements transaction statuses.
 */
final class TransactionStatus
{
    public const INITIAL = 'INITIAL';
    public const PENDING = 'PENDING';
    public const SUCCESS = 'SUCCESS';
    public const REJECTED = 'REJECTED';
    public const FAILED = 'FAILED';
    public const DELETED = 'DELETED';
    public const INITIAL_INSUFFICIENT_BALANCE = 'INITIAL_INSUFFICIENT_BALANCE';
}
