<?php

namespace App\Services;

use JsonException;
use RuntimeException;

class FieldEncryptionService
{
    private const CIPHER = 'aes-256-gcm';

    private const IV_LENGTH = 12;

    private const TAG_LENGTH = 16;

    /**
     * Encrypt plaintext with AES-256-GCM and return a JSON payload {iv, tag, ciphertext}.
     */
    public function encrypt(?string $plaintext): ?string
    {
        if ($plaintext === null) {
            return null;
        }

        $key = $this->resolveKey();
        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            self::TAG_LENGTH
        );

        if ($ciphertext === false || strlen($tag) !== self::TAG_LENGTH) {
            throw new RuntimeException('Failed to encrypt field value.');
        }

        try {
            return json_encode([
                'iv' => base64_encode($iv),
                'tag' => base64_encode($tag),
                'ciphertext' => base64_encode($ciphertext),
            ], JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('Failed to encode encrypted payload.', 0, $e);
        }
    }

    /**
     * Decrypt a JSON {iv, tag, ciphertext} payload produced by encrypt().
     */
    public function decrypt(?string $payload): ?string
    {
        if ($payload === null) {
            return null;
        }

        try {
            $decoded = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('Invalid encrypted payload JSON.', 0, $e);
        }

        if (
            ! is_array($decoded)
            || ! is_string($decoded['iv'] ?? null)
            || ! is_string($decoded['tag'] ?? null)
            || ! is_string($decoded['ciphertext'] ?? null)
        ) {
            throw new RuntimeException('Malformed encrypted payload structure.');
        }

        $iv = base64_decode($decoded['iv'], true);
        $tag = base64_decode($decoded['tag'], true);
        $ciphertext = base64_decode($decoded['ciphertext'], true);

        if (
            $iv === false
            || $tag === false
            || $ciphertext === false
            || strlen($iv) !== self::IV_LENGTH
            || strlen($tag) !== self::TAG_LENGTH
        ) {
            throw new RuntimeException('Invalid encrypted payload components.');
        }

        $plaintext = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            $this->resolveKey(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            ''
        );

        if ($plaintext === false) {
            throw new RuntimeException('Failed to decrypt payload or authentication tag mismatch.');
        }

        return $plaintext;
    }

    /**
     * Mask an ID or passport number, revealing at most the last 4 characters.
     */
    public function maskIdNumber(?string $plaintext): string
    {
        if ($plaintext === null || $plaintext === '') {
            return '';
        }

        $length = mb_strlen($plaintext);
        if ($length <= 4) {
            return str_repeat('*', $length);
        }

        return str_repeat('*', $length - 4).mb_substr($plaintext, -4);
    }

    /**
     * Mask a phone number, keeping the 3-character prefix and last 4 characters when long enough.
     */
    public function maskPhone(?string $plaintext): string
    {
        if ($plaintext === null || $plaintext === '') {
            return '';
        }

        $length = mb_strlen($plaintext);
        if ($length <= 4) {
            return str_repeat('*', $length);
        }

        if ($length <= 7) {
            return str_repeat('*', $length - 2).mb_substr($plaintext, -2);
        }

        return mb_substr($plaintext, 0, 3).'-***-'.mb_substr($plaintext, -4);
    }

    /**
     * Decode and validate the 32-byte AES-256 key from config.
     */
    private function resolveKey(): string
    {
        $configuredKey = (string) config('security.data_encryption_key');
        $rawBase64 = str_starts_with($configuredKey, 'base64:')
            ? substr($configuredKey, 7)
            : $configuredKey;

        $key = base64_decode($rawBase64, true);
        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException('DATA_ENCRYPTION_KEY must decode to exactly 32 bytes.');
        }

        return $key;
    }
}
