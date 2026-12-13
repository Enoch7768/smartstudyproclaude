<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if (!in_array('--confirm', $argv, true)) {
    fwrite(STDERR, "This operation changes the active certificate signing key. Back up .env and the key registry to an encrypted offline location, then rerun with --confirm.\n");
    exit(1);
}

$base = dirname(__DIR__);
$envFile = $base . '/.env';
if (!is_file($envFile) || is_link($envFile)) {
    fwrite(STDERR, "The private .env file is missing or unsafe.\n");
    exit(1);
}

require __DIR__ . '/bootstrap.php';

try {
    $databasePath = (string) config('database.path');
    if (!is_file($databasePath) || is_link($databasePath)) {
        throw new RuntimeException('The configured database file does not exist or is unsafe. Refusing to rotate keys against an unknown installation.');
    }
    $db = db();
    if (!$db->value("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'certificates'")) {
        throw new RuntimeException('The configured database has no certificates table. Run the application migrations before rotating keys.');
    }
    if (!function_exists('sodium_crypto_sign_keypair')) {
        throw new RuntimeException('PHP Sodium is required for Ed25519 certificate key rotation.');
    }

    $keyId = (string) config('certificate.key_id', '');
    $secret = base64_decode((string) config('certificate.secret_key', ''), true);
    $keyring = config('certificate.public_keys', []);
    if ($keyId === '' || !is_string($secret) || strlen($secret) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES || !is_array($keyring)) {
        throw new RuntimeException('The active certificate keypair is incomplete. Restore the original .env and trusted public-key registry before attempting rotation.');
    }
    $activePublic = base64_decode((string) ($keyring[$keyId] ?? ''), true);
    if (!is_string($activePublic) || strlen($activePublic) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
        || !hash_equals($activePublic, sodium_crypto_sign_publickey_from_secretkey($secret))) {
        throw new RuntimeException('The active certificate signing secret does not match its trusted public key. Restore the original keypair before rotating.');
    }

    foreach ($keyring as $id => $encoded) {
        $public = is_string($encoded) ? base64_decode($encoded, true) : false;
        if (!is_string($id) || $id === '' || !is_string($public) || strlen($public) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            throw new RuntimeException('The trusted public-key registry contains an invalid entry. Repair it before rotating.');
        }
    }
    $referenced = $db->all("SELECT DISTINCT signature_key_id FROM certificates WHERE signature_key_id IS NOT NULL AND signature_key_id <> ''");
    foreach ($referenced as $row) {
        if (!array_key_exists((string) $row['signature_key_id'], $keyring)) {
            throw new RuntimeException('A historical certificate references a public key missing from the registry. Restore that public key before rotating.');
        }
    }

    $generated = App\Services\CertificateKeyGenerator::generate();
    $newRing = json_decode($generated['public_keys'], true);
    $newId = $generated['key_id'];
    $newPublic = $newRing[$newId] ?? null;
    if (!is_string($newPublic) || isset($keyring[$newId])) {
        throw new RuntimeException('A unique certificate key ID could not be generated.');
    }
    $keyring[$newId] = $newPublic;

    $contents = file_get_contents($envFile);
    if ($contents === false) {
        throw new RuntimeException('Could not read .env.');
    }
    $replacements = [
        'CERTIFICATE_SIGNING_KEY_ID' => json_encode($newId, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        'CERTIFICATE_SIGNING_SECRET_KEY' => json_encode($generated['secret_key'], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        'CERTIFICATE_SIGNING_PUBLIC_KEYS' => json_encode(json_encode($keyring, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
    ];
    $lines = preg_split('/\r\n|\n|\r/', rtrim($contents)) ?: [];
    $counts = array_fill_keys(array_keys($replacements), 0);
    foreach ($lines as &$line) {
        if (preg_match('/^\s*(CERTIFICATE_SIGNING_KEY_ID|CERTIFICATE_SIGNING_SECRET_KEY|CERTIFICATE_SIGNING_PUBLIC_KEYS)\s*=/', $line, $match)) {
            $name = $match[1];
            $counts[$name]++;
            $line = $name . '=' . $replacements[$name];
        }
    }
    unset($line);
    foreach ($counts as $name => $count) {
        if ($count !== 1) {
            throw new RuntimeException('Expected exactly one ' . $name . ' setting in .env. No changes were written.');
        }
    }

    $updated = implode(PHP_EOL, $lines) . PHP_EOL;
    $temporary = $envFile . '.rotate-' . bin2hex(random_bytes(6));
    if (file_put_contents($temporary, $updated, LOCK_EX) !== strlen($updated)) {
        @unlink($temporary);
        throw new RuntimeException('Could not write the rotated environment file.');
    }
    if (!chmod($temporary, 0600) || !rename($temporary, $envFile)) {
        @unlink($temporary);
        throw new RuntimeException('Could not safely replace .env. Restore from the encrypted backup if necessary.');
    }

    echo "Certificate signing key rotation completed.\n";
    echo "New active key ID: {$newId}\n";
    echo "Retained trusted public keys: " . count($keyring) . "\n";
    echo "Existing certificates remain verifiable by their original key IDs.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
