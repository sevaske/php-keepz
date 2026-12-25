<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Callback;

use Sevaske\Keepz\Enum\OrderStatus;
use Sevaske\Keepz\Exception\UnexpectedResponseException;
use Sevaske\Keepz\Response\Concerns\ReadsData;
use Sevaske\Keepz\Response\SavedCard;

/**
 * Payment notification sent by Keepz to your callback URL (JSON, POST). Respond with HTTP 200.
 *
 * Keepz documents no signature for callbacks, so anyone who knows the URL can send a fake one.
 * Before fulfilling an order, confirm its status with {@see \Sevaske\Keepz\Api\Orders::status()}.
 */
final class PaymentCallback
{
    use ReadsData;

    private string $orderId;

    private string $status;

    /**
     * @param array<array-key, mixed> $data decoded JSON body of the callback
     *
     * @throws UnexpectedResponseException when a required field is missing
     */
    public function __construct(array $data)
    {
        $this->orderId = self::requireString($data, 'integratorOrderId');
        $this->status = self::requireString($data, 'status');
        $this->data = $data;
    }

    public function getOrderId(): string
    {
        return $this->orderId;
    }

    /**
     * {@see OrderStatus::SUCCESS} or {@see OrderStatus::FAILED}.
     */
    public function getStatus(): string
    {
        return $this->status;
    }

    /**
     * Whether the callback reports a successful payment. It is a claim, not a proof: see the class description.
     */
    public function isSuccessful(): bool
    {
        return $this->status === OrderStatus::SUCCESS;
    }

    /**
     * Paid amount as a decimal string, e.g. "140.5".
     */
    public function getAmount(): ?string
    {
        return self::readString($this->data, 'amount');
    }

    /**
     * Currency displayed to the customer.
     */
    public function getCurrency(): ?string
    {
        return self::readString($this->data, 'initialCurrency');
    }

    /**
     * Amount withdrawn from the card (only if enabled by Keepz).
     */
    public function getAcquiringAmount(): ?string
    {
        return self::readString($this->data, 'acquiringAmount');
    }

    /**
     * Currency withdrawn from the card (only if enabled by Keepz).
     */
    public function getAcquiringCurrency(): ?string
    {
        return self::readString($this->data, 'acquiringCurrency');
    }

    public function getReceiverId(): ?string
    {
        return self::readString($this->data, 'receiverId');
    }

    public function getTransactionId(): ?int
    {
        return self::readInt($this->data, 'transactionId');
    }

    /**
     * Saved card, present only for orders created with {@see \Sevaske\Keepz\Order\Order::withCardSaving()}.
     */
    public function getCard(): ?SavedCard
    {
        $card = $this->data['cardInfo'] ?? null;

        return is_array($card) && isset($card['token']) ? new SavedCard($card) : null;
    }
}
