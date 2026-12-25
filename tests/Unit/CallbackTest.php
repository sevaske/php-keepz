<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Sevaske\Keepz\Callback\PaymentCallback;
use Sevaske\Keepz\Callback\SubscriptionCallback;
use Sevaske\Keepz\Exception\UnexpectedResponseException;

final class CallbackTest extends TestCase
{
    private const PAYMENT = [
        'amount' => 140.50,
        'receiverId' => '90434fa9-46df-4c44-a4d1-da742ac815da',
        'receiverType' => 'BRANCH',
        'integratorId' => 'ce3a3476-a542-4e5d-a957-72fcd0e35d2c',
        'integratorOrderId' => '3fa85f64-5717-4562-b3fc-2c963f66afa6',
        'status' => 'SUCCESS',
        'initialCurrency' => 'GEL',
        'transactionId' => 245119,
    ];

    public function testPayment(): void
    {
        $callback = new PaymentCallback(self::PAYMENT);

        self::assertSame('3fa85f64-5717-4562-b3fc-2c963f66afa6', $callback->getOrderId());
        self::assertSame('SUCCESS', $callback->getStatus());
        self::assertTrue($callback->isSuccessful());
        self::assertSame('140.5', $callback->getAmount());
        self::assertSame('GEL', $callback->getCurrency());
        self::assertSame('90434fa9-46df-4c44-a4d1-da742ac815da', $callback->getReceiverId());
        self::assertSame(245119, $callback->getTransactionId());
        self::assertNull($callback->getAcquiringAmount());
        self::assertNull($callback->getAcquiringCurrency());
        self::assertNull($callback->getCard());
        self::assertSame(self::PAYMENT, $callback->toArray());
    }

    public function testPaymentWithSavedCard(): void
    {
        $callback = new PaymentCallback(self::PAYMENT + ['cardInfo' => ['token' => 'card-token', 'cardBrand' => 'VISA']]);

        $card = $callback->getCard();
        self::assertNotNull($card);
        self::assertSame('card-token', $card->getToken());
        self::assertSame('VISA', $card->getBrand());
        self::assertNull($card->getMask());
    }

    public function testFailedPayment(): void
    {
        self::assertFalse((new PaymentCallback(['status' => 'FAILED'] + self::PAYMENT))->isSuccessful());
    }

    public function testPaymentWithoutStatus(): void
    {
        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessage('status');

        new PaymentCallback(['integratorOrderId' => '3fa85f64-5717-4562-b3fc-2c963f66afa6']);
    }

    public function testSubscription(): void
    {
        $callback = new SubscriptionCallback([
            'subscriptionId' => '3fa85f64-5717-4562-b3fc-2c963f66afa6',
            'historyId' => 8412,
            'status' => 'COMPLETED',
            'amount' => 10,
        ]);

        self::assertSame('3fa85f64-5717-4562-b3fc-2c963f66afa6', $callback->getSubscriptionId());
        self::assertSame(8412, $callback->getHistoryId());
        self::assertSame('COMPLETED', $callback->getStatus());
        self::assertTrue($callback->isCompleted());
        self::assertSame('10', $callback->getAmount());
    }
}
