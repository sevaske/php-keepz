<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Enum;

/**
 * Who initiates the refund.
 */
final class RefundInitiator
{
    public const INTEGRATOR = 'INTEGRATOR';
    public const OPERATOR = 'OPERATOR';
}
