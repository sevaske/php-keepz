<?php

declare(strict_types=1);

namespace Sevaske\Keepz;

use Http\Discovery\Exception as DiscoveryException;
use Http\Discovery\Psr17FactoryDiscovery;
use Http\Discovery\Psr18ClientDiscovery;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Sevaske\Keepz\Exception\ConfigurationException;
use Sevaske\Keepz\Exception\InvalidArgumentException;
use Sevaske\Keepz\Http\HttpTransport;
use Sevaske\Keepz\Support\Text;

/**
 * Immutable optional configuration of {@see Client} and {@see SettlementsClient}.
 *
 *     $options = ClientOptions::create()
 *         ->withSandbox()              // test environment
 *         ->withHttpClient($guzzle);   // any PSR-18 client
 *
 * Anything not configured explicitly is discovered automatically (php-http/discovery).
 */
final class ClientOptions
{
    public const DEFAULT_TIMEZONE = 'Asia/Tbilisi';

    private ?ClientInterface $httpClient = null;

    private ?RequestFactoryInterface $requestFactory = null;

    private ?StreamFactoryInterface $streamFactory = null;

    private bool $sandbox = false;

    private ?string $baseUri = null;

    private \DateTimeZone $timezone;

    private ?string $userAgent = null;

    public function __construct()
    {
        $this->timezone = new \DateTimeZone(self::DEFAULT_TIMEZONE);
    }

    public static function create(): self
    {
        return new self();
    }

    /**
     * Uses the given PSR-18 HTTP client (configure timeouts, proxies, retries etc. on it).
     */
    public function withHttpClient(ClientInterface $httpClient): self
    {
        $clone = clone $this;
        $clone->httpClient = $httpClient;

        return $clone;
    }

    public function withRequestFactory(RequestFactoryInterface $requestFactory): self
    {
        $clone = clone $this;
        $clone->requestFactory = $requestFactory;

        return $clone;
    }

    public function withStreamFactory(StreamFactoryInterface $streamFactory): self
    {
        $clone = clone $this;
        $clone->streamFactory = $streamFactory;

        return $clone;
    }

    /**
     * Switches between the test (*.dev.keepz.me) and live (*.keepz.me) environments.
     */
    public function withSandbox(bool $sandbox = true): self
    {
        $clone = clone $this;
        $clone->sandbox = $sandbox;

        return $clone;
    }

    /**
     * Overrides the API base URI, regardless of the environment (useful for proxies and testing).
     */
    public function withBaseUri(string $baseUri): self
    {
        $clone = clone $this;
        $clone->baseUri = rtrim(Text::requireUrl($baseUri, 'Base URI'), '/');

        return $clone;
    }

    /**
     * Timezone in which order dates ("validUntil", "startDate") are sent to Keepz.
     *
     * Keepz does not document the expected timezone, so it defaults to the Georgian one.
     *
     * @param \DateTimeZone|string $timezone
     */
    public function withTimezone($timezone): self
    {
        $clone = clone $this;
        $clone->timezone = self::toTimezone($timezone);

        return $clone;
    }

    /**
     * Overrides the User-Agent header sent with every request.
     */
    public function withUserAgent(string $userAgent): self
    {
        $clone = clone $this;
        $clone->userAgent = $userAgent;

        return $clone;
    }

    public function getHttpClient(): ?ClientInterface
    {
        return $this->httpClient;
    }

    public function getRequestFactory(): ?RequestFactoryInterface
    {
        return $this->requestFactory;
    }

    public function getStreamFactory(): ?StreamFactoryInterface
    {
        return $this->streamFactory;
    }

    public function isSandbox(): bool
    {
        return $this->sandbox;
    }

    /**
     * Custom base URI, or null when the default one of the environment is used.
     */
    public function getBaseUri(): ?string
    {
        return $this->baseUri;
    }

    public function getTimezone(): \DateTimeZone
    {
        return $this->timezone;
    }

    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    /**
     * @internal
     */
    public function resolveBaseUri(string $liveBaseUri, string $sandboxBaseUri): string
    {
        return $this->baseUri ?? ($this->sandbox ? $sandboxBaseUri : $liveBaseUri);
    }

    /**
     * @internal
     *
     * @throws ConfigurationException when no PSR-18 client / PSR-17 factory is available
     */
    public function createTransport(string $baseUri): HttpTransport
    {
        try {
            return new HttpTransport(
                $this->httpClient ?? Psr18ClientDiscovery::find(),
                $this->requestFactory ?? Psr17FactoryDiscovery::findRequestFactory(),
                $this->streamFactory ?? Psr17FactoryDiscovery::findStreamFactory(),
                $baseUri,
                $this->userAgent ?? sprintf('sevaske-php-keepz/%s (PHP %s)', Client::VERSION, PHP_VERSION),
            );
        } catch (DiscoveryException $e) {
            $message = 'No PSR-18 HTTP client or PSR-17 factory found. Install one '
                . '(e.g. "composer require guzzlehttp/guzzle") or pass it explicitly via ClientOptions.';

            throw new ConfigurationException($message, 0, $e);
        }
    }

    /**
     * @param mixed $timezone
     */
    private static function toTimezone($timezone): \DateTimeZone
    {
        if ($timezone instanceof \DateTimeZone) {
            return $timezone;
        }

        if (!is_string($timezone)) {
            throw new InvalidArgumentException('Timezone must be a string or an instance of DateTimeZone.');
        }

        try {
            return new \DateTimeZone($timezone);
        } catch (\Exception $e) {
            throw new InvalidArgumentException(sprintf('Invalid timezone "%s".', $timezone), 0, $e);
        }
    }
}
