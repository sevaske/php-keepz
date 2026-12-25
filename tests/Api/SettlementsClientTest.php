<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Tests\Api;

use Nyholm\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Sevaske\Keepz\Enum\Currency;
use Sevaske\Keepz\Enum\ErrorCode;
use Sevaske\Keepz\Exception\AuthenticationException;
use Sevaske\Keepz\Exception\BusinessLogicException;
use Sevaske\Keepz\Settlement\AccessToken;
use Sevaske\Keepz\Settlement\InMemoryTokenStore;
use Sevaske\Keepz\Settlement\Transfer;
use Sevaske\Keepz\SettlementsClient;

final class SettlementsClientTest extends ApiTestCase
{
    private const UNIQUE_ID = '123e4567-e89b-42d3-a456-426614174000';

    private SettlementsClient $settlements;

    protected function setUp(): void
    {
        parent::setUp();

        $this->settlements = new SettlementsClient('client-id', 'client-secret', $this->options->withSandbox());
    }

    public function testTransfer(): void
    {
        $this->http->addResponse(self::token('token-1'));
        $this->http->addResponse(self::json(200, ['value' => [
            'transactionId' => 118,
            'status' => 'PENDING',
            'statusDescription' => 'pending',
            'uniqueId' => self::UNIQUE_ID,
            'createdAt' => '2026-08-17T12:34:56.789Z',
        ]]));

        $transaction = $this->settlements->transfer(
            Transfer::toIban(self::UNIQUE_ID, 'GE34TB0000000000000000', '1000.50', Currency::GEL, 'Test payment')
                ->withBeneficiaryName('Giorgi Giorgadze'),
        );

        [$tokenRequest, $request] = $this->requests(2);

        self::assertSame('https://distributor.dev.keepz.me/api/auth', (string) $tokenRequest->getUri());
        self::assertFalse($tokenRequest->hasHeader('Authorization'));
        self::assertSame([
            'client_id' => 'client-id',
            'client_secret' => 'client-secret',
            'grant_type' => 'client_credentials',
        ], json_decode((string) $tokenRequest->getBody(), true));

        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://distributor.dev.keepz.me/api/distributor', (string) $request->getUri());
        self::assertSame('Bearer token-1', $request->getHeaderLine('Authorization'));
        self::assertSame([
            'uniqueId' => self::UNIQUE_ID,
            'amount' => 1000.5,
            'currency' => 'GEL',
            'description' => 'Test payment',
            'toIban' => 'GE34TB0000000000000000',
            'beneficiaryName' => 'Giorgi Giorgadze',
        ], json_decode((string) $request->getBody(), true));

        self::assertSame(118, $transaction->getTransactionId());
        self::assertTrue($transaction->isPending());
        self::assertFalse($transaction->isSuccessful());
        self::assertSame(self::UNIQUE_ID, $transaction->getUniqueId());
        self::assertNull($transaction->getAmount());
    }

    public function testTransactionDetails(): void
    {
        $this->http->addResponse(self::token('token-1'));
        $this->http->addResponse(self::json(200, ['value' => [
            'transactionId' => 26,
            'status' => 'SUCCESS',
            'statusDescription' => 'success',
            'amount' => 1,
            'toIban' => 'GE34TB0000000000000000',
            'currency' => 'GEL',
            'paymentDescription' => 'string',
            'uniqueId' => self::UNIQUE_ID,
            'createdAt' => '2024-07-29T17:54:12.853213',
            'commissionAmount' => 0.01,
        ]]));

        $transaction = $this->settlements->transaction(26);

        self::assertSame(
            'https://distributor.dev.keepz.me/api/distributor/details?transaction_id=26',
            (string) $this->lastRequest()->getUri(),
        );
        self::assertTrue($transaction->isSuccessful());
        self::assertSame('success', $transaction->getStatusDescription());
        self::assertSame('1', $transaction->getAmount());
        self::assertSame('GEL', $transaction->getCurrency());
        self::assertSame('GE34TB0000000000000000', $transaction->getIban());
        self::assertSame('string', $transaction->getDescription());
        self::assertSame('0.01', $transaction->getCommissionAmount());
        self::assertSame('2024-07-29T17:54:12.853213', $transaction->getCreatedAt());
    }

    public function testBalanceReusesTheToken(): void
    {
        $this->http->addResponse(self::token('token-1'));
        $this->http->addResponse(self::json(200, ['value' => ['amount' => 2500.2]]));
        $this->http->addResponse(self::json(200, ['value' => ['amount' => 0]]));

        self::assertSame('2500.2', $this->settlements->balance(Currency::GEL)->getAmount());
        self::assertSame('currency=GEL', $this->lastRequest()->getUri()->getQuery());

        self::assertSame('0', $this->settlements->balance()->getAmount());
        self::assertSame('', $this->lastRequest()->getUri()->getQuery());

        $this->requests(3);
    }

    public function testExpiringTokenIsRefreshed(): void
    {
        $this->http->addResponse(self::token('token-1', 30));
        $this->http->addResponse(self::json(200, ['value' => ['amount' => 1]]));
        $this->http->addResponse(self::token('token-2'));
        $this->http->addResponse(self::json(200, ['value' => ['amount' => 1]]));

        $this->settlements->balance();
        $this->settlements->balance();

        self::assertSame('Bearer token-2', $this->requests(4)[3]->getHeaderLine('Authorization'));
    }

    public function testRevokedTokenIsRefreshedOnce(): void
    {
        $this->http->addResponse(self::token('token-1'));
        $this->http->addResponse(self::json(200, ['value' => ['amount' => 1]]));
        $this->http->addResponse(new Response(401));
        $this->http->addResponse(self::token('token-2'));
        $this->http->addResponse(self::json(200, ['value' => ['amount' => 2]]));

        $this->settlements->balance();

        self::assertSame('2', $this->settlements->balance()->getAmount());
        self::assertSame('Bearer token-2', $this->requests(5)[4]->getHeaderLine('Authorization'));
    }

    public function testRejectedFreshTokenIsNotRetried(): void
    {
        $this->http->addResponse(self::token('token-1'));
        $this->http->addResponse(new Response(401));

        try {
            $this->settlements->balance();
            self::fail('An exception was expected.');
        } catch (AuthenticationException $e) {
            $this->requests(2);
        }
    }

    public function testTokenStoreIsShared(): void
    {
        $store = new InMemoryTokenStore();
        $first = new SettlementsClient('client-id', 'client-secret', $this->options, $store);
        $second = new SettlementsClient('client-id', 'client-secret', $this->options, $store);

        $this->http->addResponse(self::token('token-1'));
        $this->http->addResponse(self::json(200, ['value' => ['amount' => 1]]));
        $this->http->addResponse(self::json(200, ['value' => ['amount' => 1]]));

        $first->balance();
        $second->balance();

        self::assertSame('Bearer token-1', $this->requests(3)[2]->getHeaderLine('Authorization'));
    }

    public function testIncorrectCredentials(): void
    {
        $this->http->addResponse(self::json(400, ['message' => 'Incorrect credentials', 'statusCode' => 5021]));

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('Incorrect credentials');

        $this->settlements->balance();
    }

    public function testDuplicateTransfer(): void
    {
        $this->http->addResponse(self::token('token-1'));
        $this->http->addResponse(self::json(409, [
            'message' => 'Transaction with such unique ID already exists',
            'statusCode' => 5017,
        ]));

        try {
            $this->settlements->transfer(
                Transfer::toReceiver(self::UNIQUE_ID, self::RECEIVER_ID, 'BRANCH', 1, Currency::GEL, 'Test'),
            );
            self::fail('An exception was expected.');
        } catch (BusinessLogicException $e) {
            self::assertSame(ErrorCode::TRANSACTION_ALREADY_EXISTS, $e->getErrorCode());
            self::assertNull($e->getExceptionGroup());
        }
    }

    public function testAccessTokenExpiration(): void
    {
        self::assertFalse((new AccessToken('t', time() + 3600))->isExpired());
        self::assertTrue((new AccessToken('t', time() + 30))->isExpired());
    }

    private static function token(string $token, int $expiresIn = 3600): Response
    {
        return self::json(200, ['value' => [
            'access_token' => $token,
            'expires_in' => $expiresIn,
            'token_type' => 'Bearer',
        ]]);
    }

    /**
     * @return array<int, RequestInterface>
     */
    private function requests(int $expectedCount): array
    {
        $requests = array_values($this->http->getRequests());
        self::assertCount($expectedCount, $requests);

        return $requests;
    }
}
