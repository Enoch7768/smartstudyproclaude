<?php

declare(strict_types=1);

namespace App\Integrations;

use RuntimeException;

final class HttpClient
{
    public static function request(string $method, string $url, array $headers = [], ?string $body = null, int $timeout = 20, ?string $basicAuth = null): array
    {
        if (!str_starts_with($url, 'https://')) {
            throw new RuntimeException('External requests must use HTTPS.');
        }
        $ch = curl_init($url);
        $formatted = [];
        foreach ($headers as $k => $v) {
            $formatted[] = $k . ': ' . $v;
        }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $formatted,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        if ($basicAuth !== null) {
            curl_setopt($ch, CURLOPT_USERPWD, $basicAuth);
        }
        $response = curl_exec($ch);
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new RuntimeException('Request timed out or failed: ' . $error);
        }
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ['status' => $status, 'body' => (string) $response, 'json' => json_decode((string) $response, true)];
    }
}
