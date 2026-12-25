<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Exception;

use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Sevaske\Keepz\Enum\ErrorCode;
use Sevaske\Keepz\Enum\ExceptionGroup;
use Sevaske\Keepz\Support\Text;

/**
 * Thrown when the Keepz API responds with an error.
 *
 * Use {@see ApiException::fromResponse()} to get the most specific subclass for a given response.
 */
class ApiException extends \RuntimeException implements KeepzException
{
    private const EXCEPTION_CLASS_BY_GROUP = [
        ExceptionGroup::VALIDATION => ValidationException::class,
        ExceptionGroup::BUSINESS_LOGIC => BusinessLogicException::class,
        ExceptionGroup::AUTH => ForbiddenException::class,
        ExceptionGroup::EXTERNAL_REST => ServerException::class,
        ExceptionGroup::RESOURCE_NOT_FOUND => NotFoundException::class,
        ExceptionGroup::GENERAL => ServerException::class,
        ExceptionGroup::INTERNAL_REST => ServerException::class,
    ];

    /**
     * Used when the body has no "exceptionGroup" (Direct Settlements never send it).
     */
    private const EXCEPTION_CLASS_BY_STATUS_CODE = [
        400 => ValidationException::class,
        401 => AuthenticationException::class,
        403 => ForbiddenException::class,
        404 => NotFoundException::class,
        409 => BusinessLogicException::class,
        410 => BusinessLogicException::class,
        422 => ValidationException::class,
        429 => RateLimitException::class,
        451 => BusinessLogicException::class,
    ];

    private int $statusCode;

    /**
     * @var array<array-key, mixed>
     */
    private array $responseData;

    private ?ResponseInterface $response;

    private ?RequestInterface $request;

    /**
     * @param array<array-key, mixed> $responseData
     */
    final public function __construct(
        string $message,
        int $statusCode,
        array $responseData = [],
        ?ResponseInterface $response = null,
        ?RequestInterface $request = null,
        ?\Throwable $previous = null
    ) {
        $this->statusCode = $statusCode;
        $this->responseData = $responseData;
        $this->response = $response;
        $this->request = $request;

        parent::__construct($message, $this->getErrorCode() ?? $statusCode, $previous);
    }

    /**
     * Creates the most specific exception for the given error response.
     *
     * @param array<array-key, mixed>|null $data decoded JSON body, if any
     */
    public static function fromResponse(
        ResponseInterface $response,
        ?array $data = null,
        ?RequestInterface $request = null
    ): self {
        $data = $data ?? [];

        $exceptionClass = self::exceptionClassFor(
            $response->getStatusCode(),
            self::intOrNull($data['statusCode'] ?? null),
            self::intOrNull($data['exceptionGroup'] ?? null),
        );
        $message = Text::nonEmptyOrNull($data['message'] ?? null) ?? self::defaultMessage($response);

        return new $exceptionClass($message, $response->getStatusCode(), $data, $response, $request);
    }

    /**
     * HTTP status code of the response, e.g. 403.
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Keepz error code ("statusCode" in the body), e.g. 6031. See {@see ErrorCode}.
     */
    public function getErrorCode(): ?int
    {
        return self::intOrNull($this->responseData['statusCode'] ?? null);
    }

    /**
     * Keepz exception group, e.g. 3. See {@see ExceptionGroup}. Always null for Direct Settlements.
     */
    public function getExceptionGroup(): ?int
    {
        return self::intOrNull($this->responseData['exceptionGroup'] ?? null);
    }

    /**
     * Decoded JSON body of the error response (empty when the body was not JSON).
     *
     * @return array<array-key, mixed>
     */
    public function getResponseData(): array
    {
        return $this->responseData;
    }

    public function getResponse(): ?ResponseInterface
    {
        return $this->response;
    }

    public function getRequest(): ?RequestInterface
    {
        return $this->request;
    }

    /**
     * @return class-string<ApiException>
     */
    private static function exceptionClassFor(int $statusCode, ?int $errorCode, ?int $group): string
    {
        if ($errorCode === ErrorCode::INCORRECT_CREDENTIALS) {
            return AuthenticationException::class;
        }

        if ($group !== null && isset(self::EXCEPTION_CLASS_BY_GROUP[$group])) {
            return self::EXCEPTION_CLASS_BY_GROUP[$group];
        }

        if (isset(self::EXCEPTION_CLASS_BY_STATUS_CODE[$statusCode])) {
            return self::EXCEPTION_CLASS_BY_STATUS_CODE[$statusCode];
        }

        return $statusCode >= 500 ? ServerException::class : self::class;
    }

    /**
     * "Keepz API error (HTTP 403): Forbidden"
     */
    private static function defaultMessage(ResponseInterface $response): string
    {
        $message = sprintf('Keepz API error (HTTP %d)', $response->getStatusCode());
        $reasonPhrase = $response->getReasonPhrase();

        return $reasonPhrase === '' ? $message : $message . ': ' . $reasonPhrase;
    }

    /**
     * @param mixed $value
     */
    private static function intOrNull($value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
