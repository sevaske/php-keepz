<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Http;

use Sevaske\Keepz\Crypto\EnvelopeEncrypter;
use Sevaske\Keepz\Exception\UnexpectedResponseException;

/**
 * Transport of the eCommerce and Subscriptions APIs: encrypts requests and decrypts responses.
 *
 * @internal not covered by the backward compatibility promise
 */
final class EncryptedTransport
{
    private HttpTransport $transport;

    private EnvelopeEncrypter $encrypter;

    private string $integratorId;

    public function __construct(HttpTransport $transport, EnvelopeEncrypter $encrypter, string $integratorId)
    {
        $this->transport = $transport;
        $this->encrypter = $encrypter;
        $this->integratorId = $integratorId;
    }

    public function getIntegratorId(): string
    {
        return $this->integratorId;
    }

    /**
     * Sends the encrypted payload in the JSON body.
     *
     * @param array<string, mixed> $payload
     *
     * @return array<array-key, mixed> decrypted response
     */
    public function requestWithBody(string $method, string $path, array $payload): array
    {
        $envelope = ['identifier' => $this->integratorId] + $this->encrypter->encrypt($payload);

        return $this->decrypt($this->transport->request($method, $path, [], $envelope));
    }

    /**
     * Sends the encrypted payload in the query string.
     *
     * @param array<string, mixed> $payload
     *
     * @return array<array-key, mixed> decrypted response
     */
    public function requestWithQuery(string $method, string $path, array $payload): array
    {
        return $this->decrypt($this->sendInQuery($method, $path, $payload));
    }

    /**
     * Same as {@see requestWithQuery()}, for endpoints that respond with an empty body.
     *
     * @param array<string, mixed> $payload
     */
    public function requestWithoutResponse(string $method, string $path, array $payload): void
    {
        $this->sendInQuery($method, $path, $payload);
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<array-key, mixed>
     */
    private function sendInQuery(string $method, string $path, array $payload): array
    {
        $envelope = $this->encrypter->encrypt($payload);

        return $this->transport->request($method, $path, [
            'identifier' => $this->integratorId,
            'encryptedData' => $envelope['encryptedData'],
            'encryptedKeys' => $envelope['encryptedKeys'],
            'aes' => 'true',
        ]);
    }

    /**
     * @param array<array-key, mixed> $response
     *
     * @return array<array-key, mixed>
     */
    private function decrypt(array $response): array
    {
        foreach (['encryptedData', 'encryptedKeys'] as $field) {
            if (!isset($response[$field]) || !is_string($response[$field])) {
                throw UnexpectedResponseException::missingField($field, $response);
            }
        }

        return $this->encrypter->decrypt($response['encryptedData'], $response['encryptedKeys']);
    }
}
