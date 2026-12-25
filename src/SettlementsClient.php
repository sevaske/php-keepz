<?php

declare(strict_types=1);

namespace Sevaske\Keepz;

use Sevaske\Keepz\Contracts\TokenStore;
use Sevaske\Keepz\Enum\Currency;
use Sevaske\Keepz\Exception\ApiException;
use Sevaske\Keepz\Exception\AuthenticationException;
use Sevaske\Keepz\Exception\ConfigurationException;
use Sevaske\Keepz\Exception\InvalidArgumentException;
use Sevaske\Keepz\Exception\TransportException;
use Sevaske\Keepz\Exception\UnexpectedResponseException;
use Sevaske\Keepz\Http\HttpTransport;
use Sevaske\Keepz\Response\BalanceResponse;
use Sevaske\Keepz\Response\TransactionResponse;
use Sevaske\Keepz\Settlement\AccessToken;
use Sevaske\Keepz\Settlement\InMemoryTokenStore;
use Sevaske\Keepz\Settlement\Transfer;
use Sevaske\Keepz\Support\Text;

/**
 * Client of the Keepz Direct Settlements API: transfers from your Keepz balance.
 *
 *     $settlements = new SettlementsClient('client-id', 'client-secret');
 *
 *     $transaction = $settlements->transfer(Transfer::toIban($uniqueId, $iban, 1000, Currency::GEL, 'Invoice 42'));
 *     $transaction = $settlements->transaction($transaction->getTransactionId());
 *     $balance     = $settlements->balance(Currency::GEL);
 *
 * Access tokens are requested, reused and refreshed automatically.
 */
final class SettlementsClient
{
    public const BASE_URI = 'https://distributor.keepz.me';
    public const SANDBOX_BASE_URI = 'https://distributor.dev.keepz.me';

    private const TOKEN_PATH = '/api/auth';
    private const TRANSFER_PATH = '/api/distributor';
    private const TRANSACTION_PATH = '/api/distributor/details';
    private const BALANCE_PATH = '/api/distributor/balance/check';

    private string $clientId;

    private string $clientSecret;

    private HttpTransport $transport;

    private TokenStore $tokenStore;

    private string $tokenKey;

    /**
     * @param ClientOptions|null $options    optional environment, HTTP client, ...
     * @param TokenStore|null    $tokenStore storage of access tokens (in memory by default)
     *
     * @throws InvalidArgumentException when the client ID or secret is empty
     * @throws ConfigurationException   when no PSR-18 client / PSR-17 factory is available
     */
    public function __construct(
        string $clientId,
        #[\SensitiveParameter]
        string $clientSecret,
        ?ClientOptions $options = null,
        ?TokenStore $tokenStore = null
    ) {
        $options = $options ?? new ClientOptions();
        $baseUri = $options->resolveBaseUri(self::BASE_URI, self::SANDBOX_BASE_URI);

        $this->clientId = Text::requireNonEmpty($clientId, 'Client ID');
        $this->clientSecret = Text::requireNonEmpty($clientSecret, 'Client secret');
        $this->transport = $options->createTransport($baseUri);
        $this->tokenStore = $tokenStore ?? new InMemoryTokenStore();
        $this->tokenKey = 'keepz_token_' . hash('sha256', $baseUri . '|' . $this->clientId);
    }

    /**
     * Creates a transfer. It is processed asynchronously: check {@see transaction()} until it is not pending.
     *
     * @throws TransportException on network failure: retry with the same unique ID
     * @throws ApiException       when Keepz rejects the request
     */
    public function transfer(Transfer $transfer): TransactionResponse
    {
        return new TransactionResponse($this->request('POST', self::TRANSFER_PATH, [], $transfer->toArray()));
    }

    /**
     * Returns the details and the current status of a transaction.
     *
     * @param int $transactionId Keepz ID, see {@see TransactionResponse::getTransactionId()}
     *
     * @throws TransportException on network failure
     * @throws ApiException       when Keepz rejects the request
     */
    public function transaction(int $transactionId): TransactionResponse
    {
        $query = ['transaction_id' => (string) $transactionId];

        return new TransactionResponse($this->request('GET', self::TRANSACTION_PATH, $query));
    }

    /**
     * Returns the available balance.
     *
     * @param string|null $currency one of {@see Currency}, or null for the default account
     *
     * @throws TransportException on network failure
     * @throws ApiException       when Keepz rejects the request
     */
    public function balance(?string $currency = null): BalanceResponse
    {
        $query = $currency === null ? [] : ['currency' => $currency];

        return new BalanceResponse($this->request('GET', self::BALANCE_PATH, $query));
    }

    /**
     * @param array<string, string>     $query
     * @param array<string, mixed>|null $payload
     *
     * @return array<array-key, mixed>
     */
    private function request(string $method, string $path, array $query = [], ?array $payload = null): array
    {
        $token = $this->tokenStore->get($this->tokenKey);

        if ($token !== null && !$token->isExpired()) {
            try {
                return self::unwrap($this->transport->request($method, $path, $query, $payload, $token->getValue()));
            } catch (AuthenticationException $e) {
                // The stored token was revoked before its expiration: get a new one and try once more.
                $this->tokenStore->forget($this->tokenKey);
            }
        }

        $token = $this->requestToken();
        $this->tokenStore->put($this->tokenKey, $token);

        return self::unwrap($this->transport->request($method, $path, $query, $payload, $token->getValue()));
    }

    private function requestToken(): AccessToken
    {
        $requestedAt = time();

        $data = self::unwrap($this->transport->request('POST', self::TOKEN_PATH, [], [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'grant_type' => 'client_credentials',
        ]));

        $token = $data['access_token'] ?? null;
        $expiresIn = $data['expires_in'] ?? null;

        if (!is_string($token) || $token === '') {
            // The body is not attached: it may contain credentials.
            throw UnexpectedResponseException::missingField('access_token', []);
        }

        return new AccessToken($token, $requestedAt + (is_numeric($expiresIn) ? (int) $expiresIn : 0));
    }

    /**
     * Successful responses are wrapped: {"value": {...}}.
     *
     * @param array<array-key, mixed> $data
     *
     * @return array<array-key, mixed>
     */
    private static function unwrap(array $data): array
    {
        $value = $data['value'] ?? null;

        return is_array($value) ? $value : $data;
    }
}
