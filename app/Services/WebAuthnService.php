<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Session;
use App\Support\Clock;
use RuntimeException;

final class WebAuthnService
{
    public function __construct(private Database $db, private Session $session)
    {
    }

    public function registrationOptions(int $userId): array
    {
        $user = $this->db->one('SELECT id, name, email FROM users WHERE id = ?', [$userId]);
        if (!$user) {
            throw new RuntimeException('Account not found.');
        }
        $challenge = $this->randomChallenge();
        $this->storeChallenge('register', $userId, $challenge);
        $exclude = [];
        foreach ($this->db->all('SELECT credential_id, transports_json FROM user_passkeys WHERE user_id = ?', [$userId]) as $row) {
            $item = ['type' => 'public-key', 'id' => $row['credential_id']];
            $transports = json_decode((string) $row['transports_json'], true);
            if (is_array($transports) && $transports) {
                $item['transports'] = array_values(array_filter($transports, 'is_string'));
            }
            $exclude[] = $item;
        }
        return [
            'challenge' => $challenge,
            'rp' => ['name' => (string) config('app.name', 'SmartStudyPro'), 'id' => $this->rpId()],
            'user' => [
                'id' => $this->base64url(hash('sha256', 'smartstudypro-user:' . $userId, true)),
                'name' => (string) $user['email'],
                'displayName' => (string) $user['name'],
            ],
            'pubKeyCredParams' => [['type' => 'public-key', 'alg' => -7], ['type' => 'public-key', 'alg' => -257]],
            'timeout' => 60000,
            'attestation' => 'none',
            'authenticatorSelection' => [
                'residentKey' => 'preferred',
                'userVerification' => 'required',
            ],
            'excludeCredentials' => $exclude,
        ];
    }

    public function finishRegistration(int $userId, array $credential, string $name = 'Passkey'): void
    {
        $this->assertChallenge('register', $userId);
        $challenge = (string) $this->session->get('webauthn_challenge');
        $this->clearChallenge();
        $id = (string) ($credential['id'] ?? '');
        $rawId = $this->decode((string) ($credential['rawId'] ?? ''));
        $response = $credential['response'] ?? [];
        if (($credential['type'] ?? '') !== 'public-key' || $id === '' || !is_array($response) || !hash_equals($id, $this->base64url($rawId))) {
            throw new RuntimeException('The passkey response is invalid.');
        }
        $clientDataRaw = $this->decode((string) ($response['clientDataJSON'] ?? ''));
        if (strlen($clientDataRaw) > 4096) {
            throw new RuntimeException('The passkey client data is too large.');
        }
        $this->validateClientData($clientDataRaw, 'webauthn.create', $challenge);
        $attestationRaw = $this->decode((string) ($response['attestationObject'] ?? ''));
        if (strlen($attestationRaw) > 32768) {
            throw new RuntimeException('The passkey attestation response is too large.');
        }
        $offset = 0;
        $attestation = $this->cbor($attestationRaw, $offset);
        if (!is_array($attestation) || ($attestation['fmt'] ?? null) !== 'none' || ($attestation['attStmt'] ?? null) !== []) {
            throw new RuntimeException('This authenticator returned an unsupported attestation format.');
        }
        $authData = $attestation['authData'] ?? null;
        if (!is_string($authData) || strlen($authData) < 55) {
            throw new RuntimeException('The authenticator data is incomplete.');
        }
        $this->validateAuthenticatorData($authData, true);
        $credentialLength = unpack('n', substr($authData, 53, 2))[1] ?? 0;
        if ($credentialLength < 1 || $credentialLength > 1024 || strlen($authData) < 55 + $credentialLength) {
            throw new RuntimeException('The passkey credential identifier is invalid.');
        }
        $credentialId = substr($authData, 55, $credentialLength);
        if (!hash_equals($rawId, $credentialId)) {
            throw new RuntimeException('The passkey credential identifier does not match.');
        }
        $keyOffset = 55 + $credentialLength;
        $keyStart = $keyOffset;
        $cose = $this->cbor($authData, $keyOffset);
        $ecKey = is_array($cose) && ($cose[1] ?? null) === 2 && ($cose[3] ?? null) === -7 && ($cose[-1] ?? null) === 1
            && is_string($cose[-2] ?? null) && is_string($cose[-3] ?? null)
            && strlen($cose[-2]) === 32 && strlen($cose[-3]) === 32;
        $exponent = is_string($cose[-2] ?? null) ? ltrim($cose[-2], "\x00") : '';
        $rsaKey = is_array($cose) && ($cose[1] ?? null) === 3 && ($cose[3] ?? null) === -257
            && is_string($cose[-1] ?? null) && strlen($cose[-1]) >= 256 && strlen($cose[-1]) <= 1024
            && is_string($cose[-2] ?? null) && strlen($cose[-2]) >= 1 && strlen($cose[-2]) <= 8
            && $exponent !== '' && $exponent !== "\x01" && $exponent !== "\x02";
        if (!$ecKey && !$rsaKey) {
            throw new RuntimeException('This passkey uses an unsupported public-key algorithm. Use an ES256 or RS256-compatible passkey or security key.');
        }
        $now = Clock::nowUtc();
        $transports = $response['transports'] ?? [];
        if (!is_array($transports)) {
            $transports = [];
        }
        $label = trim(preg_replace('/[^\pL\pN ._-]/u', '', $name) ?? '');
        $label = substr($label !== '' ? $label : 'Passkey', 0, 80);
        $this->db->insert('user_passkeys', [
            'user_id' => $userId,
            'credential_id' => $this->base64url($credentialId),
            'public_key_cose' => $this->base64url(substr($authData, $keyStart, $keyOffset - $keyStart)),
            'sign_count' => unpack('N', substr($authData, 33, 4))[1] ?? 0,
            'transports_json' => json_encode(array_values(array_filter($transports, 'is_string')), JSON_THROW_ON_ERROR),
            'name' => $label,
            'created_at' => $now,
        ]);
    }

    public function assertionOptions(int $userId, string $purpose = 'assert'): array
    {
        $credentials = $this->db->all('SELECT credential_id, transports_json FROM user_passkeys WHERE user_id = ?', [$userId]);
        if (!$credentials) {
            throw new RuntimeException('No passkey is registered for this account.');
        }
        $challenge = $this->randomChallenge();
        $this->storeChallenge($purpose, $userId, $challenge);
        $allow = [];
        foreach ($credentials as $row) {
            $item = ['type' => 'public-key', 'id' => $row['credential_id']];
            $transports = json_decode((string) $row['transports_json'], true);
            if (is_array($transports) && $transports) {
                $item['transports'] = array_values(array_filter($transports, 'is_string'));
            }
            $allow[] = $item;
        }
        return [
            'challenge' => $challenge,
            'rpId' => $this->rpId(),
            'timeout' => 60000,
            'userVerification' => 'required',
            'allowCredentials' => $allow,
        ];
    }

    public function finishAssertion(int $userId, array $credential, string $purpose = 'assert'): bool
    {
        $this->assertChallenge($purpose, $userId);
        $challenge = (string) $this->session->get('webauthn_challenge');
        $this->clearChallenge();
        $id = (string) ($credential['id'] ?? '');
        $rawId = $this->decode((string) ($credential['rawId'] ?? ''));
        $response = $credential['response'] ?? [];
        if (($credential['type'] ?? '') !== 'public-key' || $id === '' || !is_array($response) || !hash_equals($id, $this->base64url($rawId))) {
            return false;
        }
        $row = $this->db->one('SELECT * FROM user_passkeys WHERE user_id = ? AND credential_id = ?', [$userId, $id]);
        if (!$row) {
            return false;
        }
        $clientDataRaw = $this->decode((string) ($response['clientDataJSON'] ?? ''));
        if (strlen($clientDataRaw) > 4096) {
            throw new RuntimeException('The passkey client data is too large.');
        }
        $this->validateClientData($clientDataRaw, 'webauthn.get', $challenge);
        if (isset($response['userHandle']) && is_string($response['userHandle']) && $response['userHandle'] !== '') {
            $expectedHandle = $this->base64url(hash('sha256', 'smartstudypro-user:' . $userId, true));
            if (!hash_equals($expectedHandle, $response['userHandle'])) {
                return false;
            }
        }
        $authData = $this->decode((string) ($response['authenticatorData'] ?? ''));
        if (strlen($authData) < 37 || strlen($authData) > 4096) {
            return false;
        }
        $this->validateAuthenticatorData($authData, false);
        $signature = $this->decode((string) ($response['signature'] ?? ''));
        if ($signature === '' || strlen($signature) > 2048) {
            return false;
        }
        $coseOffset = 0;
        $cose = $this->cbor($this->decode((string) $row['public_key_cose']), $coseOffset);
        $pem = $this->publicKeyPem($cose);
        $signed = $authData . hash('sha256', $clientDataRaw, true);
        if (openssl_verify($signed, $signature, $pem, OPENSSL_ALGO_SHA256) !== 1) {
            return false;
        }
        $newCount = unpack('N', substr($authData, 33, 4))[1] ?? 0;
        $oldCount = (int) $row['sign_count'];
        if ($oldCount > 0 && $newCount <= $oldCount) {
            return false;
        }
        if ($newCount > $oldCount) {
            $updated = $this->db->execute(
                'UPDATE user_passkeys SET sign_count = ?, last_used_at = ? WHERE id = ? AND sign_count = ?',
                [$newCount, Clock::nowUtc(), $row['id'], $oldCount]
            );
            return $updated === 1;
        }
        $this->db->update('user_passkeys', ['last_used_at' => Clock::nowUtc()], 'id = ?', [$row['id']]);
        return true;
    }

    public function remove(int $userId, int $passkeyId): bool
    {
        return $this->db->execute('DELETE FROM user_passkeys WHERE id = ? AND user_id = ?', [$passkeyId, $userId]) === 1;
    }

    private function storeChallenge(string $action, int $userId, string $challenge): void
    {
        $this->session->put('webauthn_action', $action);
        $this->session->put('webauthn_user', $userId);
        $this->session->put('webauthn_challenge', $challenge);
        $this->session->put('webauthn_started_at', time());
    }

    private function assertChallenge(string $action, int $userId): void
    {
        $valid = $this->session->get('webauthn_action') === $action
            && (int) $this->session->get('webauthn_user', 0) === $userId
            && (int) $this->session->get('webauthn_started_at', 0) >= time() - 300
            && is_string($this->session->get('webauthn_challenge'));
        if (!$valid) {
            $this->clearChallenge();
            throw new RuntimeException('The passkey request expired. Please try again.');
        }
    }

    private function clearChallenge(): void
    {
        foreach (['webauthn_action', 'webauthn_user', 'webauthn_challenge', 'webauthn_started_at'] as $key) {
            $this->session->forget($key);
        }
    }

    private function validateClientData(string $raw, string $expectedType, string $challenge): array
    {
        $data = json_decode($raw, true);
        if (!is_array($data) || ($data['type'] ?? null) !== $expectedType
            || !is_string($data['challenge'] ?? null)
            || !hash_equals($challenge, $data['challenge'])
            || ($data['crossOrigin'] ?? false) === true
            || !hash_equals($this->origin(), (string) ($data['origin'] ?? ''))) {
            throw new RuntimeException('The passkey origin or challenge could not be verified.');
        }
        return $data;
    }

    private function validateAuthenticatorData(string $data, bool $registration): void
    {
        $rpHash = substr($data, 0, 32);
        if (!hash_equals(hash('sha256', $this->rpId(), true), $rpHash)) {
            throw new RuntimeException('This passkey belongs to a different website.');
        }
        $flags = ord($data[32]);
        if (($flags & 0x01) === 0 || ($flags & 0x04) === 0 || ($registration && ($flags & 0x40) === 0)) {
            throw new RuntimeException('The authenticator did not confirm user presence and verification.');
        }
    }

    private function publicKeyPem(array $cose): string
    {
        if (($cose[3] ?? null) === -7) {
            return $this->ecPublicKeyPem($cose);
        }
        if (($cose[3] ?? null) === -257) {
            return $this->rsaPublicKeyPem($cose);
        }
        throw new RuntimeException('Unsupported passkey signature algorithm.');
    }

    private function rsaPublicKeyPem(array $cose): string
    {
        if (($cose[1] ?? null) !== 3 || ($cose[3] ?? null) !== -257
            || !is_string($cose[-1] ?? null) || !is_string($cose[-2] ?? null)) {
            throw new RuntimeException('Unsupported RSA passkey public key.');
        }
        $integer = function (string $bytes): string {
            $bytes = ltrim($bytes, "\x00");
            if ($bytes === '') {
                $bytes = "\x00";
            } elseif ((ord($bytes[0]) & 0x80) !== 0) {
                $bytes = "\x00" . $bytes;
            }
            return $this->der(0x02, $bytes);
        };
        $rsa = $this->der(0x30, $integer($cose[-1]) . $integer($cose[-2]));
        $algorithm = $this->der(0x30, $this->oid('2a864886f70d010101') . "\x05\x00");
        $spki = $this->der(0x30, $algorithm . $this->der(0x03, "\x00" . $rsa));
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    private function ecPublicKeyPem(array $cose): string
    {
        if (($cose[1] ?? null) !== 2 || ($cose[3] ?? null) !== -7 || ($cose[-1] ?? null) !== 1
            || !is_string($cose[-2] ?? null) || !is_string($cose[-3] ?? null)) {
            throw new RuntimeException('Unsupported passkey public key.');
        }
        $point = "\x04" . $cose[-2] . $cose[-3];
        $algorithm = $this->der(0x30, $this->oid('2a8648ce3d0201') . $this->oid('2a8648ce3d030107'));
        $bitString = $this->der(0x03, "\x00" . $point);
        $spki = $this->der(0x30, $algorithm . $bitString);
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    private function der(int $tag, string $value): string
    {
        $length = strlen($value);
        if ($length < 128) {
            $encodedLength = chr($length);
        } else {
            $bytes = ltrim(pack('N', $length), "\x00");
            $encodedLength = chr(0x80 | strlen($bytes)) . $bytes;
        }
        return chr($tag) . $encodedLength . $value;
    }

    private function oid(string $hex): string
    {
        return $this->der(0x06, hex2bin($hex) ?: '');
    }

    private function cbor(string $data, int &$offset): mixed
    {
        if (!isset($data[$offset])) {
            throw new RuntimeException('The passkey response contains malformed CBOR.');
        }
        $initial = ord($data[$offset++]);
        $major = $initial >> 5;
        $additional = $initial & 31;
        $length = $this->cborLength($data, $offset, $additional);
        if ($major === 0) {
            return $length;
        }
        if ($major === 1) {
            return -1 - $length;
        }
        if ($major === 2 || $major === 3) {
            if ($length > 1048576 || $offset + $length > strlen($data)) {
                throw new RuntimeException('The passkey response contains an invalid byte string.');
            }
            $value = substr($data, $offset, $length);
            $offset += $length;
            return $major === 2 ? $value : (mb_check_encoding($value, 'UTF-8') ? $value : throw new RuntimeException('Invalid CBOR text.'));
        }
        if ($major === 4) {
            if ($length > 128) {
                throw new RuntimeException('The passkey response contains too many CBOR items.');
            }
            $items = [];
            for ($i = 0; $i < $length; $i++) {
                $items[] = $this->cbor($data, $offset);
            }
            return $items;
        }
        if ($major === 5) {
            if ($length > 128) {
                throw new RuntimeException('The passkey response contains too many CBOR map entries.');
            }
            $items = [];
            for ($i = 0; $i < $length; $i++) {
                $key = $this->cbor($data, $offset);
                $items[$key] = $this->cbor($data, $offset);
            }
            return $items;
        }
        if ($major === 7 && in_array($additional, [20, 21, 22], true)) {
            return $additional === 20 ? false : ($additional === 21 ? true : null);
        }
        throw new RuntimeException('The passkey response uses an unsupported CBOR value.');
    }

    private function cborLength(string $data, int &$offset, int $additional): int
    {
        if ($additional < 24) {
            return $additional;
        }
        $bytes = match ($additional) {
            24 => 1,
            25 => 2,
            26 => 4,
            27 => 8,
            default => throw new RuntimeException('Indefinite-length CBOR is not supported.'),
        };
        if ($offset + $bytes > strlen($data)) {
            throw new RuntimeException('The passkey response contains truncated CBOR.');
        }
        $raw = substr($data, $offset, $bytes);
        $offset += $bytes;
        $value = 0;
        for ($i = 0; $i < $bytes; $i++) {
            if ($value > intdiv(PHP_INT_MAX - ord($raw[$i]), 256)) {
                throw new RuntimeException('The passkey response contains an oversized CBOR value.');
            }
            $value = ($value * 256) + ord($raw[$i]);
        }
        return $value;
    }

    private function rpId(): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            throw new RuntimeException('APP_URL must contain a valid host before passkeys can be used.');
        }
        return strtolower($host);
    }

    private function origin(): string
    {
        $parts = parse_url((string) config('app.url'));
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
        if ($host === '' || !in_array($scheme, ['https', 'http'], true)
            || ($scheme !== 'https' && !in_array($host, ['localhost', '127.0.0.1', '::1'], true))) {
            throw new RuntimeException('Passkeys require HTTPS on the configured APP_URL, except for localhost development.');
        }
        return $scheme . '://' . $host . $port;
    }

    private function randomChallenge(): string
    {
        return $this->base64url(random_bytes(32));
    }

    private function base64url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function decode(string $value): string
    {
        if ($value === '' || strlen($value) > 131072 || !preg_match('/^[A-Za-z0-9_-]+$/', $value)) {
            throw new RuntimeException('The passkey response encoding is invalid.');
        }
        $decoded = base64_decode(strtr($value, '-_', '+/') . str_repeat('=', (4 - strlen($value) % 4) % 4), true);
        if (!is_string($decoded)) {
            throw new RuntimeException('The passkey response encoding is invalid.');
        }
        return $decoded;
    }
}
