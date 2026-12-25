<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Tests\Api;

use Http\Mock\Client as MockClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Sevaske\Keepz\Client;
use Sevaske\Keepz\ClientOptions;
use Sevaske\Keepz\Tests\Keys;

abstract class ApiTestCase extends TestCase
{
    protected const INTEGRATOR_ID = 'ce3a3476-a542-4e5d-a957-72fcd0e35d2c';
    protected const RECEIVER_ID = '90434fa9-46df-4c44-a4d1-da742ac815da';
    protected const ORDER_ID = '3fa85f64-5717-4562-b3fc-2c963f66afa6';

    protected MockClient $http;

    protected ClientOptions $options;

    protected Client $client;

    protected function setUp(): void
    {
        $factory = new Psr17Factory();
        $this->http = new MockClient($factory);
        $this->options = ClientOptions::create()
            ->withHttpClient($this->http)
            ->withRequestFactory($factory)
            ->withStreamFactory($factory);
        $this->client = new Client(
            self::INTEGRATOR_ID,
            Keys::public('keepz'),
            Keys::private('integrator'),
            $this->options,
        );
    }

    /**
     * @param array<array-key, mixed> $body
     */
    protected static function json(int $status, array $body): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], json_encode($body, JSON_THROW_ON_ERROR));
    }

    /**
     * @param array<array-key, mixed> $data
     */
    protected static function encrypted(array $data): Response
    {
        return self::json(200, Keys::keepzEncrypter()->encrypt($data));
    }

    protected function lastRequest(): RequestInterface
    {
        $request = $this->http->getLastRequest();
        self::assertInstanceOf(RequestInterface::class, $request);

        return $request;
    }

    /**
     * Asserts that the request carries a valid envelope in the JSON body and returns the decrypted payload.
     *
     * @return array<array-key, mixed>
     */
    protected static function payloadFromBody(RequestInterface $request): array
    {
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame('', $request->getUri()->getQuery());

        $envelope = json_decode((string) $request->getBody(), true);
        self::assertIsArray($envelope);
        self::assertTrue($envelope['aes']);

        return self::decryptEnvelope($envelope);
    }

    /**
     * Asserts that the request carries a valid envelope in the query string and returns the decrypted payload.
     *
     * @return array<array-key, mixed>
     */
    protected static function payloadFromQuery(RequestInterface $request): array
    {
        self::assertSame('', (string) $request->getBody());
        self::assertStringNotContainsString('+', $request->getUri()->getQuery());

        parse_str($request->getUri()->getQuery(), $envelope);
        self::assertSame('true', $envelope['aes']);

        return self::decryptEnvelope($envelope);
    }

    /**
     * @param array<array-key, mixed> $envelope
     *
     * @return array<array-key, mixed>
     */
    private static function decryptEnvelope(array $envelope): array
    {
        self::assertSame(['identifier', 'encryptedData', 'encryptedKeys', 'aes'], array_keys($envelope));
        self::assertSame(self::INTEGRATOR_ID, $envelope['identifier']);
        self::assertIsString($envelope['encryptedData']);
        self::assertIsString($envelope['encryptedKeys']);

        return Keys::keepzEncrypter()->decrypt($envelope['encryptedData'], $envelope['encryptedKeys']);
    }
}
