<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Sevaske\Keepz\Response\OrderStatusResponse;

final class OrderStatusResponseTest extends TestCase
{
    /**
     * @dataProvider statusProvider
     */
    public function testStatusHelpers(string $status, string $expected): void
    {
        $response = new OrderStatusResponse(['integratorOrderId' => 'id', 'status' => $status]);

        $flags = array_keys(array_filter([
            'paid' => $response->isPaid(),
            'pending' => $response->isPending(),
            'refunded' => $response->isRefunded(),
            'cancelable' => $response->canBeCanceled(),
            'refundable' => $response->canBeRefunded(),
        ]));

        self::assertSame($expected, implode(' ', $flags));
    }

    /**
     * @return iterable<array{string, string}>
     */
    public static function statusProvider(): iterable
    {
        yield ['INITIAL', 'pending cancelable'];
        yield ['PROCESSING', 'pending cancelable'];
        yield ['SUCCESS', 'paid refundable'];
        yield ['FAILED', ''];
        yield ['CANCELED', ''];
        yield ['EXPIRED', ''];
        yield ['REFUND_REQUESTED', ''];
        yield ['PARTIALLY_REFUNDED', 'refundable'];
        yield ['REFUNDED_BY_OPERATOR', 'refunded'];
        yield ['REFUNDED_BY_INTEGRATOR', 'refunded'];
        yield ['REFUNDED_BY_KEEPZ', 'refunded'];
        yield ['REFUNDED_FAILED', 'refundable'];
        yield ['SOMETHING_NEW', ''];
    }
}
