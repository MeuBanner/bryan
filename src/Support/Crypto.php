<?php

declare(strict_types=1);

namespace App\Support;

final class Crypto
{
    private const CIPHER = 'aes-256-cbc';

    public static function encrypt(string $plainText, string $appKey): string
    {
        $key = hash('sha256', $appKey, true);
        $iv = random_bytes(openssl_cipher_iv_length(self::CIPHER));
        $cipherText = openssl_encrypt($plainText, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv);

        return base64_encode($iv . $cipherText);
    }

    public static function decrypt(?string $encoded, string $appKey): ?string
    {
        if (!$encoded) {
            return null;
        }

        $raw = base64_decode($encoded, true);
        if ($raw === false) {
            return null;
        }

        $ivLength = openssl_cipher_iv_length(self::CIPHER);
        $iv = substr($raw, 0, $ivLength);
        $cipherText = substr($raw, $ivLength);
        $key = hash('sha256', $appKey, true);

        $plain = openssl_decrypt($cipherText, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv);

        return $plain === false ? null : $plain;
    }
}
