<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Response;

use Sevaske\Keepz\Exception\UnexpectedResponseException;
use Sevaske\Keepz\Response\Concerns\ReadsData;

/**
 * Successful result of POST /api/integrator/order.
 *
 * It says nothing about the payment: wait for the callback or check the order status.
 */
final class CreateOrderResponse
{
    use ReadsData;

    private string $orderId;

    private string $checkoutUrl;

    /**
     * @param array<array-key, mixed> $data decrypted response
     *
     * @throws UnexpectedResponseException
     */
    public function __construct(array $data)
    {
        $this->orderId = self::requireString($data, 'integratorOrderId');
        $this->checkoutUrl = self::requireString($data, 'urlForQR');
        $this->data = $data;
    }

    public function getOrderId(): string
    {
        return $this->orderId;
    }

    /**
     * Checkout page ("urlForQR"): redirect the customer there or show it as a QR code.
     */
    public function getCheckoutUrl(): string
    {
        return $this->checkoutUrl;
    }
}
