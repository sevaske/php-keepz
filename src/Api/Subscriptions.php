<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Api;

use Sevaske\Keepz\Exception\ApiException;
use Sevaske\Keepz\Exception\EncryptionException;
use Sevaske\Keepz\Exception\InvalidArgumentException;
use Sevaske\Keepz\Exception\TransportException;
use Sevaske\Keepz\Http\EncryptedTransport;
use Sevaske\Keepz\Response\SubscriptionHistoryResponse;
use Sevaske\Keepz\Support\Text;

/**
 * Subscriptions API. To create a subscription, see {@see \Sevaske\Keepz\Order\Order::subscription()}.
 */
final class Subscriptions
{
    private const HISTORY_PATH = '/api/v1/integrator/subscription/history';
    private const REVOKE_PATH = '/api/v1/integrator/subscription/revoke';

    private EncryptedTransport $transport;

    /**
     * @internal use {@see \Sevaske\Keepz\Client::subscriptions()}
     */
    public function __construct(EncryptedTransport $transport)
    {
        $this->transport = $transport;
    }

    /**
     * Returns all payment attempts of the subscription.
     *
     * @throws InvalidArgumentException when the subscription ID is not a UUID
     * @throws TransportException       on network failure
     * @throws ApiException             when Keepz rejects the request
     * @throws EncryptionException
     */
    public function history(string $subscriptionId): SubscriptionHistoryResponse
    {
        $payload = self::payload($subscriptionId);

        return new SubscriptionHistoryResponse($this->transport->requestWithQuery('POST', self::HISTORY_PATH, $payload));
    }

    /**
     * Stops future payments. Past payments are not refunded.
     *
     * @throws InvalidArgumentException when the subscription ID is not a UUID
     * @throws TransportException       on network failure
     * @throws ApiException             when Keepz rejects the request
     * @throws EncryptionException
     */
    public function revoke(string $subscriptionId): void
    {
        $this->transport->requestWithoutResponse('POST', self::REVOKE_PATH, self::payload($subscriptionId));
    }

    /**
     * @return array<string, mixed>
     */
    private static function payload(string $subscriptionId): array
    {
        return ['subscriptionId' => Text::requireUuid($subscriptionId, 'Subscription ID')];
    }
}
