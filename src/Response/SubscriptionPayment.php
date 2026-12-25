<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Response;

use Sevaske\Keepz\Enum\SubscriptionPaymentStatus;
use Sevaske\Keepz\Exception\UnexpectedResponseException;
use Sevaske\Keepz\Response\Concerns\ReadsData;

/**
 * One payment attempt of a subscription.
 */
final class SubscriptionPayment
{
    use ReadsData;

    private string $status;

    /**
     * @param array<array-key, mixed> $data
     *
     * @throws UnexpectedResponseException
     */
    public function __construct(array $data)
    {
        $this->status = self::requireString($data, 'status');
        $this->data = $data;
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
     * Time of the attempt (ISO 8601), e.g. "2026-07-08T10:21:33Z".
     */
    public function getTime(): ?string
    {
        return self::readString($this->data, 'time');
    }

    /**
     * Time of the refund (ISO 8601), if any.
     */
    public function getRefundTime(): ?string
    {
        return self::readString($this->data, 'refundTime');
    }

    /**
     * Refunded amount as a decimal string, if any.
     */
    public function getRefundedAmount(): ?string
    {
        return self::readString($this->data, 'refundedAmount');
    }

    public function getFailReason(): ?string
    {
        return self::readString($this->data, 'failReason');
    }
}
