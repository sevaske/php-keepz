<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Sevaske\Keepz\Enum\CardProvider;
use Sevaske\Keepz\Enum\CommissionType;
use Sevaske\Keepz\Enum\Currency;
use Sevaske\Keepz\Enum\Language;
use Sevaske\Keepz\Enum\OpenBankingProvider;
use Sevaske\Keepz\Enum\OrderProperty;
use Sevaske\Keepz\Enum\ReceiverType;
use Sevaske\Keepz\Exception\InvalidArgumentException;
use Sevaske\Keepz\Order\Order;
use Sevaske\Keepz\Order\Recipient;
use Sevaske\Keepz\Order\Refund;
use Sevaske\Keepz\Order\SubscriptionPlan;

final class OrderTest extends TestCase
{
    private const ORDER_ID = '3fa85f64-5717-4562-b3fc-2c963f66afa6';
    private const RECEIVER_ID = '90434fa9-46df-4c44-a4d1-da742ac815da';
    private const OTHER_ID = 'b5f0a1d2-93c4-4e0f-8a76-2c963f66afa6';

    private const REQUIRED = [
        'amount' => 100,
        'receiverId' => self::RECEIVER_ID,
        'receiverType' => 'BRANCH',
        'integratorOrderId' => self::ORDER_ID,
    ];

    public function testMinimalOrder(): void
    {
        $order = self::order();

        self::assertSame(self::REQUIRED, $order->toArray());
        self::assertSame(self::ORDER_ID, $order->getOrderId());
        self::assertSame(self::RECEIVER_ID, $order->getReceiverId());
        self::assertSame('100.00', $order->getAmount());
    }

    public function testOptionalFields(): void
    {
        $order = self::order()
            ->withCurrency(Currency::USD)
            ->withAcquiringCurrency(Currency::EUR)
            ->withDistributionCurrency(Currency::GEL)
            ->withTipReceiver(self::OTHER_ID, ReceiverType::USER)
            ->withRedirectUrls('https://shop.example/ok', 'https://shop.example/fail')
            ->withCallbackUrl('https://shop.example/callback')
            ->withLanguage(Language::GEORGIAN)
            ->withCommissionType(CommissionType::BOTH)
            ->withSavedCard(self::OTHER_ID)
            ->withValidUntil(new \DateTimeImmutable('2030-10-18 09:51:14'));

        self::assertSame(self::REQUIRED + [
            'currency' => 'USD',
            'acquiringCurrency' => 'EUR',
            'distributionCurrency' => 'GEL',
            'tipReceiverId' => self::OTHER_ID,
            'tipReceiverType' => 'USER',
            'successRedirectUri' => 'https://shop.example/ok',
            'failRedirectUri' => 'https://shop.example/fail',
            'callbackUri' => 'https://shop.example/callback',
            'language' => 'KA',
            'commissionType' => 'BOTH',
            'cardToken' => self::OTHER_ID,
            'validUntil' => '2030-10-18 09:51:14',
        ], $order->toArray());
    }

    public function testOrderIsImmutable(): void
    {
        $order = self::order();
        $order->withCurrency(Currency::USD)->withCardSaving()->withProperty('PURPOSE', 'x');

        self::assertSame(self::REQUIRED, $order->toArray());
    }

    public function testPaymentMethodsReplaceEachOther(): void
    {
        $order = self::order()->withInstallmentPayment('61000000000');
        self::assertSame(self::REQUIRED + [
            'installmentPaymentProvider' => 'CREDO',
            'personalNumber' => '61000000000',
            'isForeign' => false,
        ], $order->toArray());

        $order = $order->withOpenBankingPayment(OpenBankingProvider::LB);
        self::assertSame(self::REQUIRED + ['openBankingLinkProvider' => 'LB'], $order->toArray());

        $order = $order->withCryptoPayment();
        self::assertSame(self::REQUIRED + ['cryptoPaymentProvider' => 'CITYPAY'], $order->toArray());

        $order = $order->withCardPayment();
        self::assertSame(self::REQUIRED + ['directLinkProvider' => 'DEFAULT'], $order->toArray());
    }

    public function testInstallmentPersonalNumberIsValidated(): void
    {
        self::assertSame('AB123', self::order()->withInstallmentPayment('AB123', true)->toArray()['personalNumber']);

        $this->expectException(InvalidArgumentException::class);
        self::order()->withInstallmentPayment('6100000000');
    }

    public function testCardSaving(): void
    {
        self::assertSame(
            self::REQUIRED + ['directLinkProvider' => 'CREDO', 'saveCard' => true],
            self::order()->withCardSaving(CardProvider::CREDO)->toArray(),
        );

        $this->expectException(InvalidArgumentException::class);
        self::order()->withCardSaving()->withCryptoPayment();
    }

    public function testSubscription(): void
    {
        $plan = SubscriptionPlan::monthly(10, 2)
            ->startingAt(new \DateTimeImmutable('2030-09-01 00:00:00', new \DateTimeZone('Asia/Tbilisi')))
            ->withCallbackUrl('https://shop.example/subscription');

        self::assertSame(['amount' => 0] + self::REQUIRED + [
            'directLinkProvider' => 'CREDO',
            'saveCard' => true,
            'subscriptionPlan' => [
                'interval' => 'MONTHLY',
                'intervalCount' => 2,
                'amount' => 10,
                'startDate' => '2030-09-01T00:00:00',
                'callbackUrl' => 'https://shop.example/subscription',
            ],
        ], Order::subscription(self::ORDER_ID, self::RECEIVER_ID, $plan, CardProvider::CREDO)->toArray());

        self::assertSame(
            ['interval' => 'WEEKLY', 'intervalCount' => 1, 'amount' => 9.99],
            SubscriptionPlan::weekly('9.99')->toArray(),
        );

        $this->expectException(InvalidArgumentException::class);
        SubscriptionPlan::weekly(1, 0);
    }

    public function testSplit(): void
    {
        $order = Order::create(self::ORDER_ID, self::RECEIVER_ID, '0.30')
            ->withSplit(Recipient::branch(self::RECEIVER_ID, 0.1), Recipient::user(self::OTHER_ID, 0.2));

        self::assertSame([
            ['receiverType' => 'BRANCH', 'receiverIdentifier' => self::RECEIVER_ID, 'amount' => 0.1],
            ['receiverType' => 'USER', 'receiverIdentifier' => self::OTHER_ID, 'amount' => 0.2],
        ], $order->toArray()['splitDetails']);
    }

    /**
     * @dataProvider invalidSplitProvider
     */
    public function testInvalidSplit(string $message, Recipient ...$recipients): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        self::order()->withSplit(...$recipients);
    }

    /**
     * @return iterable<string, array<int, string|Recipient>>
     */
    public static function invalidSplitProvider(): iterable
    {
        $iban = 'GE34BG0000001234567890';

        yield 'one recipient' => ['at least 2', Recipient::branch(self::RECEIVER_ID, 100)];
        yield 'wrong sum' => ['add up', Recipient::branch(self::RECEIVER_ID, 75), Recipient::iban($iban, 24)];
        yield 'duplicate' => ['more than once', Recipient::branch(self::RECEIVER_ID, 50), Recipient::branch(self::RECEIVER_ID, 50)];
        yield 'no order receiver' => ['order receiver', Recipient::branch(self::OTHER_ID, 50), Recipient::iban($iban, 50)];
    }

    public function testProperties(): void
    {
        $order = self::order()
            ->withProperty(OrderProperty::PURPOSE, 'Service fee', true)
            ->withProperty(OrderProperty::IS_FOREIGN, 'false');

        self::assertSame([
            'PURPOSE' => ['value' => 'Service fee', 'isEditable' => true],
            'IS_FOREIGN' => ['value' => 'false', 'isEditable' => false],
        ], $order->toArray()['orderProperties']);
    }

    public function testRefundRecipientsMustNotExceedTheAmount(): void
    {
        $refund = Refund::create(self::ORDER_ID, '10.00');
        self::assertSame(['integratorOrderId' => self::ORDER_ID, 'amount' => 10], $refund->toArray());
        self::assertSame('10.00', $refund->getAmount());

        $this->expectException(InvalidArgumentException::class);
        $refund->withRecipients(Recipient::branch(self::RECEIVER_ID, '10.01'));
    }

    /**
     * @dataProvider invalidOrderProvider
     */
    public function testInvalidInput(callable $create): void
    {
        $this->expectException(InvalidArgumentException::class);

        $create();
    }

    /**
     * @return iterable<string, array{callable}>
     */
    public static function invalidOrderProvider(): iterable
    {
        yield 'order ID' => [fn() => Order::create('42', self::RECEIVER_ID, 1)];
        yield 'receiver ID' => [fn() => Order::create(self::ORDER_ID, '', 1)];
        yield 'zero amount' => [fn() => Order::create(self::ORDER_ID, self::RECEIVER_ID, 0)];
        yield 'callback URL' => [fn() => self::order()->withCallbackUrl('/callback')];
        yield 'callback scheme' => [fn() => self::order()->withCallbackUrl('ftp://shop.example')];
        yield 'currency' => [fn() => self::order()->withCurrency(' ')];
        yield 'provider' => [fn() => self::order()->withCardPayment('')];
    }

    private static function order(): Order
    {
        return Order::create(self::ORDER_ID, self::RECEIVER_ID, 100);
    }
}
