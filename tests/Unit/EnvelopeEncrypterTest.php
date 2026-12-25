<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Sevaske\Keepz\Crypto\EnvelopeEncrypter;
use Sevaske\Keepz\Exception\ConfigurationException;
use Sevaske\Keepz\Exception\EncryptionException;
use Sevaske\Keepz\Tests\Keys;

final class EnvelopeEncrypterTest extends TestCase
{
    private const PAYLOAD = ['amount' => 10.5, 'name' => 'გიორგი', 'url' => 'https://shop.example/'];

    public function testRoundTrip(): void
    {
        $ours = new EnvelopeEncrypter(Keys::public('keepz'), Keys::private('integrator'));

        $envelope = $ours->encrypt(self::PAYLOAD);

        self::assertTrue($envelope['aes']);
        self::assertSame(
            self::PAYLOAD,
            Keys::keepzEncrypter()->decrypt($envelope['encryptedData'], $envelope['encryptedKeys']),
        );
        self::assertNotSame($envelope['encryptedData'], $ours->encrypt(self::PAYLOAD)['encryptedData']);
    }

    /**
     * @dataProvider keyFormatProvider
     */
    public function testKeyFormats(callable $format): void
    {
        $publicKey = $format(Keys::public('keepz'));
        $privateKey = $format(Keys::private('keepz'));
        self::assertIsString($publicKey);
        self::assertIsString($privateKey);

        $encrypter = new EnvelopeEncrypter($publicKey, $privateKey);
        $envelope = $encrypter->encrypt(self::PAYLOAD);

        self::assertSame(self::PAYLOAD, $encrypter->decrypt($envelope['encryptedData'], $envelope['encryptedKeys']));
    }

    /**
     * @return iterable<string, array{callable(string): string}>
     */
    public static function keyFormatProvider(): iterable
    {
        $withoutHeaders = static fn(string $pem): string => (string) preg_replace('/-----[^-]+-----/', '', $pem);

        yield 'PEM' => [static fn(string $pem): string => $pem];
        yield 'PEM in one line with escaped line breaks' => [static fn(string $pem): string => str_replace("\n", '\n', $pem)];
        yield 'Base64 body' => [$withoutHeaders];
        yield 'Base64 body in one line' => [static fn(string $pem): string => (string) preg_replace('/\s+/', '', $withoutHeaders($pem))];
    }

    public function testSwappedKeysAreRejected(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('public key');

        new EnvelopeEncrypter(Keys::private('keepz'), Keys::public('keepz'));
    }

    public function testInvalidPrivateKey(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('private key');

        new EnvelopeEncrypter(Keys::public('keepz'), 'garbage');
    }

    public function testTamperedKeys(): void
    {
        $envelope = Keys::keepzEncrypter()->encrypt(self::PAYLOAD);
        $ours = new EnvelopeEncrypter(Keys::public('keepz'), Keys::private('integrator'));

        foreach (['not base64!', '', base64_encode('garbage'), base64_encode(random_bytes(256))] as $keys) {
            try {
                $ours->decrypt($envelope['encryptedData'], $keys);
                self::fail('An exception was expected.');
            } catch (EncryptionException $e) {
                self::assertNotSame('', $e->getMessage());
            }
        }
    }
}
