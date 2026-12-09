<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class CertificateKeyGenerator
{
    public static function generate(): array
    {
        if (!function_exists('sodium_crypto_sign_keypair')) {
            throw new RuntimeException('The PHP Sodium extension is required to generate Ed25519 certificate signing keys.');
        }
        $keyId = 'ssp-ed25519-' . gmdate('Ymd') . '-' . bin2hex(random_bytes(3));
        $pair = sodium_crypto_sign_keypair();
        $secret = sodium_crypto_sign_secretkey($pair);
        $public = sodium_crypto_sign_publickey($pair);
        return [
            'key_id' => $keyId,
            'secret_key' => base64_encode($secret),
            'public_keys' => json_encode([$keyId => base64_encode($public)], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        ];
    }
}
