<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Order;

use Sevaske\Keepz\Enum\ReceiverType;
use Sevaske\Keepz\Exception\InvalidArgumentException;
use Sevaske\Keepz\Support\Amount;
use Sevaske\Keepz\Support\Text;

/**
 * One recipient of a split order ("splitDetails") or of a split refund ("refundDetails").
 */
final class Recipient
{
    private string $type;

    private string $identifier;

    private Amount $amount;

    private function __construct(string $type, string $identifier, Amount $amount)
    {
        $this->type = $type;
        $this->identifier = $identifier;
        $this->amount = $amount;
    }

    /**
     * Branch registered in Keepz.
     *
     * @param int|float|string $amount
     *
     * @throws InvalidArgumentException
     */
    public static function branch(string $branchId, $amount): self
    {
        return new self(ReceiverType::BRANCH, Text::requireUuid($branchId, 'Branch ID'), Amount::positive($amount));
    }

    /**
     * User registered in Keepz.
     *
     * @param int|float|string $amount
     *
     * @throws InvalidArgumentException
     */
    public static function user(string $userId, $amount): self
    {
        return new self(ReceiverType::USER, Text::requireUuid($userId, 'User ID'), Amount::positive($amount));
    }

    /**
     * External bank account.
     *
     * @param int|float|string $amount
     *
     * @throws InvalidArgumentException
     */
    public static function iban(string $iban, $amount): self
    {
        $iban = Text::requireNonEmpty(Text::normalizeIban($iban), 'IBAN');

        return new self(ReceiverType::IBAN, $iban, Amount::positive($amount));
    }

    /**
     * One of {@see ReceiverType}.
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * UUID of a branch or a user, or an IBAN.
     */
    public function getIdentifier(): string
    {
        return $this->identifier;
    }

    /**
     * Amount as a decimal string, e.g. "75.00".
     */
    public function getAmount(): string
    {
        return $this->amount->toString();
    }

    /**
     * @return array{receiverType: string, receiverIdentifier: string, amount: int|float}
     */
    public function toArray(): array
    {
        return [
            'receiverType' => $this->type,
            'receiverIdentifier' => $this->identifier,
            'amount' => $this->amount->toNumber(),
        ];
    }

    /**
     * @internal
     *
     * @param list<self> $recipients
     *
     * @return list<array{receiverType: string, receiverIdentifier: string, amount: int|float}>
     */
    public static function listToArray(array $recipients): array
    {
        $items = [];

        foreach ($recipients as $recipient) {
            $items[] = $recipient->toArray();
        }

        return $items;
    }

    /**
     * @internal
     *
     * @param array<array-key, self> $recipients
     */
    public static function sumInMinorUnits(array $recipients): int
    {
        $sum = 0;

        foreach ($recipients as $recipient) {
            $sum += $recipient->amount->getMinorUnits();
        }

        return $sum;
    }

    /**
     * @internal
     *
     * @param array<array-key, self> $recipients
     */
    public static function assertUnique(array $recipients): void
    {
        $seen = [];

        foreach ($recipients as $recipient) {
            $key = strtolower($recipient->type . ':' . $recipient->identifier);

            if (isset($seen[$key])) {
                throw new InvalidArgumentException(sprintf('Recipient "%s" is listed more than once.', $recipient->identifier));
            }

            $seen[$key] = true;
        }
    }
}
