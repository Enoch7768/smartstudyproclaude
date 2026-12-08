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

    public function authorizationUrl(string $state, string $nonce): string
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
            'prompt' => 'select_account',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function exchange(string $code, string $expectedNonce): array
    {
        if (!$this->configured() || $code === '' || strlen($code) > 4096) {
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
            ], '', '&', PHP_QUERY_RFC3986),
            15
        );
        $token = $response['json']['id_token'] ?? null;
        if ($response['status'] !== 200 || !is_string($token) || $token === '') {
            throw new RuntimeException('Google did not return a valid sign-in response.');
        }
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new RuntimeException('Google returned an invalid identity token.');
        }
        $claims = json_decode(self::decodePart($parts[1]), true);
        $now = time();
        $audience = $claims['aud'] ?? null;
        $validAudience = is_string($audience)
            ? hash_equals((string) config('integrations.google.client_id'), $audience)
            : (is_array($audience) && in_array((string) config('integrations.google.client_id'), $audience, true));
        $issuer = $claims['iss'] ?? '';
        $email = strtolower(trim((string) ($claims['email'] ?? '')));
        $verified = ($claims['email_verified'] ?? false) === true || ($claims['email_verified'] ?? '') === 'true';
        if (!is_array($claims)
            || !in_array($issuer, ['https://accounts.google.com', 'accounts.google.com'], true)
            || !$validAudience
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
        $claims['email_authoritative'] = $host === 'gmail.com' || trim((string) ($claims['hd'] ?? '')) !== '';
        $claims['name'] = trim((string) ($claims['name'] ?? '')) ?: strstr($email, '@', true);
        return $claims;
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
