<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$base = dirname(__DIR__);
$envFile = $base . '/.env';
if (!is_file($envFile) || is_link($envFile)) {
    fwrite(STDERR, "The private .env file is missing or unsafe. Run setup.bat first.\n");
    exit(1);
}

require_once $base . '/app/Services/CertificateKeyGenerator.php';

try {
    $contents = file_get_contents($envFile);
    if ($contents === false) {
        throw new RuntimeException('Could not read .env.');
    }

    $values = [];
    foreach (preg_split('/\\r\\n|\\n|\\r/', $contents) ?: [] as $line) {
        if (preg_match('/^\\s*([A-Z][A-Z0-9_]*)\\s*=\\s*(.*)\\s*$/', $line, $match)) {
            $values[$match[1]] = trim($match[2]);
        }
    }

    $keyId = $values['CERTIFICATE_SIGNING_KEY_ID'] ?? '';
    $secretValue = $values['CERTIFICATE_SIGNING_SECRET_KEY'] ?? '';
    $publicValue = $values['CERTIFICATE_SIGNING_PUBLIC_KEYS'] ?? '';
    $complete = $keyId !== '' && $secretValue !== '' && $publicValue !== '';

    $databasePath = trim((string) ($values['DB_PATH'] ?? 'storage/database/smartstudypro.sqlite'), " \t\n\r\0\x0B\"'");
    $absoluteDatabasePath = str_starts_with($databasePath, DIRECTORY_SEPARATOR)
        || preg_match('/^[A-Za-z]:[\/\\\\]/', $databasePath) === 1;
    if (!$absoluteDatabasePath) {
        $databasePath = $base . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $databasePath);
    }
    $defaultDatabasePath = $base . '/storage/database/smartstudypro.sqlite';
    if (is_link($databasePath) || is_link($defaultDatabasePath)) {
        throw new RuntimeException('The configured or default database path is a symbolic link. Resolve the real private database path before continuing.');
    }
    $configuredPath = realpath($databasePath) ?: $databasePath;
    $defaultPath = realpath($defaultDatabasePath) ?: $defaultDatabasePath;
    $normalizePath = static fn (string $path): string => strtolower(str_replace('\\', '/', $path));
    if (file_exists($defaultDatabasePath) && $normalizePath($configuredPath) !== $normalizePath($defaultPath)) {
        throw new RuntimeException('The default SmartStudyPro database exists but DB_PATH points elsewhere. Verify the configured database path before changing certificate keys or provisioning another database.');
    }
    $databaseExists = file_exists($databasePath);
    if ($databaseExists && !is_file($databasePath)) {
        throw new RuntimeException('DB_PATH exists but is not a regular database file.');
    }
    if ($complete) {
        $decode = static function (string $value): string {
            if (strlen($value) >= 2 && $value[0] === '"' && substr($value, -1) === '"') {
                $decoded = json_decode($value, true);
                return is_string($decoded) ? $decoded : '';
            }
            return trim($value, " \\t\\n\\r\\0\\x0B\\\"'");
        };
        $secret = base64_decode($decode($secretValue), true);
        $ring = json_decode($decode($publicValue), true);
        $public = is_array($ring) ? base64_decode((string) ($ring[$decode($keyId)] ?? ''), true) : false;
        $complete = is_string($secret) && is_string($public)
            && function_exists('sodium_crypto_sign_keypair')
            && strlen($secret) === SODIUM_CRYPTO_SIGN_SECRETKEYBYTES
            && strlen($public) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            && hash_equals(sodium_crypto_sign_publickey_from_secretkey($secret), $public);
    }

    if ($complete) {
        if ($databaseExists) {
            $pdo = new PDO('sqlite:' . $databasePath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $hasCertificates = $pdo->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'certificates'")->fetchColumn();
            if ($hasCertificates) {
                $references = $pdo->query("SELECT DISTINCT signature_key_id FROM certificates WHERE signature_key_id IS NOT NULL AND signature_key_id <> ''")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($references as $referencedKeyId) {
                    if (!array_key_exists((string) $referencedKeyId, $ring)) {
                        throw new RuntimeException('An issued certificate references a public key missing from CERTIFICATE_SIGNING_PUBLIC_KEYS. Restore the historical public key before continuing.');
                    }
                }
            }
        }
        echo "Certificate signing keys already exist and form a valid Ed25519 key pair.\n";
        exit(0);
    }

    if ($databaseExists) {
        throw new RuntimeException('An existing database was found, but the certificate key configuration is incomplete or mismatched. The initial setup command will not replace trusted keys on an existing installation. Restore the original keypair or follow the documented key-rotation procedure.');
    }
    if (!in_array('--initial-install', $argv, true)) {
        throw new RuntimeException('Initial certificate key generation requires the explicit --initial-install flag. Do not use this command to repair or rotate production keys.');
    }

    $keys = App\Services\CertificateKeyGenerator::generate();
    $replacements = [
        'CERTIFICATE_SIGNING_KEY_ID' => $keys['key_id'],
        'CERTIFICATE_SIGNING_SECRET_KEY' => $keys['secret_key'],
        'CERTIFICATE_SIGNING_PUBLIC_KEYS' => $keys['public_keys'],
    ];
    $lines = preg_split('/\\r\\n|\\n|\\r/', rtrim($contents)) ?: [];
    $seen = [];
    foreach ($lines as &$line) {
        if (preg_match('/^\\s*(CERTIFICATE_SIGNING_KEY_ID|CERTIFICATE_SIGNING_SECRET_KEY|CERTIFICATE_SIGNING_PUBLIC_KEYS)\\s*=/', $line, $match)) {
            $name = $match[1];
            $line = $name . '=' . json_encode($replacements[$name], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $seen[$name] = true;
        }
    }
    unset($line);
    foreach ($replacements as $name => $value) {
        if (!isset($seen[$name])) {
            $lines[] = $name . '=' . json_encode($value, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }
    }
    $updated = implode(PHP_EOL, $lines) . PHP_EOL;
    $temporary = $envFile . '.tmp-' . bin2hex(random_bytes(6));
    if (file_put_contents($temporary, $updated, LOCK_EX) !== strlen($updated)) {
        @unlink($temporary);
        throw new RuntimeException('Could not write the updated environment file.');
    }
    if (!chmod($temporary, 0600) || !rename($temporary, $envFile)) {
        @unlink($temporary);
        throw new RuntimeException('Could not safely replace .env with the generated signing keys.');
    }
    echo "Generated and saved a matching Ed25519 certificate signing key pair in .env.\n";
    echo "Keep .env private and never commit it.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
