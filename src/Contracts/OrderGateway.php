<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Contracts;

use Sevaske\Keepz\Exception\KeepzException;
use Sevaske\Keepz\Order\Order;
use Sevaske\Keepz\Order\Refund;
use Sevaske\Keepz\Response\CreateOrderResponse;
use Sevaske\Keepz\Response\OrderStatusResponse;

/**
 * Order operations. Type-hint it in your services to replace Keepz with a fake in tests.
 */
interface OrderGateway
{
    /**
     * @throws KeepzException
     */
    public function create(Order $order): CreateOrderResponse;

    /**
     * @throws KeepzException
     */
    public function status(string $orderId): OrderStatusResponse;

    /**
     * @throws KeepzException
     */
    public function cancel(string $orderId): OrderStatusResponse;

    /**
     * @throws KeepzException
     */
    public function refund(Refund $refund): OrderStatusResponse;
}
