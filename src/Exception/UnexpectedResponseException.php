<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Exception;

use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Thrown when a successful response cannot be understood (invalid JSON, missing fields, ...).
 */
class UnexpectedResponseException extends ApiException
{
    public static function invalidBody(ResponseInterface $response, RequestInterface $request): self
    {
        return new self(
            'Keepz API returned a successful response with an unexpected body.',
            $response->getStatusCode(),
            [],
            $response,
            $request,
        );
    }

    /**
     * @param array<array-key, mixed> $data
     */
    public static function missingField(string $field, array $data): self
    {
        return new self(sprintf('Keepz API response has no "%s" field.', $field), 200, $data);
    }
}
