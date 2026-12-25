<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Response;

use Sevaske\Keepz\Enum\OrderStatus;
use Sevaske\Keepz\Exception\UnexpectedResponseException;
use Sevaske\Keepz\Response\Concerns\ReadsData;

/**
 * Order status, returned by the status, cancel and refund endpoints.
 */
final class OrderStatusResponse
{
    use ReadsData;

    private string $orderId;

    private string $status;

    private ?int $transactionId;

    /**
     * @param array<array-key, mixed> $data decrypted response
     *
     * @throws UnexpectedResponseException
     */
    public function __construct(array $data)
    {
        $this->orderId = self::requireString($data, 'integratorOrderId');
        $this->status = self::requireString($data, 'status');
        $this->transactionId = self::readInt($data, 'transactionId');
        $this->data = $data;
    }

    public function getOrderId(): string
    {
        return $this->orderId;
    }

    /**
     * One of {@see OrderStatus}.
     */
    public function getStatus(): string
    {
        return $this->status;
    }

    /**
     * Keepz transaction ID (null in the cancel and refund responses).
     */
    public function getTransactionId(): ?int
    {
        return $this->transactionId;
    }

    /**
     * Whether the order is paid and not refunded, even partially.
     */
    public function isPaid(): bool
    {
        return $this->status === OrderStatus::SUCCESS;
    }

    /**
     * Whether the customer has not finished the payment yet.
     */
    public function isPending(): bool
    {
        return in_array($this->status, [OrderStatus::INITIAL, OrderStatus::PROCESSING], true);
    }

    /**
     * Whether the order is fully refunded.
     */
    public function isRefunded(): bool
    {
        return in_array($this->status, [
            OrderStatus::REFUNDED_BY_INTEGRATOR,
            OrderStatus::REFUNDED_BY_OPERATOR,
            OrderStatus::REFUNDED_BY_KEEPZ,
        ], true);
    }

    public function canBeCanceled(): bool
    {
        return $this->isPending();
    }

    public function canBeRefunded(): bool
    {
        return in_array($this->status, [
            OrderStatus::SUCCESS,
            OrderStatus::PARTIALLY_REFUNDED,
            OrderStatus::REFUNDED_FAILED,
        ], true);
    }
}
