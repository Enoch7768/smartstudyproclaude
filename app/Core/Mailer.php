<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Mailer
{
    public function send(string $to, string $subject, string $body): bool
    {
        $from = (string) config('app.mail.from');
        $driver = (string) config('app.mail.driver', 'log');
        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $subject)) {
            return false;
        }
        try {
            if ($driver === 'mail') {
                $headers = 'From: ' . config('app.name') . ' <' . $from . ">\r\nContent-Type: text/plain; charset=UTF-8\r\nMIME-Version: 1.0";
                return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
            }
            $dir = (string) config('storage.path') . '/mail';
            if (!is_dir($dir)) {
                mkdir($dir, 0750, true);
            }
            $file = $dir . '/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.txt';
            file_put_contents($file, "To: {$to}\nFrom: {$from}\nSubject: {$subject}\n\n{$body}\n");
            return true;
        } catch (Throwable $e) {
            Logger::warning('mail.failed', 'Mail delivery failed', ['driver' => $driver, 'error' => $e->getMessage()]);
            return false;
        }
    }
}
