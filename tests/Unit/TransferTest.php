<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Sevaske\Keepz\Enum\Currency;
use Sevaske\Keepz\Exception\InvalidArgumentException;
use Sevaske\Keepz\Settlement\Transfer;

final class TransferTest extends TestCase
{
    private const ID = '123e4567-e89b-42d3-a456-426614174000';

    public function testAllFields(): void
    {
        $transfer = Transfer::toReceiver(self::ID, self::ID, 'USER', 5, Currency::EUR, 'Test')
            ->withBeneficiaryName('Giorgi')
            ->withBeneficiaryIdentityNumber('01001000000')
            ->withBeneficiaryAddress('Tbilisi')
            ->withBeneficiaryBirthDate(new \DateTimeImmutable('1990-12-31'))
            ->withDebtor('Nino', 'ge34 tb00 0000 0000 0000 00', '123456789');

        self::assertSame(self::ID, $transfer->getUniqueId());
        self::assertSame([
            'uniqueId' => self::ID,
            'amount' => 5,
            'currency' => 'EUR',
            'description' => 'Test',
            'receiverId' => self::ID,
            'receiverType' => 'USER',
            'beneficiaryName' => 'Giorgi',
            'beneficiaryIdentityNumber' => '01001000000',
            'beneficiaryAddress' => 'Tbilisi',
            'birthDate' => '31.12.1990',
            'debtorName' => 'Nino',
            'debtorIban' => 'GE34TB0000000000000000',
            'debtorIdentityNumber' => '123456789',
        ], $transfer->toArray());
    }

    public function testForeignIbanIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Transfer::toIban(self::ID, 'DE89370400440532013000', 5, Currency::EUR, 'Test');
    }

    public function testInvalidDebtorIdentityNumber(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Transfer::toIban(self::ID, 'GE34TB0000000000000000', 5, Currency::EUR, 'Test')->withDebtor('Nino', null, '12');
    }
}
