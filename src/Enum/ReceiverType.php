<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Enum;

/**
 * Types of money recipients: Keepz branches, Keepz users and external bank accounts.
 */
final class ReceiverType
{
    public const BRANCH = 'BRANCH';
    public const USER = 'USER';
    public const IBAN = 'IBAN';
}
