<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Enum;

/**
 * Statuses of a single subscription payment attempt.
 */
final class SubscriptionPaymentStatus
{
    public const ACQUIRING_IN_PROCESS = 'ACQUIRING_IN_PROCESS';
    public const COMPLETED = 'COMPLETED';
    public const FAILED = 'FAILED';
    public const REFUNDED_BY_KEEPZ = 'REFUNDED_BY_KEEPZ';
    public const REFUNDED_BY_INTEGRATOR = 'REFUNDED_BY_INTEGRATOR';
    public const REFUNDED_BY_OPERATOR = 'REFUNDED_BY_OPERATOR';
    public const PARTIALLY_REFUNDED = 'PARTIALLY_REFUNDED';
}
