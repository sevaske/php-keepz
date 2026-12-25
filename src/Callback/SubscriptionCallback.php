<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Callback;

use Sevaske\Keepz\Enum\SubscriptionPaymentStatus;
use Sevaske\Keepz\Exception\UnexpectedResponseException;
use Sevaske\Keepz\Response\Concerns\ReadsData;

/**
 * Notification about a subscription payment sent by Keepz to your callback URL (JSON, POST). Respond with HTTP 200.
 *
 * Keepz documents no signature for callbacks: confirm the payment with
 * {@see \Sevaske\Keepz\Api\Subscriptions::history()}.
 */
final class SubscriptionCallback
{
    use ReadsData;

    private string $subscriptionId;

    private string $status;

    /**
     * @param array<array-key, mixed> $data decoded JSON body of the callback
     *
     * @throws UnexpectedResponseException when a required field is missing
     */
    public function __construct(array $data)
    {
        $this->subscriptionId = self::requireString($data, 'subscriptionId');
        $this->status = self::requireString($data, 'status');
        $this->data = $data;
    }

    public function getSubscriptionId(): string
    {
        return $this->subscriptionId;
    }

    /**
     * One of {@see SubscriptionPaymentStatus}.
     */
    public function getStatus(): string
    {
        return $this->status;
    }

    public function isCompleted(): bool
    {
        return $this->status === SubscriptionPaymentStatus::COMPLETED;
    }

    /**
     * Keepz ID of this payment: use it to ignore repeated callbacks.
     */
    public function getHistoryId(): ?int
    {
        return self::readInt($this->data, 'historyId');
    }

    /**
     * Amount as a decimal string, e.g. "10".
     */
    public function getAmount(): ?string
    {
        return self::readString($this->data, 'amount');
    }
}
