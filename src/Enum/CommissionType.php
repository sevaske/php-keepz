<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Enum;

/**
 * Who pays the transaction commission.
 */
final class CommissionType
{
    public const SENDER = 'SENDER';
    public const RECEIVER = 'RECEIVER';
    public const BOTH = 'BOTH';
}
