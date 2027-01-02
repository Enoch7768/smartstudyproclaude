<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Random-access authenticated media container.
 *
 * Each 1 MiB plaintext block is independently sealed with XChaCha20-Poly1305,
 * allowing authenticated byte-range reads without decrypting the complete file.
 * Master keys are supplied by the deployment environment, never stored beside media.
 */
final class EncryptedMediaStorage
{
    private const MAGIC = "SSPMED01";
    private const HEADER_BYTES = 52;
    private const CHUNK_BYTES = 1048576;
    private array $keys;
    private string $activeKeyId;

    public function __construct()
    {
        if (!extension_loaded('sodium')) {
            throw new RuntimeException('Secure media encryption requires the PHP Sodium extension.');
        }
        $config = (array) config('storage.encryption', []);
        $this->activeKeyId = (string) ($config['active_key_id'] ?? '');
        $encoded = (array) ($config['keys'] ?? []);
        $this->keys = [];
        foreach ($encoded as $id => $value) {
            if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{1,16}$/D', $id) || !is_string($value)) {
                throw new RuntimeException('Media encryption key configuration is invalid.');
            }
            $key = base64_decode($value, true);
            if (!is_string($key) || strlen($key) !== SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES) {
                throw new RuntimeException('A configured media encryption key is invalid.');
            }
            $this->keys[$id] = $key;
        }
        if ($this->activeKeyId === '' || !isset($this->keys[$this->activeKeyId])) {
            throw new RuntimeException('Media encryption is not configured. Set MEDIA_ENCRYPTION_ACTIVE_KEY_ID and MEDIA_ENCRYPTION_KEYS before enabling encrypted media.');
        }
    }

    public function isEncrypted(string $path): bool
    {
        $h = @fopen($path, 'rb');
        if (!$h) return false;
        try { return fread($h, strlen(self::MAGIC)) === self::MAGIC; }
        finally { fclose($h); }
    }

    public function encryptFile(string $source, string $destination): void
    {
        $input = @fopen($source, 'rb');
        if (!$input) throw new RuntimeException('Media source could not be opened.');
        $size = filesize($source);
        if (!is_int($size) || $size < 0) { fclose($input); throw new RuntimeException('Media source size is invalid.'); }
        $output = @fopen($destination, 'xb');
        if (!$output) { fclose($input); throw new RuntimeException('Encrypted media destination could not be created.'); }
        @chmod($destination, 0600);
        $noncePrefix = random_bytes(16);
        $keyId = $this->activeKeyId;
        $keyTag = substr(hash('sha256', $keyId, true), 0, 16);
        $header = self::MAGIC . pack('N2', intdiv($size, 4294967296), $size % 4294967296) . pack('N', self::CHUNK_BYTES) . $noncePrefix . str_pad($keyTag, 16, "\0");
        try {
            if (fwrite($output, $header) !== self::HEADER_BYTES) throw new RuntimeException('Encrypted media header could not be written.');
            $index = 0;
            $offset = 0;
            while ($offset < $size) {
                $expected = min(self::CHUNK_BYTES, $size - $offset);
                $plain = '';
                while (strlen($plain) < $expected) {
                    $part = fread($input, $expected - strlen($plain));
                    if ($part === false || $part === '') throw new RuntimeException('Media source ended unexpectedly during encryption.');
                    $plain .= $part;
                }
                $nonce = $noncePrefix . pack('N2', intdiv($index, 4294967296), $index % 4294967296);
                $aad = $header . pack('N2', intdiv($index, 4294967296), $index % 4294967296) . pack('N', $expected);
                $sealed = sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($plain, $aad, $nonce, $this->keys[$keyId]);
                if (fwrite($output, $sealed) !== strlen($sealed)) throw new RuntimeException('Encrypted media block could not be written.');
                sodium_memzero($plain);
                $offset += $expected;
                $index++;
            }
            if (!fflush($output)) throw new RuntimeException('Encrypted media could not be flushed.');
        } catch (\Throwable $e) {
            fclose($input); fclose($output); @unlink($destination); throw $e;
        }
        fclose($input); fclose($output);
    }

    public function plaintextSize(string $path): int
    {
        [$header, $size] = $this->readHeader($path);
        return $size;
    }

    /** Writes only the requested authenticated plaintext range to the supplied stream. */
    public function streamRange(string $path, int $start, int $end, $output, bool $live = false): void
    {
        [$header, $size, $key, $noncePrefix] = $this->readHeader($path);
        if ($start < 0 || $end < $start || $end >= $size) throw new RuntimeException('Requested media range is invalid.');
        $first = intdiv($start, self::CHUNK_BYTES);
        $last = intdiv($end, self::CHUNK_BYTES);
        $input = @fopen($path, 'rb');
        if (!$input) throw new RuntimeException('Encrypted media could not be opened.');
        try {
            for ($index = $first; $index <= $last; $index++) {
                $plainOffset = $index * self::CHUNK_BYTES;
                $plainLength = min(self::CHUNK_BYTES, $size - $plainOffset);
                $cipherOffset = self::HEADER_BYTES + ($index * (self::CHUNK_BYTES + SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_ABYTES));
                if (fseek($input, $cipherOffset) !== 0) throw new RuntimeException('Encrypted media block is unavailable.');
                $sealed = '';
                $needed = $plainLength + SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_ABYTES;
                while (strlen($sealed) < $needed && !feof($input)) {
                    $part = fread($input, $needed - strlen($sealed));
                    if ($part === false || $part === '') break;
                    $sealed .= $part;
                }
                if (strlen($sealed) !== $needed) throw new RuntimeException('Encrypted media block is truncated.');
                $nonce = $noncePrefix . pack('N2', intdiv($index, 4294967296), $index % 4294967296);
                $aad = $header . pack('N2', intdiv($index, 4294967296), $index % 4294967296) . pack('N', $plainLength);
                $plain = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt($sealed, $aad, $nonce, $key);
                if (!is_string($plain) || strlen($plain) !== $plainLength) throw new RuntimeException('Encrypted media integrity verification failed.');
                $from = max($start, $plainOffset) - $plainOffset;
                $to = min($end + 1, $plainOffset + $plainLength) - $plainOffset;
                $slice = substr($plain, $from, $to - $from);
                if (fwrite($output, $slice) !== strlen($slice)) throw new RuntimeException('Media stream output failed.');
                sodium_memzero($plain);
                if ($live) {
                    flush();
                    if (connection_aborted()) break;
                }
            }
        } finally { fclose($input); }
    }

    private function readHeader(string $path): array
    {
        $h = @fopen($path, 'rb');
        if (!$h) throw new RuntimeException('Encrypted media is unavailable.');
        $header = fread($h, self::HEADER_BYTES);
        fclose($h);
        if (!is_string($header) || strlen($header) !== self::HEADER_BYTES || substr($header, 0, 8) !== self::MAGIC) {
            throw new RuntimeException('Media is not in the supported encrypted format.');
        }
        $lengths = unpack('Nhigh/Nlow', substr($header, 8, 8));
        $size = ((int) $lengths['high'] * 4294967296) + (int) $lengths['low'];
        $chunk = unpack('N', substr($header, 16, 4))[1];
        if ($chunk !== self::CHUNK_BYTES || $size < 0) throw new RuntimeException('Encrypted media metadata is invalid.');
        $noncePrefix = substr($header, 20, 16);
        $keyTag = substr($header, 36, 16);
        $key = null;
        foreach ($this->keys as $id => $candidate) {
            if (hash_equals($keyTag, substr(hash('sha256', $id, true), 0, 16))) { $key = $candidate; break; }
        }
        if (!is_string($key)) throw new RuntimeException('The key required to decrypt this media is unavailable.');
        return [$header, $size, $key, $noncePrefix];
    }
}
