<?php

declare(strict_types=1);

namespace Sevaske\Keepz\Crypto;

use phpseclib3\Crypt\PublicKeyLoader;
use phpseclib3\Crypt\RSA;
use phpseclib3\Crypt\RSA\PrivateKey;
use phpseclib3\Crypt\RSA\PublicKey;
use Sevaske\Keepz\Exception\ConfigurationException;
use Sevaske\Keepz\Exception\EncryptionException;
use Sevaske\Keepz\Exception\InvalidArgumentException;
use Sevaske\Keepz\Support\Json;

/**
 * Hybrid encryption of the Keepz eCommerce and Subscriptions APIs.
 *
 * The JSON payload is encrypted with a one-time AES-256-CBC key; the key and IV ("Base64Key.Base64IV")
 * are encrypted with RSA-OAEP (SHA-256 digest and MGF1 with SHA-256).
 */
final class EnvelopeEncrypter
{
    private const CIPHER = 'aes-256-cbc';
    private const KEY_LENGTH = 32;
    private const IV_LENGTH = 16;

    private PublicKey $publicKey;

    private PrivateKey $privateKey;

    /**
     * Keys may be PEM strings or bare Base64 (DER) strings without the BEGIN / END lines.
     *
     * @param string $publicKey  RSA public key of Keepz
     * @param string $privateKey your RSA private key
     *
     * @throws ConfigurationException when a key cannot be loaded
     */
    public function __construct(
        #[\SensitiveParameter]
        string $publicKey,
        #[\SensitiveParameter]
        string $privateKey
    ) {
        $this->publicKey = self::loadPublicKey($publicKey);
        $this->privateKey = self::loadPrivateKey($privateKey);
    }

    /**
     * @param array<array-key, mixed> $payload
     *
     * @return array{encryptedData: string, encryptedKeys: string, aes: true}
     *
     * @throws InvalidArgumentException when the payload cannot be encoded as JSON
     * @throws EncryptionException
     */
    public function encrypt(array $payload): array
    {
        $json = Json::encode($payload);
        $key = random_bytes(self::KEY_LENGTH);
        $iv = random_bytes(self::IV_LENGTH);

        $encryptedData = openssl_encrypt($json, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv);

        if ($encryptedData === false) {
            throw new EncryptionException('Failed to encrypt the request payload with AES.');
        }

        try {
            $encryptedKeys = $this->publicKey->encrypt(base64_encode($key) . '.' . base64_encode($iv));
        } catch (\Throwable $e) {
            throw new EncryptionException('Failed to encrypt the AES key with RSA.', 0, $e);
        }

        if (!is_string($encryptedKeys)) {
            throw new EncryptionException('Failed to encrypt the AES key with RSA.');
        }

        return [
            'encryptedData' => base64_encode($encryptedData),
            'encryptedKeys' => base64_encode($encryptedKeys),
            'aes' => true,
        ];
    }

    /**
     * @return array<array-key, mixed>
     *
     * @throws EncryptionException
     */
    public function decrypt(string $encryptedData, string $encryptedKeys): array
    {
        [$key, $iv] = $this->decryptKeys($encryptedKeys);

        $json = openssl_decrypt(self::decodeBase64($encryptedData), self::CIPHER, $key, OPENSSL_RAW_DATA, $iv);

        if ($json === false) {
            throw new EncryptionException('Failed to decrypt the response payload with AES.');
        }

        $data = Json::decode($json);

        if ($data === null) {
            throw new EncryptionException('The decrypted response payload is not valid JSON.');
        }

        return $data;
    }

    /**
     * @return array{string, string} AES key and IV
     */
    private function decryptKeys(string $encryptedKeys): array
    {
        $message = 'Failed to decrypt the AES key with RSA. Check that the private key matches your integrator ID.';

        try {
            $keys = $this->privateKey->decrypt(self::decodeBase64($encryptedKeys));
        } catch (\Throwable $e) {
            throw new EncryptionException($message, 0, $e);
        }

        if (!is_string($keys)) {
            throw new EncryptionException($message);
        }

        $parts = explode('.', $keys);
        $key = self::decodeBase64($parts[0]);
        $iv = self::decodeBase64($parts[1] ?? '');

        if (count($parts) !== 2 || strlen($key) !== self::KEY_LENGTH || strlen($iv) !== self::IV_LENGTH) {
            throw new EncryptionException('The decrypted AES key has an unexpected format.');
        }

        return [$key, $iv];
    }

    private static function decodeBase64(string $value): string
    {
        $decoded = base64_decode($value, true);

        if ($decoded === false) {
            throw new EncryptionException('The encrypted response is not valid Base64.');
        }

        return $decoded;
    }

    private static function loadPublicKey(string $key): PublicKey
    {
        try {
            $loaded = PublicKeyLoader::loadPublicKey(self::normalizeKey($key));
        } catch (\Throwable $e) {
            // The original exception is not attached: its stack trace may contain the key.
            throw new ConfigurationException('The Keepz public key is not a valid RSA public key.');
        }

        if (!$loaded instanceof PublicKey) {
            throw new ConfigurationException('The Keepz public key is not a valid RSA public key.');
        }

        $configured = self::withOaepSha256($loaded);

        if (!$configured instanceof PublicKey) {
            throw new ConfigurationException('Failed to configure the RSA key.');
        }

        return $configured;
    }

    private static function loadPrivateKey(string $key): PrivateKey
    {
        try {
            $loaded = PublicKeyLoader::loadPrivateKey(self::normalizeKey($key));
        } catch (\Throwable $e) {
            // The original exception is not attached: its stack trace may contain the key.
            throw new ConfigurationException('Your private key is not a valid RSA private key.');
        }

        if (!$loaded instanceof PrivateKey) {
            throw new ConfigurationException('Your private key is not a valid RSA private key.');
        }

        $configured = self::withOaepSha256($loaded);

        if (!$configured instanceof PrivateKey) {
            throw new ConfigurationException('Failed to configure the RSA key.');
        }

        return $configured;
    }

    /**
     * RSA/ECB/OAEPWithSHA-256AndMGF1Padding, MGF1 with SHA-256 as well.
     */
    private static function withOaepSha256(RSA $key): ?RSA
    {
        // phpseclib setters are immutable and not typed.
        $key = $key->withPadding(RSA::ENCRYPTION_OAEP);
        $key = $key instanceof RSA ? $key->withHash('sha256') : null;
        $key = $key instanceof RSA ? $key->withMGFHash('sha256') : null;

        return $key instanceof RSA ? $key : null;
    }

    /**
     * Restores line breaks of keys stored in one line in .env files ("-----BEGIN PUBLIC KEY-----\nMIIB...").
     */
    private static function normalizeKey(string $key): string
    {
        return trim(str_replace(['\r', '\n'], ['', "\n"], $key));
    }
}
