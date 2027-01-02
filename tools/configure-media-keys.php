<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/Core/Env.php';

use App\Core\Env;
use RuntimeException;

$envPath = dirname(__DIR__) . '/.env';
if (!is_file($envPath) || is_link($envPath)) {
    fwrite(STDERR, "A private .env file must exist first. Copy .env.example to .env.\n");
    exit(1);
}
Env::load($envPath);
$active = trim((string) Env::get('MEDIA_ENCRYPTION_ACTIVE_KEY_ID', ''));
$raw = (string) Env::get('MEDIA_ENCRYPTION_KEYS', '{}');
$keys = json_decode($raw, true);
if (!is_array($keys)) {
    fwrite(STDERR, "MEDIA_ENCRYPTION_KEYS is not a valid JSON key map.\n");
    exit(1);
}
foreach ($keys as $id => $encoded) {
    $decoded = is_string($encoded) ? base64_decode($encoded, true) : false;
    if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{1,16}$/D', $id) || !is_string($decoded) || strlen($decoded) !== SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES) {
        fwrite(STDERR, "An existing media key entry is invalid; no changes were made.\n");
        exit(1);
    }
}
if ($active !== '') {
    if (!isset($keys[$active])) {
        fwrite(STDERR, "The active media key ID is missing from MEDIA_ENCRYPTION_KEYS. No changes were made.\n");
        exit(1);
    }
    fwrite(STDOUT, "Media encryption key configuration is present. Existing key material was preserved.\n");
    exit(0);
}
$id = 'media-' . gmdate('Ymd') . '-' . bin2hex(random_bytes(3));
$keys[$id] = base64_encode(random_bytes(SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES));
$contents = (string) file_get_contents($envPath);
$contents = preg_replace('/^MEDIA_ENCRYPTION_ACTIVE_KEY_ID=.*\R?/m', '', $contents) ?? $contents;
$contents = preg_replace('/^MEDIA_ENCRYPTION_KEYS=.*\R?/m', '', $contents) ?? $contents;
$contents = rtrim($contents) . "\nMEDIA_ENCRYPTION_ACTIVE_KEY_ID=" . $id . "\nMEDIA_ENCRYPTION_KEYS=" . json_encode($keys, JSON_UNESCAPED_SLASHES) . "\n";
$tmp = $envPath . '.media-' . bin2hex(random_bytes(6));
if (file_put_contents($tmp, $contents, LOCK_EX) === false) {
    fwrite(STDERR, "Could not write media encryption configuration.\n");
    exit(1);
}
@chmod($tmp, 0600);
if (PHP_OS_FAMILY === 'Windows') {
    if (!copy($tmp, $envPath)) {
        @unlink($tmp);
        fwrite(STDERR, "Could not update .env with media encryption keys.\n");
        exit(1);
    }
    @unlink($tmp);
} elseif (!rename($tmp, $envPath)) {
    @unlink($tmp);
    fwrite(STDERR, "Could not atomically update .env with media encryption keys.\n");
    exit(1);
}
@chmod($envPath, 0600);
fwrite(STDOUT, "Generated media encryption key ID " . $id . ". Keep .env private and escrow this key separately.\n");
