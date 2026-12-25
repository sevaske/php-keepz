<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Response;

use Sevaske\Keepz\Exception\UnexpectedResponseException;
use Sevaske\Keepz\Response\Concerns\ReadsData;

/**
 * Saved (tokenized) card.
 */
final class SavedCard
{
    use ReadsData;

    private string $token;

    /**
     * @param array<array-key, mixed> $data
     *
     * @throws UnexpectedResponseException
     */
    public function __construct(array $data)
    {
        $this->token = self::requireString($data, 'token');
        $this->data = $data;
    }

    /**
     * Token to pass to {@see \Sevaske\Keepz\Order\Order::withSavedCard()}.
     */
    public function getToken(): string
    {
        return $this->token;
    }

    /**
     * Bank that processed the payment, e.g. "CREDO".
     */
    public function getProvider(): ?string
    {
        return self::readString($this->data, 'provider');
    }

    /**
     * Masked card number, e.g. "411111******1111".
     */
    public function getMask(): ?string
    {
        return self::readString($this->data, 'cardMask');
    }

    /**
     * Expiration date in the MM/YY format, e.g. "12/27".
     */
    public function getExpirationDate(): ?string
    {
        return self::readString($this->data, 'expirationDate');
    }

    /**
     * Card brand, e.g. "VISA".
     */
    public function getBrand(): ?string
    {
        return self::readString($this->data, 'cardBrand');
    }
}
