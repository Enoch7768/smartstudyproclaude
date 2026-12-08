<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if (!function_exists('sodium_crypto_sign_keypair')) {
    fwrite(STDERR, "PHP Sodium is required to generate certificate signing keys.\n");
    exit(1);
}

$keyId = 'ssp-ed25519-' . gmdate('Ymd');
$keypair = sodium_crypto_sign_keypair();
$secret = sodium_crypto_sign_secretkey($keypair);
$public = sodium_crypto_sign_publickey($keypair);

echo "CERTIFICATE_SIGNING_KEY_ID={$keyId}\n";
echo 'CERTIFICATE_SIGNING_SECRET_KEY=' . base64_encode($secret) . "\n";
echo 'CERTIFICATE_SIGNING_PUBLIC_KEYS=' . json_encode([$keyId => base64_encode($public)], JSON_UNESCAPED_SLASHES) . "\n";
echo "\nKeep CERTIFICATE_SIGNING_SECRET_KEY private and out of source control.\n";
