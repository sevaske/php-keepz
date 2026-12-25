<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Http;

use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Sevaske\Keepz\Exception\ApiException;
use Sevaske\Keepz\Exception\TransportException;
use Sevaske\Keepz\Exception\UnexpectedResponseException;
use Sevaske\Keepz\Support\Json;

/**
 * Low-level JSON-over-HTTP transport shared by all Keepz APIs.
 *
 * @internal not covered by the backward compatibility promise
 */
final class HttpTransport
{
    private ClientInterface $httpClient;

    private RequestFactoryInterface $requestFactory;

    private StreamFactoryInterface $streamFactory;

    private string $baseUri;

    private string $userAgent;

    public function __construct(
        ClientInterface $httpClient,
        RequestFactoryInterface $requestFactory,
        StreamFactoryInterface $streamFactory,
        string $baseUri,
        string $userAgent
    ) {
        $this->httpClient = $httpClient;
        $this->requestFactory = $requestFactory;
        $this->streamFactory = $streamFactory;
        $this->baseUri = rtrim($baseUri, '/');
        $this->userAgent = $userAgent;
    }

    /**
     * Sends a request and returns the decoded JSON body of a successful response.
     *
     * @param array<string, string>     $query
     * @param array<string, mixed>|null $payload     JSON body
     * @param string|null               $accessToken bearer token
     *
     * @return array<array-key, mixed> empty when the response has no body
     *
     * @throws TransportException          on network failure
     * @throws ApiException                when the API returns an error
     * @throws UnexpectedResponseException when a successful response is not valid JSON
     */
    public function request(
        string $method,
        string $path,
        array $query = [],
        ?array $payload = null,
        #[\SensitiveParameter]
        ?string $accessToken = null
    ): array {
        $uri = $this->baseUri . $path;

        if ($query !== []) {
            // RFC 3986 encoding matters: a raw "+" of a Base64 value would be read as a space.
            $uri .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        $request = $this->requestFactory
            ->createRequest($method, $uri)
            ->withHeader('Accept', 'application/json')
            ->withHeader('User-Agent', $this->userAgent);

        if ($accessToken !== null) {
            $request = $request->withHeader('Authorization', 'Bearer ' . $accessToken);
        }

        if ($payload !== null) {
            $request = $request
                ->withHeader('Content-Type', 'application/json')
                ->withBody($this->streamFactory->createStream(Json::encode($payload)));
        }

        return $this->send($request);
    }

    /**
     * @return array<array-key, mixed>
     */
    private function send(RequestInterface $request): array
    {
        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            throw TransportException::fromClientException($e, $request);
        }

        $body = trim((string) $response->getBody());
        $data = Json::decode($body);

        if ($this->isErrorResponse($response, $data)) {
            throw ApiException::fromResponse($response, $data, $request);
        }

        if ($data === null && $body !== '') {
            throw UnexpectedResponseException::invalidBody($response, $request);
        }

        return $data ?? [];
    }

    /**
     * @param array<array-key, mixed>|null $data
     */
    private function isErrorResponse(ResponseInterface $response, ?array $data): bool
    {
        $statusCode = $response->getStatusCode();

        if ($statusCode < 200 || $statusCode >= 300) {
            return true;
        }

        // Defensive: only error bodies have a top-level "statusCode", whatever the HTTP status is.
        return isset($data['statusCode']);
    }
}
