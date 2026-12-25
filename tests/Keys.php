<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Tests;

use Sevaske\Keepz\Crypto\EnvelopeEncrypter;

/**
 * RSA keys generated once per test run: one pair for Keepz and one for the integrator.
 */
final class Keys
{
    /**
     * @var array<string, array{public: string, private: string}>
     */
    private static array $pairs = [];

    public static function public(string $owner): string
    {
        return self::pair($owner)['public'];
    }

    public static function private(string $owner): string
    {
        return self::pair($owner)['private'];
    }

    /**
     * The other side of the conversation: reads our requests and encrypts responses for us.
     */
    public static function keepzEncrypter(): EnvelopeEncrypter
    {
        return new EnvelopeEncrypter(self::public('integrator'), self::private('keepz'));
    }

    /**
     * @return array{public: string, private: string}
     */
    private static function pair(string $owner): array
    {
        if (!isset(self::$pairs[$owner])) {
            $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);

            if ($key === false || !openssl_pkey_export($key, $private) || !is_string($private)) {
                throw new \RuntimeException('Failed to generate an RSA key.');
            }

            $details = openssl_pkey_get_details($key);
            $public = $details === false ? null : $details['key'];

            if (!is_string($public)) {
                throw new \RuntimeException('Failed to export an RSA public key.');
            }

            self::$pairs[$owner] = ['public' => $public, 'private' => $private];
        }

        return self::$pairs[$owner];
    }
}
