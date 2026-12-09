<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/Services/CertificateKeyGenerator.php';

try {
    $keys = App\Services\CertificateKeyGenerator::generate();
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}

echo "CERTIFICATE_SIGNING_KEY_ID={$keys['key_id']}\n";
echo "CERTIFICATE_SIGNING_SECRET_KEY={$keys['secret_key']}\n";
echo "CERTIFICATE_SIGNING_PUBLIC_KEYS={$keys['public_keys']}\n";
echo "\nKeep CERTIFICATE_SIGNING_SECRET_KEY private and out of source control.\n";
