<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Session;
use App\Core\RateLimiter;
use App\Support\Clock;
use RuntimeException;

final class MfaService
{
    public function __construct(private Database $db, private Session $session)
    {
    }

    public function enabled(int $userId): bool
    {
        return (bool) $this->db->value('SELECT 1 FROM user_mfa WHERE user_id = ? AND totp_confirmed_at IS NOT NULL', [$userId])
            || (bool) $this->db->value('SELECT 1 FROM user_passkeys WHERE user_id = ? LIMIT 1', [$userId]);
    }

    public function factors(int $userId): array
    {
        $totp = $this->db->one('SELECT totp_confirmed_at FROM user_mfa WHERE user_id = ?', [$userId]);
        return [
            'totp' => $totp !== null && $totp['totp_confirmed_at'] !== null,
            'passkeys' => $this->db->all('SELECT id, name, created_at, last_used_at FROM user_passkeys WHERE user_id = ? ORDER BY id', [$userId]),
            'recovery_remaining' => (int) $this->db->value('SELECT COUNT(*) FROM user_mfa_recovery_codes WHERE user_id = ? AND used_at IS NULL', [$userId]),
        ];
    }

    public function beginTotp(int $userId, string $email, string $displayName = ''): array
    {
        if ($this->db->value('SELECT totp_confirmed_at FROM user_mfa WHERE user_id = ?', [$userId])) {
            throw new RuntimeException('An authenticator app is already enabled. Disable it before replacing it.');
        }
        $secret = $this->base32Encode(random_bytes(20));
        $now = Clock::nowUtc();
        $encrypted = $this->encrypt($secret);
        $this->db->run(
            'INSERT INTO user_mfa (user_id, totp_secret_enc, totp_confirmed_at, created_at, updated_at) VALUES (?,?,NULL,?,?)
             ON CONFLICT(user_id) DO UPDATE SET totp_secret_enc = excluded.totp_secret_enc, totp_confirmed_at = NULL, updated_at = excluded.updated_at',
            [$userId, $encrypted, $now, $now]
        );
        $issuerName = (string) config('app.name', 'SmartStudyPro');
        $issuer = rawurlencode($issuerName);
        $accountName = trim((string) preg_replace('/[^A-Za-z0-9._ -]/', '', $displayName));
        if ($accountName === '') {
            $accountName = strstr($email, '@', true) ?: $email;
            $accountName = (string) preg_replace('/[^A-Za-z0-9._ -]/', '', $accountName);
        }
        $accountName = substr($accountName !== '' ? $accountName : 'Account', 0, 20);
        $label = rawurlencode($accountName);
        $uri = 'otpauth://totp/' . $issuer . ':' . $label . '?secret=' . $secret . '&issuer=' . $issuer . '&algorithm=SHA1&digits=6&period=30';
        return ['secret' => $secret, 'uri' => $uri];
    }

    public function confirmTotp(int $userId, string $code): array
    {
        $row = $this->db->one('SELECT totp_secret_enc, totp_confirmed_at FROM user_mfa WHERE user_id = ?', [$userId]);
        if (!$row || !$row['totp_secret_enc'] || $row['totp_confirmed_at'] !== null) {
            throw new RuntimeException('Start authenticator setup before confirming it.');
        }
        $secret = $this->decrypt($row['totp_secret_enc']);
        $limiter = new RateLimiter($this->db);
        $key = 'mfa:code:user:' . $userId;
        if (!$limiter->hitWithinLimits([$key => 10], 600)) {
            throw new RuntimeException('Too many verification attempts. Wait ten minutes before trying again.');
        }
        $counter = $this->totpCounter($secret, $code);
        if ($counter === null) {
            throw new RuntimeException('That authenticator code is incorrect or expired.');
        }
        $limiter->clear($key);
        $now = Clock::nowUtc();
        return $this->db->transaction(function (Database $db) use ($userId, $now, $counter): array {
            $claimed = $db->execute(
                'UPDATE user_mfa SET totp_confirmed_at = ?, totp_last_counter = ?, updated_at = ? WHERE user_id = ? AND totp_confirmed_at IS NULL',
                [$now, $counter, $now, $userId]
            );
            if ($claimed !== 1) {
                throw new RuntimeException('Authenticator setup has already been confirmed. Start a new setup if you need to replace it.');
            }
            $db->run('DELETE FROM user_mfa_recovery_codes WHERE user_id = ?', [$userId]);
            return $this->generateRecoveryCodes($userId);
        });
    }

    public function verify(int $userId, string $code): bool
    {
        $limiter = new RateLimiter($this->db);
        $key = 'mfa:code:user:' . $userId;
        if (!$limiter->hitWithinLimits([$key => 10], 600)) {
            return false;
        }
        $row = $this->db->one('SELECT totp_secret_enc, totp_confirmed_at FROM user_mfa WHERE user_id = ?', [$userId]);
        if ($row && $row['totp_secret_enc'] && $row['totp_confirmed_at'] !== null) {
            $counter = $this->totpCounter($this->decrypt($row['totp_secret_enc']), $code);
            if ($counter !== null) {
                $accepted = $this->db->execute(
                    'UPDATE user_mfa SET totp_last_counter = ? WHERE user_id = ? AND totp_confirmed_at IS NOT NULL AND (totp_last_counter IS NULL OR totp_last_counter < ?)',
                    [$counter, $userId, $counter]
                ) === 1;
                if ($accepted) {
                    $limiter->clear($key);
                }
                return $accepted;
            }
        }
        $normalized = strtoupper(preg_replace('/[^A-Z0-9]/', '', $code) ?? '');
        if ($normalized === '') {
            return false;
        }
        $codes = $this->db->all('SELECT id, code_hash FROM user_mfa_recovery_codes WHERE user_id = ? AND used_at IS NULL', [$userId]);
        foreach ($codes as $candidate) {
            if (password_verify($normalized, $candidate['code_hash'])) {
                $accepted = $this->db->execute('UPDATE user_mfa_recovery_codes SET used_at = ? WHERE id = ? AND used_at IS NULL', [Clock::nowUtc(), $candidate['id']]) === 1;
                if ($accepted) {
                    $limiter->clear($key);
                }
                return $accepted;
            }
        }
        return false;
    }

    public function disableTotp(int $userId): void
    {
        $this->db->run('DELETE FROM user_mfa WHERE user_id = ?', [$userId]);
        $this->db->run('DELETE FROM user_mfa_recovery_codes WHERE user_id = ?', [$userId]);
    }

    public function generateRecoveryCodes(int $userId): array
    {
        $codes = [];
        $now = Clock::nowUtc();
        $this->db->transaction(function (Database $db) use ($userId, $now, &$codes): void {
            $db->run('DELETE FROM user_mfa_recovery_codes WHERE user_id = ?', [$userId]);
            for ($i = 0; $i < 10; $i++) {
                $code = strtoupper(bin2hex(random_bytes(5)));
                $codes[] = substr($code, 0, 5) . '-' . substr($code, 5);
                $db->insert('user_mfa_recovery_codes', [
                    'user_id' => $userId,
                    'code_hash' => password_hash($code, PASSWORD_DEFAULT),
                    'created_at' => $now,
                ]);
            }
        });
        return $codes;
    }

    private function totpCounter(string $secret, string $code): ?int
    {
        $code = preg_replace('/\\s+/', '', $code) ?? '';
        if (!preg_match('/^\\d{6}$/', $code)) {
            return null;
        }
        $key = $this->base32Decode($secret);
        $current = (int) floor(time() / 30);
        for ($offset = -1; $offset <= 1; $offset++) {
            $counter = $current + $offset;
            if ($counter < 0) {
                continue;
            }
            $binary = pack('N2', 0, $counter);
            $hash = hash_hmac('sha1', $binary, $key, true);
            $index = ord($hash[19]) & 0x0f;
            $value = ((ord($hash[$index]) & 0x7f) << 24) | ((ord($hash[$index + 1]) & 0xff) << 16) | ((ord($hash[$index + 2]) & 0xff) << 8) | (ord($hash[$index + 3]) & 0xff);
            if (hash_equals(str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT), $code)) {
                return $counter;
            }
        }
        return null;
    }

    private function base32Encode(string $data): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split($data) as $char) {
            $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            if (strlen($chunk) === 5) {
                $out .= $alphabet[bindec($chunk)];
            }
        }
        return $out;
    }

    private function base32Decode(string $value): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $value = strtoupper(rtrim($value, '='));
        $bits = '';
        foreach (str_split($value) as $char) {
            $pos = strpos($alphabet, $char);
            if ($pos === false) {
                throw new RuntimeException('Stored authenticator secret is invalid.');
            }
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $out .= chr(bindec($chunk));
            }
        }
        return $out;
    }

    private function keyPath(): string
    {
        return rtrim((string) config('storage.path'), '/\\') . '/mfa.key';
    }

    private function encryptionKey(): string
    {
        $path = $this->keyPath();
        if (is_link($path)) {
            throw new RuntimeException('The private MFA encryption key must not be a symbolic link.');
        }
        $handle = @fopen($path, 'c+');
        if ($handle === false) {
            throw new RuntimeException('Unable to open the private MFA encryption key.');
        }
        @chmod($path, 0600);
        $isWindows = DIRECTORY_SEPARATOR === '\\';
        if (is_link($path) || (!$isWindows && (!@chmod($path, 0600) && (fileperms($path) & 0777) !== 0600)) || !flock($handle, LOCK_EX)) {
            fclose($handle);
            throw new RuntimeException('Unable to secure or lock the private MFA encryption key.');
        }
        clearstatcache(true, $path);
        rewind($handle);
        $stored = stream_get_contents($handle);
        if (!is_string($stored)) {
            flock($handle, LOCK_UN);
            fclose($handle);
            throw new RuntimeException('Unable to read the private MFA encryption key.');
        }
        if (trim($stored) === '') {
            if ($this->db->value('SELECT 1 FROM user_mfa WHERE totp_secret_enc IS NOT NULL LIMIT 1')) {
                flock($handle, LOCK_UN);
                fclose($handle);
                throw new RuntimeException('The private MFA encryption key is missing. Restore the original mfa.key backup before continuing.');
            }
            $key = random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
            if (!ftruncate($handle, 0)) {
                flock($handle, LOCK_UN);
                fclose($handle);
                throw new RuntimeException('Unable to initialize the private MFA encryption key.');
            }
            rewind($handle);
            $written = fwrite($handle, base64_encode($key));
            fflush($handle);
            if ($written !== strlen(base64_encode($key))) {
                flock($handle, LOCK_UN);
                fclose($handle);
                throw new RuntimeException('Unable to write the private MFA encryption key.');
            }
        } else {
            $key = base64_decode(trim($stored), true);
        }
        flock($handle, LOCK_UN);
        fclose($handle);
        if (!is_string($key) || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new RuntimeException('The private MFA encryption key is unavailable or invalid.');
        }
        return $key;
    }

    private function encrypt(string $value): string
    {
        if (!function_exists('sodium_crypto_secretbox')) {
            throw new RuntimeException('PHP Sodium is required to protect authenticator secrets.');
        }
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return base64_encode($nonce . sodium_crypto_secretbox($value, $nonce, $this->encryptionKey()));
    }

    private function decrypt(string $value): string
    {
        if (!function_exists('sodium_crypto_secretbox_open')) {
            throw new RuntimeException('PHP Sodium is required to protect authenticator secrets.');
        }
        $raw = base64_decode($value, true);
        if (!is_string($raw) || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new RuntimeException('Stored authenticator secret is invalid.');
        }
        $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, $this->encryptionKey());
        if (!is_string($plain)) {
            throw new RuntimeException('Authenticator secret could not be decrypted. Check the private MFA key backup.');
        }
        return $plain;
    }
}
