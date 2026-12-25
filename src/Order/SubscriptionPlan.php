<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Order;

use Sevaske\Keepz\Exception\InvalidArgumentException;
use Sevaske\Keepz\Support\Amount;
use Sevaske\Keepz\Support\Text;

/**
 * Immutable schedule of recurring payments.
 *
 *     $plan = SubscriptionPlan::monthly('9.99');       // every month
 *     $plan = SubscriptionPlan::weekly('9.99', 2);     // every 2 weeks
 */
final class SubscriptionPlan
{
    public const INTERVAL_MONTHLY = 'MONTHLY';
    public const INTERVAL_WEEKLY = 'WEEKLY';

    /**
     * Date format of the "startDate" field, e.g. 2026-09-01T00:00:00.
     */
    public const START_DATE_FORMAT = 'Y-m-d\TH:i:s';

    private string $interval;

    private int $intervalCount;

    private Amount $amount;

    private ?\DateTimeImmutable $startDate = null;

    private ?string $callbackUrl = null;

    private function __construct(string $interval, int $intervalCount, Amount $amount)
    {
        if ($intervalCount <= 0) {
            throw new InvalidArgumentException('Interval count must be a positive integer.');
        }

        $this->interval = $interval;
        $this->intervalCount = $intervalCount;
        $this->amount = $amount;
    }

    /**
     * @param int|float|string $amount        price per interval
     * @param int              $intervalCount 1: every month, 2: every 2 months, ...
     *
     * @throws InvalidArgumentException
     */
    public static function monthly($amount, int $intervalCount = 1): self
    {
        return new self(self::INTERVAL_MONTHLY, $intervalCount, Amount::positive($amount));
    }

    /**
     * @param int|float|string $amount        price per interval
     * @param int              $intervalCount 1: every week, 2: every 2 weeks, ...
     *
     * @throws InvalidArgumentException
     */
    public static function weekly($amount, int $intervalCount = 1): self
    {
        return new self(self::INTERVAL_WEEKLY, $intervalCount, Amount::positive($amount));
    }

    /**
     * Date of the first payment, today or later. Without it the first payment is made immediately.
     */
    public function startingAt(\DateTimeInterface $startDate): self
    {
        $clone = clone $this;
        $clone->startDate = new \DateTimeImmutable($startDate->format(\DateTimeInterface::ATOM));

        return $clone;
    }

    /**
     * URL Keepz calls after every subscription payment, see {@see \Sevaske\Keepz\Callback\SubscriptionCallback}.
     */
    public function withCallbackUrl(string $callbackUrl): self
    {
        $clone = clone $this;
        $clone->callbackUrl = Text::requireUrl($callbackUrl, 'Subscription callback URL');

        return $clone;
    }

    /**
     * @param \DateTimeZone|null $timezone timezone the start date is expressed in (its own timezone by default)
     *
     * @return array<string, mixed>
     */
    public function toArray(?\DateTimeZone $timezone = null): array
    {
        $payload = [
            'interval' => $this->interval,
            'intervalCount' => $this->intervalCount,
            'amount' => $this->amount->toNumber(),
        ];

        if ($this->startDate !== null) {
            $startDate = $timezone === null ? $this->startDate : $this->startDate->setTimezone($timezone);
            $payload['startDate'] = $startDate->format(self::START_DATE_FORMAT);
        }

        if ($this->callbackUrl !== null) {
            $payload['callbackUrl'] = $this->callbackUrl;
        }

        return $payload;
    }
}
