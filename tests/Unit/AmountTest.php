<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Sevaske\Keepz\Exception\InvalidArgumentException;
use Sevaske\Keepz\Support\Amount;
use Sevaske\Keepz\Support\Json;

final class AmountTest extends TestCase
{
    /**
     * @dataProvider validProvider
     *
     * @param int|float|string $value
     */
    public function testValid($value, string $json, string $text): void
    {
        $amount = Amount::positive($value);

        self::assertSame('{"amount":' . $json . '}', Json::encode(['amount' => $amount->toNumber()]));
        self::assertSame($text, $amount->toString());
    }

    /**
     * @return iterable<array{int|float|string, string, string}>
     */
    public static function validProvider(): iterable
    {
        yield [100, '100', '100.00'];
        yield ['100.00', '100', '100.00'];
        yield [19.99, '19.99', '19.99'];
        yield ['19.9', '19.9', '19.90'];
        yield [0.1 + 0.2, '0.3', '0.30'];
        yield ['0.01', '0.01', '0.01'];
        yield ['9999999999.99', '9999999999.99', '9999999999.99'];
    }

    /**
     * @dataProvider invalidProvider
     *
     * @param mixed $value
     */
    public function testInvalid($value): void
    {
        $this->expectException(InvalidArgumentException::class);

        Amount::positive($value);
    }

    /**
     * @return iterable<array{mixed}>
     */
    public static function invalidProvider(): iterable
    {
        yield from [[0], ['0.00'], [-1], ['-1'], [1.005], ['1.005'], ['1,50'], ['1e3'], [''], ["1\n1"], [NAN], [INF], [null], [true]];
    }

    public function testLegacySerializePrecisionDoesNotLeakIntoThePayload(): void
    {
        $previous = ini_set('serialize_precision', '17');

        try {
            self::assertSame('{"amount":0.1}', Json::encode(['amount' => 0.1]));
            self::assertSame('17', ini_get('serialize_precision'));
        } finally {
            ini_set('serialize_precision', (string) $previous);
        }
    }
}
