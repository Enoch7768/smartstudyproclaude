<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;
use Throwable;

final class Mailer
{
    public function send(string $to, string $subject, string $body, ?string $html = null): bool
    {
        $driver = strtolower((string) config('app.mail.driver', 'log'));
        $from = (string) config('app.mail.from');
        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($from, FILTER_VALIDATE_EMAIL)
            || preg_match('/[\r\n]/', $subject) || preg_match('/[\r\n]/', $to)) {
            return false;
        }
        $html ??= EmailTemplate::basic($subject, $body);
        try {
            if ($driver === 'smtp') {
                return $this->sendSmtp($to, $subject, $body, $html);
            }
            if ($driver === 'mail') {
                $boundary = 'ssp_' . bin2hex(random_bytes(12));
                $headers = 'From: ' . $this->fromHeader() . "\r\nMIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"" . $boundary . "\"";
                return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $this->mimeBody($body, $html, $boundary), $headers);
            }
            if ($driver !== 'log') {
                throw new RuntimeException('Unsupported mail driver.');
            }
            $dir = (string) config('storage.path') . '/mail';
            if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
                throw new RuntimeException('Mail log directory could not be created.');
            }
            $file = $dir . '/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.txt';
            return file_put_contents($file, "To: {$to}\nFrom: {$from}\nSubject: {$subject}\n\n{$body}\n\n--- HTML VERSION ---\n{$html}\n", LOCK_EX) !== false;
        } catch (Throwable $e) {
            Logger::warning('mail.failed', 'Mail delivery failed', ['driver' => $driver, 'error' => $e->getMessage()]);
            return false;
        }
    }

    private function sendSmtp(string $to, string $subject, string $body, string $html): bool
    {
        $host = trim((string) config('app.mail.host', ''));
        $port = (int) config('app.mail.port', 587);
        $encryption = strtolower((string) config('app.mail.encryption', 'tls'));
        $username = (string) config('app.mail.username', '');
        $password = (string) config('app.mail.password', '');
        $timeout = max(5, min(60, (int) config('app.mail.timeout', 20)));
        if ($host === '' || preg_match('/[\r\n]/', $host) || $port < 1 || $port > 65535
            || !in_array($encryption, ['tls', 'ssl', 'none'], true) || (($username === '') !== ($password === ''))) {
            throw new RuntimeException('SMTP configuration is incomplete or invalid.');
        }
        $target = ($encryption === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
        $socket = @stream_socket_client($target, $errorCode, $errorMessage, $timeout, STREAM_CLIENT_CONNECT);
        if (!is_resource($socket)) {
            throw new RuntimeException('SMTP connection failed (' . $errorCode . '): ' . $errorMessage);
        }
        stream_set_timeout($socket, $timeout);
        try {
            $this->expect($socket, [220]);
            $this->command($socket, 'EHLO ' . $this->clientName(), [250]);
            if ($encryption === 'tls') {
                $this->command($socket, 'STARTTLS', [220]);
                $crypto = stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if ($crypto !== true) {
                    throw new RuntimeException('SMTP TLS negotiation failed.');
                }
                $this->command($socket, 'EHLO ' . $this->clientName(), [250]);
            }
            if ($username !== '') {
                $this->command($socket, 'AUTH LOGIN', [334]);
                $this->command($socket, base64_encode($username), [334]);
                $this->command($socket, base64_encode($password), [235]);
            }
            $from = (string) config('app.mail.from');
            $this->command($socket, 'MAIL FROM:<' . $from . '>', [250]);
            $this->command($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
            $this->command($socket, 'DATA', [354]);
            $headers = [
                'Date: ' . date(DATE_RFC2822),
                'From: ' . $this->fromHeader(),
                'To: <' . $to . '>',
                'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
                'MIME-Version: 1.0',
                'Content-Type: multipart/alternative; boundary="ssp_' . ($boundary = bin2hex(random_bytes(12))) . '"',
            ];
            $message = implode("\r\n", $headers) . "\r\n\r\n" . $this->mimeBody($body, $html, "ssp_" . $boundary);
            $message = preg_replace('/^\./m', '..', $message) ?? $message;
            $message = $this->normalizeCrlf($message);
            $message = preg_replace('/^\\./m', '..', $message) ?? $message;
            $this->write($socket, $message . "\r\n.\r\n");
            $this->expect($socket, [250]);
            $this->command($socket, 'QUIT', [221]);
            return true;
        } finally {
            fclose($socket);
        }
    }

    private function mimeBody(string $text, string $html, string $boundary): string
    {
        return '--' . $boundary . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n"
            . str_replace(["\r\n", "\r"], "\n", $text) . "\r\n--" . $boundary
            . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html)) . '--' . $boundary . "--\r\n";
    }

    private function normalizeCrlf(string $message): string
    {
        return preg_replace("/\\r\\n|\\r|\\n/", "\\r\\n", $message) ?? $message;
    }

    private function command($socket, string $command, array $expected): string
    {
        $this->write($socket, $command . "\r\n");
        return $this->expect($socket, $expected);
    }

    private function write($socket, string $data): void
    {
        $length = strlen($data);
        $written = 0;
        while ($written < $length) {
            $result = fwrite($socket, substr($data, $written));
            if ($result === false || $result === 0) {
                throw new RuntimeException('SMTP connection closed while sending data.');
            }
            $written += $result;
        }
    }

    private function expect($socket, array $expected): string
    {
        $response = '';
        do {
            $line = fgets($socket, 515);
            if ($line === false) {
                $meta = stream_get_meta_data($socket);
                throw new RuntimeException(!empty($meta['timed_out']) ? 'SMTP server timed out.' : 'SMTP server closed the connection.');
            }
            $response .= $line;
        } while (isset($line[3]) && $line[3] === '-');
        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $expected, true)) {
            throw new RuntimeException('SMTP server rejected a command: ' . trim($response));
        }
        return $response;
    }

    private function fromHeader(): string
    {
        $name = trim((string) config('app.mail.from_name', config('app.name', 'SmartStudyPro')));
        $name = str_replace(["\r", "\n", '"', '\\'], ['', '', '\\"', '\\\\'], $name);
        return '"' . $name . '" <' . (string) config('app.mail.from') . '>';
    }

    private function clientName(): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);
        return is_string($host) && preg_match('/^[a-z0-9.-]+$/i', $host) ? $host : 'localhost';
    }
}
