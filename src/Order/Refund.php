<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Order;

use Sevaske\Keepz\Enum\RefundInitiator;
use Sevaske\Keepz\Exception\InvalidArgumentException;
use Sevaske\Keepz\Support\Amount;
use Sevaske\Keepz\Support\Text;

/**
 * An immutable full or partial refund of a paid order.
 */
final class Refund
{
    private string $orderId;

    private Amount $amount;

    private ?string $initiator = null;

    /**
     * @var list<Recipient>
     */
    private array $recipients = [];

    private function __construct(string $orderId, Amount $amount)
    {
        $this->orderId = Text::requireUuid($orderId, 'Order ID');
        $this->amount = $amount;
    }

    /**
     * @param int|float|string $amount amount to refund, not more than the order amount
     *
     * @throws InvalidArgumentException
     */
    public static function create(string $orderId, $amount): self
    {
        return new self($orderId, Amount::positive($amount));
    }

    public function getOrderId(): string
    {
        return $this->orderId;
    }

    /**
     * Amount as a decimal string, e.g. "19.99".
     */
    public function getAmount(): string
    {
        return $this->amount->toString();
    }

    /**
     * @param string $initiator one of {@see RefundInitiator}
     */
    public function withInitiator(string $initiator): self
    {
        $clone = clone $this;
        $clone->initiator = Text::requireNonEmpty($initiator, 'Refund initiator');

        return $clone;
    }

    /**
     * How much to take back from every recipient of a split order.
     *
     * @throws InvalidArgumentException
     */
    public function withRecipients(Recipient ...$recipients): self
    {
        Recipient::assertUnique($recipients);

        if (Recipient::sumInMinorUnits($recipients) > $this->amount->getMinorUnits()) {
            throw new InvalidArgumentException(sprintf(
                'Recipient amounts must not exceed the refund amount %s.',
                $this->amount->toString(),
            ));
        }

        $clone = clone $this;
        $clone->recipients = array_values($recipients);

        return $clone;
    }

    /**
     * Returns the request payload for POST /api/integrator/order/refund/v2 (without "integratorId").
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [
            'integratorOrderId' => $this->orderId,
            'amount' => $this->amount->toNumber(),
        ];

        if ($this->initiator !== null) {
            $payload['refundInitiator'] = $this->initiator;
        }

        if ($this->recipients !== []) {
            $payload['refundDetails'] = Recipient::listToArray($this->recipients);
        }

        return $payload;
    }
}
