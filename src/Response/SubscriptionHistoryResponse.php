<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Response;

use Sevaske\Keepz\Exception\UnexpectedResponseException;
use Sevaske\Keepz\Response\Concerns\ReadsData;

/**
 * Successful result of POST /api/v1/integrator/subscription/history.
 *
 * @implements \IteratorAggregate<int, SubscriptionPayment>
 */
final class SubscriptionHistoryResponse implements \IteratorAggregate, \Countable
{
    use ReadsData;

    /**
     * @var list<SubscriptionPayment>
     */
    private array $payments = [];

    /**
     * @param array<array-key, mixed> $data decrypted response
     *
     * @throws UnexpectedResponseException
     */
    public function __construct(array $data)
    {
        $this->data = $data;

        // A list is documented, but tolerate a single payment as well.
        $payments = isset($data['status']) ? [$data] : $data;

        foreach ($payments as $payment) {
            if (!is_array($payment)) {
                throw UnexpectedResponseException::missingField('status', $data);
            }

            $this->payments[] = new SubscriptionPayment($payment);
        }
    }

    /**
     * @return list<SubscriptionPayment>
     */
    public function getPayments(): array
    {
        return $this->payments;
    }

    /**
     * @return \ArrayIterator<int, SubscriptionPayment>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->payments);
    }

    public function count(): int
    {
        return count($this->payments);
    }
}
