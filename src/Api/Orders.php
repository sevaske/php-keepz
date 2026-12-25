<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Api;

use Sevaske\Keepz\Contracts\OrderGateway;
use Sevaske\Keepz\Exception\ApiException;
use Sevaske\Keepz\Exception\EncryptionException;
use Sevaske\Keepz\Exception\InvalidArgumentException;
use Sevaske\Keepz\Exception\TransportException;
use Sevaske\Keepz\Http\EncryptedTransport;
use Sevaske\Keepz\Order\Order;
use Sevaske\Keepz\Order\Refund;
use Sevaske\Keepz\Response\CreateOrderResponse;
use Sevaske\Keepz\Response\OrderStatusResponse;
use Sevaske\Keepz\Support\Text;

/**
 * Order endpoints of the eCommerce API.
 */
final class Orders implements OrderGateway
{
    private const CREATE_PATH = '/api/integrator/order';
    private const STATUS_PATH = '/api/integrator/order/status';
    private const CANCEL_PATH = '/api/integrator/order/cancel';
    private const REFUND_PATH = '/api/integrator/order/refund/v2';

    private EncryptedTransport $transport;

    private \DateTimeZone $timezone;

    /**
     * @internal use {@see \Sevaske\Keepz\Client::orders()}
     */
    public function __construct(EncryptedTransport $transport, \DateTimeZone $timezone)
    {
        $this->transport = $transport;
        $this->timezone = $timezone;
    }

    /**
     * Creates an order and returns the checkout URL.
     *
     * @throws TransportException  on network failure
     * @throws ApiException        when Keepz rejects the request
     * @throws EncryptionException
     */
    public function create(Order $order): CreateOrderResponse
    {
        $payload = $this->withIntegratorId($order->toArray($this->timezone));

        return new CreateOrderResponse($this->transport->requestWithBody('POST', self::CREATE_PATH, $payload));
    }

    /**
     * Returns the current order status: the reliable way to learn whether the order is paid.
     *
     * @throws InvalidArgumentException when the order ID is not a UUID
     * @throws TransportException       on network failure
     * @throws ApiException             when Keepz rejects the request
     * @throws EncryptionException
     */
    public function status(string $orderId): OrderStatusResponse
    {
        $payload = $this->orderPayload($orderId);

        return new OrderStatusResponse($this->transport->requestWithQuery('GET', self::STATUS_PATH, $payload));
    }

    /**
     * Cancels an unpaid order (statuses INITIAL and PROCESSING).
     *
     * @throws InvalidArgumentException when the order ID is not a UUID
     * @throws TransportException       on network failure
     * @throws ApiException             e.g. when the order is already finalized
     * @throws EncryptionException
     */
    public function cancel(string $orderId): OrderStatusResponse
    {
        $payload = $this->orderPayload($orderId);

        return new OrderStatusResponse($this->transport->requestWithQuery('DELETE', self::CANCEL_PATH, $payload));
    }

    /**
     * Requests a refund of a paid order. Requires permission.
     *
     * The refund is asynchronous: the result has the REFUND_REQUESTED status, check {@see status()} later.
     *
     * @throws TransportException  on network failure
     * @throws ApiException        when Keepz rejects the request
     * @throws EncryptionException
     */
    public function refund(Refund $refund): OrderStatusResponse
    {
        $payload = $this->withIntegratorId($refund->toArray());

        return new OrderStatusResponse($this->transport->requestWithBody('POST', self::REFUND_PATH, $payload));
    }

    /**
     * @return array<string, mixed>
     */
    private function orderPayload(string $orderId): array
    {
        return $this->withIntegratorId(['integratorOrderId' => Text::requireUuid($orderId, 'Order ID')]);
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function withIntegratorId(array $payload): array
    {
        return ['integratorId' => $this->transport->getIntegratorId()] + $payload;
    }
}
