<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Enum;

/**
 * Order statuses.
 */
final class OrderStatus
{
    public const INITIAL = 'INITIAL';
    public const PROCESSING = 'PROCESSING';
    public const SUCCESS = 'SUCCESS';
    public const FAILED = 'FAILED';
    public const CANCELED = 'CANCELED';
    public const EXPIRED = 'EXPIRED';
    public const REFUND_REQUESTED = 'REFUND_REQUESTED';
    public const PARTIALLY_REFUNDED = 'PARTIALLY_REFUNDED';
    public const REFUNDED_BY_OPERATOR = 'REFUNDED_BY_OPERATOR';
    public const REFUNDED_BY_INTEGRATOR = 'REFUNDED_BY_INTEGRATOR';
    public const REFUNDED_BY_KEEPZ = 'REFUNDED_BY_KEEPZ';
    public const REFUNDED_FAILED = 'REFUNDED_FAILED';
}
