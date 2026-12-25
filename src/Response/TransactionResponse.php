<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Response;

use Sevaske\Keepz\Enum\TransactionStatus;
use Sevaske\Keepz\Exception\UnexpectedResponseException;
use Sevaske\Keepz\Response\Concerns\ReadsData;

/**
 * Direct Settlements transaction.
 *
 * Amount, IBAN, currency, description and commission are returned only by the details endpoint.
 */
final class TransactionResponse
{
    use ReadsData;

    private int $transactionId;

    private string $status;

    /**
     * @param array<array-key, mixed> $data
     *
     * @throws UnexpectedResponseException
     */
    public function __construct(array $data)
    {
        $this->transactionId = (int) self::requireString($data, 'transactionId');
        $this->status = self::requireString($data, 'status');
        $this->data = $data;
    }

    public function getTransactionId(): int
    {
        return $this->transactionId;
    }

    /**
     * One of {@see TransactionStatus}.
     */
    public function getStatus(): string
    {
        return $this->status;
    }

    public function isSuccessful(): bool
    {
        return $this->status === TransactionStatus::SUCCESS;
    }

    /**
     * Whether the transaction is still being processed: check it again later.
     */
    public function isPending(): bool
    {
        return in_array($this->status, [TransactionStatus::INITIAL, TransactionStatus::PENDING], true);
    }

    public function getStatusDescription(): ?string
    {
        return self::readString($this->data, 'statusDescription');
    }

    /**
     * Your unique ID of the transfer.
     */
    public function getUniqueId(): ?string
    {
        return self::readString($this->data, 'uniqueId');
    }

    /**
     * Creation time (ISO 8601) exactly as returned by the API.
     */
    public function getCreatedAt(): ?string
    {
        return self::readString($this->data, 'createdAt');
    }

    /**
     * Amount as a decimal string, e.g. "1000.5".
     */
    public function getAmount(): ?string
    {
        return self::readString($this->data, 'amount');
    }

    public function getCurrency(): ?string
    {
        return self::readString($this->data, 'currency');
    }

    public function getIban(): ?string
    {
        return self::readString($this->data, 'toIban');
    }

    public function getDescription(): ?string
    {
        return self::readString($this->data, 'paymentDescription');
    }

    /**
     * Commission as a decimal string, e.g. "0.01".
     */
    public function getCommissionAmount(): ?string
    {
        return self::readString($this->data, 'commissionAmount');
    }
}
