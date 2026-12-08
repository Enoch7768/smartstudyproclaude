<?php

declare(strict_types=1);

namespace App\Integrations;

use RuntimeException;

final class GoogleOAuth
{
    public function configured(): bool
    {
        return trim((string) config('integrations.google.client_id')) !== ''
            && trim((string) config('integrations.google.client_secret')) !== '';
    }

    public function authorizationUrl(string $state, string $nonce, string $codeChallenge): string
    {
        if (!$this->configured()) {
            throw new RuntimeException('Google sign-in is not configured.');
        }
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => config('integrations.google.client_id'),
            'redirect_uri' => abs_url('/auth/google/callback'),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function exchange(string $code, string $expectedNonce, string $codeVerifier): array
    {
        if (!$this->configured() || $code === '' || strlen($code) > 4096 || !preg_match('/^[A-Za-z0-9._~-]{43,128}$/', $codeVerifier)) {
            throw new RuntimeException('Google sign-in could not be completed.');
        }
        $response = HttpClient::request(
            'POST',
            'https://oauth2.googleapis.com/token',
            ['Content-Type' => 'application/x-www-form-urlencoded', 'Accept' => 'application/json'],
            http_build_query([
                'code' => $code,
                'client_id' => config('integrations.google.client_id'),
                'client_secret' => config('integrations.google.client_secret'),
                'redirect_uri' => abs_url('/auth/google/callback'),
                'grant_type' => 'authorization_code',
                'code_verifier' => $codeVerifier,
            ], '', '&', PHP_QUERY_RFC3986),
            15
        );
        $token = $response['json']['id_token'] ?? null;
        if ($response['status'] !== 200 || !is_string($token) || $token === '') {
            throw new RuntimeException('Google did not return a valid sign-in response.');
        }
        $parts = explode('.', $token);
        if (count($parts) !== 3 || !$this->verifySignature($parts)) {
            throw new RuntimeException('Google returned an invalid identity token.');
        }
        $header = json_decode(self::decodePart($parts[0]), true);
        if (!is_array($header) || ($header['alg'] ?? '') !== 'RS256') {
            throw new RuntimeException('Google returned an unsupported identity token.');
        }
        $claims = json_decode(self::decodePart($parts[1]), true);
        if (!is_array($claims)) {
            throw new RuntimeException('Google returned invalid identity claims.');
        }
        $now = time();
        $audience = $claims['aud'] ?? null;
        $clientId = (string) config('integrations.google.client_id');
        $validAudience = is_string($audience)
            ? hash_equals($clientId, $audience)
            : (is_array($audience) && in_array($clientId, $audience, true) && hash_equals($clientId, (string) ($claims['azp'] ?? '')));
        $issuer = $claims['iss'] ?? '';
        $email = strtolower(trim((string) ($claims['email'] ?? '')));
        $verified = ($claims['email_verified'] ?? false) === true || ($claims['email_verified'] ?? '') === 'true';
        if (!is_array($claims)
            || !in_array($issuer, ['https://accounts.google.com', 'accounts.google.com'], true)
            || !$validAudience
            || (isset($claims['azp']) && !hash_equals($clientId, (string) $claims['azp']))
            || (int) ($claims['exp'] ?? 0) <= $now
            || (int) ($claims['iat'] ?? 0) > $now + 60
            || (int) ($claims['iat'] ?? 0) < $now - 7200
            || !is_string($claims['nonce'] ?? null)
            || !hash_equals($expectedNonce, $claims['nonce'])
            || trim((string) ($claims['sub'] ?? '')) === ''
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || !$verified) {
            throw new RuntimeException('Google could not verify this account. Please try again.');
        }
        $host = substr(strrchr($email, '@') ?: '', 1);
        $claims['email'] = $email;
        $workspaceDomain = strtolower(trim((string) ($claims['hd'] ?? '')));
        $claims['email_authoritative'] = in_array($host, ['gmail.com', 'googlemail.com'], true) || ($workspaceDomain !== '' && hash_equals($workspaceDomain, $host));
        $claims['name'] = trim((string) ($claims['name'] ?? '')) ?: strstr($email, '@', true);
        return $claims;
    }

    private function verifySignature(array $parts): bool
    {
        $header = json_decode(self::decodePart($parts[0]), true);
        $keyId = is_array($header) ? (string) ($header['kid'] ?? '') : '';
        if ($keyId === '' || ($header['alg'] ?? '') !== 'RS256') {
            return false;
        }
        $response = HttpClient::request('GET', 'https://www.googleapis.com/oauth2/v3/certs', ['Accept' => 'application/json'], null, 10);
        $keys = $response['json']['keys'] ?? [];
        foreach (is_array($keys) ? $keys : [] as $key) {
            if (($key['kid'] ?? '') !== $keyId || ($key['alg'] ?? 'RS256') !== 'RS256'
                || ($key['use'] ?? 'sig') !== 'sig' || ($key['kty'] ?? '') !== 'RSA'
                || empty($key['n']) || empty($key['e'])) {
                continue;
            }
            $rsa = self::derSequence(self::derInteger(self::decodePart((string) $key['n'])) . self::derInteger(self::decodePart((string) $key['e'])));
            $algorithm = hex2bin('300d06092a864886f70d0101010500');
            $subjectPublicKey = self::derSequence($algorithm . "\x03" . self::derLength(strlen($rsa) + 1) . "\x00" . $rsa);
            $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($subjectPublicKey), 64, "\n") . "-----END PUBLIC KEY-----";
            $publicKey = openssl_pkey_get_public($pem);
            if ($publicKey === false) {
                return false;
            }
            $details = openssl_pkey_get_details($publicKey);
            if (!is_array($details) || ($details['type'] ?? null) !== OPENSSL_KEYTYPE_RSA || (int) ($details['bits'] ?? 0) < 2048) {
                return false;
            }
            $signature = self::decodePart($parts[2]);
            return openssl_verify($parts[0] . '.' . $parts[1], $signature, $publicKey, OPENSSL_ALGO_SHA256) === 1;
        }
        return false;
    }

    private static function derInteger(string $value): string
    {
        $value = ltrim($value, "\x00");
        if ($value === '' || (ord($value[0]) & 0x80) !== 0) {
            $value = "\x00" . $value;
        }
        return "\x02" . self::derLength(strlen($value)) . $value;
    }

    private static function derSequence(string $value): string
    {
        return "\x30" . self::derLength(strlen($value)) . $value;
    }

    private static function derLength(int $length): string
    {
        if ($length < 128) {
            return chr($length);
        }
        $encoded = '';
        while ($length > 0) {
            $encoded = chr($length & 255) . $encoded;
            $length >>= 8;
        }
        return chr(128 | strlen($encoded)) . $encoded;
    }

    private static function decodePart(string $value): string
    {
        $decoded = base64_decode(strtr($value, '-_', '+/') . str_repeat('=', (4 - strlen($value) % 4) % 4), true);
        if ($decoded === false || strlen($decoded) > 16384) {
            throw new RuntimeException('Google returned an invalid identity token.');
        }
        return $decoded;
    }
}
