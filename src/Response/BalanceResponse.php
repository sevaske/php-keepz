<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Response;

use Sevaske\Keepz\Exception\UnexpectedResponseException;
use Sevaske\Keepz\Response\Concerns\ReadsData;

/**
 * Direct Settlements balance.
 */
final class BalanceResponse
{
    use ReadsData;

    private string $amount;

    /**
     * @param array<array-key, mixed> $data
     *
     * @throws UnexpectedResponseException
     */
    public function __construct(array $data)
    {
        $this->amount = self::requireString($data, 'amount');
        $this->data = $data;
    }

    /**
     * Available amount as a decimal string, e.g. "2500.2".
     */
    public function getAmount(): string
    {
        return $this->amount;
    }
}
