<?php

declare(strict_types=1);

namespace App\Integrations;

use RuntimeException;

final class HttpClient
{
    public static function request(string $method, string $url, array $headers = [], ?string $body = null, int $timeout = 20, ?string $basicAuth = null): array
    {
        if (!filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
            throw new RuntimeException('Outbound HTTPS integrations require allow_url_fopen=On in the PHP configuration.');
        }
        $parts = parse_url($url);
        if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            throw new RuntimeException('External requests must use a valid HTTPS URL.');
        }
        $method = strtoupper($method);
        if (!preg_match('/^[A-Z]{3,10}$/', $method) || $timeout < 1 || $timeout > 120) {
            throw new RuntimeException('External request options are invalid.');
        }
        $lines = [];
        foreach ($headers as $name => $value) {
            if (!is_string($name) || !is_scalar($value) || preg_match('/[\r\n]/', $name . (string) $value)) {
                throw new RuntimeException('External request headers are invalid.');
            }
            $lines[] = $name . ': ' . (string) $value;
        }
        if ($basicAuth !== null) {
            if (str_contains($basicAuth, "\r") || str_contains($basicAuth, "\n")) {
                throw new RuntimeException('External request credentials are invalid.');
            }
            $lines[] = 'Authorization: Basic ' . base64_encode($basicAuth);
        }
        $lines[] = 'Connection: close';
        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $lines),
                'content' => $body ?? '',
                'timeout' => $timeout,
                'ignore_errors' => true,
                'follow_location' => 0,
                'max_redirects' => 0,
                'protocol_version' => 1.1,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
                'peer_name' => (string) $parts['host'],
                'SNI_enabled' => true,
            ],
        ]);
        $response = @file_get_contents($url, false, $context);
        $responseHeaders = $http_response_header ?? [];
        if ($response === false) {
            $error = error_get_last();
            throw new RuntimeException('Request timed out or failed: ' . (string) ($error['message'] ?? 'HTTPS request failed.'));
        }
        $status = 0;
        foreach ($responseHeaders as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $line, $match)) {
                $status = (int) $match[1];
            }
        }
        if ($status === 0) {
            throw new RuntimeException('The remote service returned an invalid HTTP response.');
        }
        return ['status' => $status, 'body' => $response, 'json' => json_decode($response, true)];
    }
}
