<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Tests\Api;

use Nyholm\Psr7\Response;
use Psr\Http\Client\ClientExceptionInterface;
use Sevaske\Keepz\Client;
use Sevaske\Keepz\Crypto\EnvelopeEncrypter;
use Sevaske\Keepz\Enum\Currency;
use Sevaske\Keepz\Enum\ErrorCode;
use Sevaske\Keepz\Enum\ExceptionGroup;
use Sevaske\Keepz\Enum\RefundInitiator;
use Sevaske\Keepz\Exception\ApiException;
use Sevaske\Keepz\Exception\BusinessLogicException;
use Sevaske\Keepz\Exception\EncryptionException;
use Sevaske\Keepz\Exception\ForbiddenException;
use Sevaske\Keepz\Exception\InvalidArgumentException;
use Sevaske\Keepz\Exception\NotFoundException;
use Sevaske\Keepz\Exception\RateLimitException;
use Sevaske\Keepz\Exception\ServerException;
use Sevaske\Keepz\Exception\TransportException;
use Sevaske\Keepz\Exception\UnexpectedResponseException;
use Sevaske\Keepz\Exception\ValidationException;
use Sevaske\Keepz\Order\Order;
use Sevaske\Keepz\Order\Recipient;
use Sevaske\Keepz\Order\Refund;
use Sevaske\Keepz\Tests\Keys;

final class OrdersTest extends ApiTestCase
{
    public function testCreate(): void
    {
        $this->http->addResponse(self::encrypted([
            'integratorOrderId' => self::ORDER_ID,
            'urlForQR' => 'https://pay.example/checkout',
        ]));

        $response = $this->client->orders()->create(
            Order::create(self::ORDER_ID, self::RECEIVER_ID, '140.50')->withCurrency(Currency::GEL),
        );

        $request = $this->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://gateway.keepz.me/ecommerce-service/api/integrator/order', (string) $request->getUri());
        self::assertStringStartsWith('sevaske-php-keepz/', $request->getHeaderLine('User-Agent'));
        self::assertSame([
            'integratorId' => self::INTEGRATOR_ID,
            'amount' => 140.5,
            'receiverId' => self::RECEIVER_ID,
            'receiverType' => 'BRANCH',
            'integratorOrderId' => self::ORDER_ID,
            'currency' => 'GEL',
        ], self::payloadFromBody($request));

        self::assertSame(self::ORDER_ID, $response->getOrderId());
        self::assertSame('https://pay.example/checkout', $response->getCheckoutUrl());
    }

    public function testDatesAreSentInTheConfiguredTimezone(): void
    {
        $order = Order::create(self::ORDER_ID, self::RECEIVER_ID, 1)
            ->withValidUntil(new \DateTimeImmutable('2030-10-18 09:51:14', new \DateTimeZone('UTC')));
        $response = ['integratorOrderId' => self::ORDER_ID, 'urlForQR' => 'https://pay.example'];

        $this->http->addResponse(self::encrypted($response));
        $this->client->orders()->create($order);
        self::assertSame('2030-10-18 13:51:14', self::payloadFromBody($this->lastRequest())['validUntil']);

        $client = new Client(
            self::INTEGRATOR_ID,
            Keys::public('keepz'),
            Keys::private('integrator'),
            $this->options->withTimezone('UTC'),
        );
        $this->http->addResponse(self::encrypted($response));
        $client->orders()->create($order);
        self::assertSame('2030-10-18 09:51:14', self::payloadFromBody($this->lastRequest())['validUntil']);
    }

    public function testSandbox(): void
    {
        $client = new Client(
            self::INTEGRATOR_ID,
            Keys::public('keepz'),
            Keys::private('integrator'),
            $this->options->withSandbox(),
        );
        $this->http->addResponse(self::encrypted(['integratorOrderId' => self::ORDER_ID, 'status' => 'INITIAL']));

        $client->orders()->status(self::ORDER_ID);

        self::assertStringStartsWith(
            'https://gateway.dev.keepz.me/ecommerce-service/api/integrator/order/status?identifier=',
            (string) $this->lastRequest()->getUri(),
        );
    }

    public function testStatus(): void
    {
        $this->http->addResponse(self::encrypted([
            'integratorOrderId' => self::ORDER_ID,
            'status' => 'SUCCESS',
            'transactionId' => 245119,
        ]));

        $status = $this->client->orders()->status(self::ORDER_ID);

        $request = $this->lastRequest();
        self::assertSame('GET', $request->getMethod());
        self::assertSame('/ecommerce-service/api/integrator/order/status', $request->getUri()->getPath());
        self::assertSame(
            ['integratorId' => self::INTEGRATOR_ID, 'integratorOrderId' => self::ORDER_ID],
            self::payloadFromQuery($request),
        );

        self::assertSame('SUCCESS', $status->getStatus());
        self::assertSame(245119, $status->getTransactionId());
        self::assertTrue($status->isPaid());
    }

    public function testCancel(): void
    {
        $this->http->addResponse(self::encrypted(['integratorOrderId' => self::ORDER_ID, 'status' => 'CANCELED']));

        $status = $this->client->orders()->cancel(self::ORDER_ID);

        $request = $this->lastRequest();
        self::assertSame('DELETE', $request->getMethod());
        self::assertSame('/ecommerce-service/api/integrator/order/cancel', $request->getUri()->getPath());
        self::assertSame(
            ['integratorId' => self::INTEGRATOR_ID, 'integratorOrderId' => self::ORDER_ID],
            self::payloadFromQuery($request),
        );
        self::assertSame('CANCELED', $status->getStatus());
        self::assertNull($status->getTransactionId());
    }

    public function testRefund(): void
    {
        $this->http->addResponse(self::encrypted(['integratorOrderId' => self::ORDER_ID, 'status' => 'REFUND_REQUESTED']));

        $status = $this->client->orders()->refund(
            Refund::create(self::ORDER_ID, 100)
                ->withInitiator(RefundInitiator::OPERATOR)
                ->withRecipients(
                    Recipient::branch(self::RECEIVER_ID, 75),
                    Recipient::iban('GE34 BG00 0000 1234 5678 90', 25),
                ),
        );

        $request = $this->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/ecommerce-service/api/integrator/order/refund/v2', $request->getUri()->getPath());
        self::assertSame([
            'integratorId' => self::INTEGRATOR_ID,
            'integratorOrderId' => self::ORDER_ID,
            'amount' => 100,
            'refundInitiator' => 'OPERATOR',
            'refundDetails' => [
                ['receiverType' => 'BRANCH', 'receiverIdentifier' => self::RECEIVER_ID, 'amount' => 75],
                ['receiverType' => 'IBAN', 'receiverIdentifier' => 'GE34BG0000001234567890', 'amount' => 25],
            ],
        ], self::payloadFromBody($request));
        self::assertSame('REFUND_REQUESTED', $status->getStatus());
        self::assertFalse($status->isRefunded());
    }

    public function testInvalidOrderIdIsRejectedBeforeTheRequest(): void
    {
        try {
            $this->client->orders()->status('42');
            self::fail('An exception was expected.');
        } catch (InvalidArgumentException $e) {
            self::assertSame([], $this->http->getRequests());
        }
    }

    public function testErrorDetails(): void
    {
        $this->http->addResponse(self::json(403, [
            'message' => 'You do not have permission to save card!',
            'statusCode' => 6031,
            'exceptionGroup' => 3,
        ]));

        try {
            $this->client->orders()->status(self::ORDER_ID);
            self::fail('An exception was expected.');
        } catch (ForbiddenException $e) {
            self::assertSame('You do not have permission to save card!', $e->getMessage());
            self::assertSame(403, $e->getStatusCode());
            self::assertSame(ErrorCode::NO_PERMISSION_TO_SAVE_CARD, $e->getErrorCode());
            self::assertSame(ErrorCode::NO_PERMISSION_TO_SAVE_CARD, $e->getCode());
            self::assertSame(ExceptionGroup::AUTH, $e->getExceptionGroup());
            self::assertNotNull($e->getResponse());
            self::assertNotNull($e->getRequest());
        }
    }

    /**
     * @dataProvider errorProvider
     *
     * @param class-string<ApiException> $expected
     */
    public function testErrorIsMappedToException(int $httpStatus, ?int $group, string $expected): void
    {
        $body = ['message' => 'Oops', 'statusCode' => 6000];
        $this->http->addResponse(self::json($httpStatus, $group === null ? $body : $body + ['exceptionGroup' => $group]));

        $this->expectException($expected);
        $this->expectExceptionMessage('Oops');

        $this->client->orders()->status(self::ORDER_ID);
    }

    /**
     * @return iterable<string, array{int, int|null, class-string<ApiException>}>
     */
    public static function errorProvider(): iterable
    {
        yield 'validation' => [400, 1, ValidationException::class];
        yield 'business logic' => [409, 2, BusinessLogicException::class];
        yield 'business logic with HTTP 429' => [429, 2, BusinessLogicException::class];
        yield 'external' => [502, 4, ServerException::class];
        yield 'not found' => [404, 5, NotFoundException::class];
        yield 'general' => [500, 6, ServerException::class];
        yield 'internal' => [500, 7, ServerException::class];
        yield 'no group' => [404, null, NotFoundException::class];
        yield 'no group, HTTP 429' => [429, null, RateLimitException::class];
        yield 'unknown group' => [503, 99, ServerException::class];
        yield 'error with HTTP 200' => [200, 5, NotFoundException::class];
    }

    public function testNonJsonError(): void
    {
        $this->http->addResponse(new Response(502, [], '<html>Bad Gateway</html>'));

        $this->expectException(ServerException::class);
        $this->expectExceptionMessage('Keepz API error (HTTP 502): Bad Gateway');

        $this->client->orders()->status(self::ORDER_ID);
    }

    public function testNonJsonSuccess(): void
    {
        $this->http->addResponse(new Response(200, [], '<html></html>'));

        $this->expectException(UnexpectedResponseException::class);

        $this->client->orders()->status(self::ORDER_ID);
    }

    public function testNotEncryptedSuccess(): void
    {
        $this->http->addResponse(self::json(200, ['integratorOrderId' => self::ORDER_ID, 'status' => 'SUCCESS']));

        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessage('encryptedData');

        $this->client->orders()->status(self::ORDER_ID);
    }

    public function testMissingCheckoutUrl(): void
    {
        $this->http->addResponse(self::encrypted(['integratorOrderId' => self::ORDER_ID]));

        $this->expectException(UnexpectedResponseException::class);
        $this->expectExceptionMessage('urlForQR');

        $this->client->orders()->create(Order::create(self::ORDER_ID, self::RECEIVER_ID, 1));
    }

    public function testResponseEncryptedForAnotherKey(): void
    {
        $envelope = (new EnvelopeEncrypter(Keys::public('keepz'), Keys::private('keepz')))
            ->encrypt(['status' => 'SUCCESS']);
        $this->http->addResponse(self::json(200, $envelope));

        $this->expectException(EncryptionException::class);

        $this->client->orders()->status(self::ORDER_ID);
    }

    public function testNetworkFailure(): void
    {
        $exception = new class ('Connection refused') extends \RuntimeException implements ClientExceptionInterface {};
        $this->http->addException($exception);

        try {
            $this->client->orders()->status(self::ORDER_ID);
            self::fail('An exception was expected.');
        } catch (TransportException $e) {
            self::assertSame('Failed to send request to Keepz API: Connection refused', $e->getMessage());
            self::assertSame($exception, $e->getPrevious());
        }
    }
}
