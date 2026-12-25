<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Api;

use Sevaske\Keepz\Exception\ApiException;
use Sevaske\Keepz\Exception\EncryptionException;
use Sevaske\Keepz\Exception\InvalidArgumentException;
use Sevaske\Keepz\Exception\TransportException;
use Sevaske\Keepz\Http\EncryptedTransport;
use Sevaske\Keepz\Response\SavedCard;
use Sevaske\Keepz\Support\Text;

/**
 * Saved card endpoints of the eCommerce API.
 */
final class Cards
{
    private const GET_PATH = '/api/v1/integrator/card/order-id';

    private EncryptedTransport $transport;

    /**
     * @internal use {@see \Sevaske\Keepz\Client::cards()}
     */
    public function __construct(EncryptedTransport $transport)
    {
        $this->transport = $transport;
    }

    /**
     * Returns the card saved by the given order.
     *
     * @throws InvalidArgumentException when the order ID is not a UUID
     * @throws TransportException       on network failure
     * @throws ApiException             e.g. {@see \Sevaske\Keepz\Exception\NotFoundException} when no card was saved
     * @throws EncryptionException
     */
    public function get(string $orderId): SavedCard
    {
        $payload = ['integratorOrderId' => Text::requireUuid($orderId, 'Order ID')];

        return new SavedCard($this->transport->requestWithQuery('GET', self::GET_PATH, $payload));
    }
}
