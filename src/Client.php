<?php

declare(strict_types=1);

namespace Sevaske\Keepz;

use Sevaske\Keepz\Api\Cards;
use Sevaske\Keepz\Api\Orders;
use Sevaske\Keepz\Api\Subscriptions;
use Sevaske\Keepz\Crypto\EnvelopeEncrypter;
use Sevaske\Keepz\Exception\ConfigurationException;
use Sevaske\Keepz\Exception\InvalidArgumentException;
use Sevaske\Keepz\Http\EncryptedTransport;
use Sevaske\Keepz\Support\Text;

/**
 * Client of the Keepz eCommerce and Subscriptions APIs.
 *
 *     $keepz = new Client('integrator-id', $keepzPublicKey, $yourPrivateKey);
 *
 *     $response = $keepz->orders()->create(Order::create($orderId, $receiverId, '19.99'));
 *     $status   = $keepz->orders()->status($orderId);
 *
 * For payouts see {@see SettlementsClient}.
 */
final class Client
{
    public const VERSION = '0.1.0';

    public const BASE_URI = 'https://gateway.keepz.me/ecommerce-service';
    public const SANDBOX_BASE_URI = 'https://gateway.dev.keepz.me/ecommerce-service';

    private EncryptedTransport $transport;

    private ClientOptions $options;

    private ?Orders $orders = null;

    private ?Cards $cards = null;

    private ?Subscriptions $subscriptions = null;

    /**
     * Keys may be PEM strings or bare Base64 strings without the BEGIN / END lines.
     *
     * @param string             $integratorId integrator ID provided by Keepz
     * @param string             $publicKey    RSA public key of Keepz
     * @param string             $privateKey   your RSA private key
     * @param ClientOptions|null $options      optional environment, HTTP client, timezone, ...
     *
     * @throws InvalidArgumentException when the integrator ID is not a UUID
     * @throws ConfigurationException   when a key is invalid or no PSR-18 client / PSR-17 factory is available
     */
    public function __construct(
        string $integratorId,
        #[\SensitiveParameter]
        string $publicKey,
        #[\SensitiveParameter]
        string $privateKey,
        ?ClientOptions $options = null
    ) {
        $this->options = $options ?? new ClientOptions();

        $baseUri = $this->options->resolveBaseUri(self::BASE_URI, self::SANDBOX_BASE_URI);

        $this->transport = new EncryptedTransport(
            $this->options->createTransport($baseUri),
            new EnvelopeEncrypter($publicKey, $privateKey),
            Text::requireUuid($integratorId, 'Integrator ID'),
        );
    }

    /**
     * Orders: create, status, cancel, refund.
     */
    public function orders(): Orders
    {
        if ($this->orders === null) {
            $this->orders = new Orders($this->transport, $this->options->getTimezone());
        }

        return $this->orders;
    }

    /**
     * Saved cards.
     */
    public function cards(): Cards
    {
        if ($this->cards === null) {
            $this->cards = new Cards($this->transport);
        }

        return $this->cards;
    }

    /**
     * Subscriptions: payment history, revocation.
     */
    public function subscriptions(): Subscriptions
    {
        if ($this->subscriptions === null) {
            $this->subscriptions = new Subscriptions($this->transport);
        }

        return $this->subscriptions;
    }

    public function getOptions(): ClientOptions
    {
        return $this->options;
    }
}
