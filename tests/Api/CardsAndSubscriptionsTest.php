<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Tests\Api;

use Nyholm\Psr7\Response;
use Sevaske\Keepz\Exception\ApiException;
use Sevaske\Keepz\Exception\NotFoundException;

final class CardsAndSubscriptionsTest extends ApiTestCase
{
    private const SUBSCRIPTION_ID = 'b5f0a1d2-93c4-4e0f-8a76-2c963f66afa6';

    public function testGetSavedCard(): void
    {
        $this->http->addResponse(self::encrypted([
            'token' => 'b5f0a1d2-93c4-4e0f-8a76-2c963f66afa6',
            'provider' => 'CREDO',
            'cardMask' => '411111******1111',
            'expirationDate' => '12/27',
            'cardBrand' => 'VISA',
        ]));

        $card = $this->client->cards()->get(self::ORDER_ID);

        $request = $this->lastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame('/ecommerce-service/api/v1/integrator/card/order-id', $request->getUri()->getPath());
        self::assertSame(['integratorOrderId' => self::ORDER_ID], self::payloadFromQuery($request));

        self::assertSame('b5f0a1d2-93c4-4e0f-8a76-2c963f66afa6', $card->getToken());
        self::assertSame('CREDO', $card->getProvider());
        self::assertSame('411111******1111', $card->getMask());
        self::assertSame('12/27', $card->getExpirationDate());
        self::assertSame('VISA', $card->getBrand());
    }

    public function testSubscriptionHistory(): void
    {
        $this->http->addResponse(self::encrypted([
            ['time' => '2026-07-08T10:21:33Z', 'status' => 'COMPLETED', 'refundTime' => null, 'refundedAmount' => null, 'failReason' => null],
            ['time' => '2026-08-08T10:21:41Z', 'status' => 'FAILED', 'failReason' => 'Insufficient funds'],
            ['time' => '2026-09-08T10:21:41Z', 'status' => 'PARTIALLY_REFUNDED', 'refundTime' => '2026-09-09T10:00:00Z', 'refundedAmount' => 5.25],
        ]));

        $history = $this->client->subscriptions()->history(self::SUBSCRIPTION_ID);

        $request = $this->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/ecommerce-service/api/v1/integrator/subscription/history', $request->getUri()->getPath());
        self::assertSame(['subscriptionId' => self::SUBSCRIPTION_ID], self::payloadFromQuery($request));

        self::assertCount(3, $history);
        [$completed, $failed, $refunded] = $history->getPayments();
        self::assertTrue($completed->isCompleted());
        self::assertSame('2026-07-08T10:21:33Z', $completed->getTime());
        self::assertNull($completed->getRefundedAmount());
        self::assertFalse($failed->isCompleted());
        self::assertSame('Insufficient funds', $failed->getFailReason());
        self::assertSame('5.25', $refunded->getRefundedAmount());
        self::assertSame('2026-09-09T10:00:00Z', $refunded->getRefundTime());
        self::assertSame($history->getPayments(), iterator_to_array($history));
    }

    public function testEmptySubscriptionHistory(): void
    {
        $this->http->addResponse(self::encrypted([]));

        self::assertCount(0, $this->client->subscriptions()->history(self::SUBSCRIPTION_ID));
    }

    public function testRevokeAcceptsEmptyBody(): void
    {
        $this->http->addResponse(new Response(200));

        $this->client->subscriptions()->revoke(self::SUBSCRIPTION_ID);

        $request = $this->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/ecommerce-service/api/v1/integrator/subscription/revoke', $request->getUri()->getPath());
        self::assertSame(['subscriptionId' => self::SUBSCRIPTION_ID], self::payloadFromQuery($request));
    }

    public function testRevokeUnknownSubscription(): void
    {
        $this->http->addResponse(self::json(404, ['message' => 'Not found', 'statusCode' => 6005, 'exceptionGroup' => 5]));

        $this->expectException(NotFoundException::class);

        $this->client->subscriptions()->revoke(self::SUBSCRIPTION_ID);
    }

    public function testRedirectIsNotSuccess(): void
    {
        $this->http->addResponse(new Response(302, ['Location' => 'https://keepz.me']));

        $this->expectException(ApiException::class);

        $this->client->subscriptions()->revoke(self::SUBSCRIPTION_ID);
    }
}
