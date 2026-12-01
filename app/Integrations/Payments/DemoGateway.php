<?php

declare(strict_types=1);

namespace App\Integrations\Payments;

use App\Support\Money;

final class DemoGateway implements PaymentGatewayInterface
{
    public function name(): string
    {
        return 'demo';
    }

    public function label(): string
    {
        return 'Demo payment (development only)';
    }

    public function configured(): bool
    {
        return config('app.env') !== 'production' && config('payments.demo_enabled') === true;
    }

    public function supportsCurrency(string $currency): bool
    {
        return true;
    }

    private function dir(): string
    {
        $dir = (string) config('storage.path') . '/demo-payments';
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        return $dir;
    }

    public function initialize(array $payment): array
    {
        if (!$this->configured()) {
            throw new \RuntimeException('Demo payments are disabled.');
        }
        $reference = 'demo_' . bin2hex(random_bytes(8));
        file_put_contents($this->dir() . '/' . $reference . '.json', json_encode([
            'status' => 'pending',
            'amount_minor' => $payment['amount_minor'],
            'currency' => $payment['currency'],
        ]));
        return ['redirect_url' => '/payments/demo/' . $reference, 'provider_reference' => $reference];
    }

    public function resolve(string $reference, string $outcome): bool
    {
        $file = $this->safeFile($reference);
        if ($file === null || !is_file($file) || !in_array($outcome, ['successful', 'failed', 'cancelled'], true)) {
            return false;
        }
        $data = json_decode((string) file_get_contents($file), true);
        $data['status'] = $outcome;
        $data['transaction_reference'] = 'DEMO-' . strtoupper(bin2hex(random_bytes(4)));
        file_put_contents($file, json_encode($data));
        return true;
    }

    public function describe(string $reference): ?array
    {
        $file = $this->safeFile($reference);
        return $file && is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
    }

    private function safeFile(string $reference): ?string
    {
        return preg_match('/^demo_[a-f0-9]{16}$/', $reference) ? $this->dir() . '/' . $reference . '.json' : null;
    }

    public function verify(string $reference): array
    {
        if (!$this->configured()) {
            return ['status' => 'failed', 'reason' => 'Demo payments are disabled.'];
        }
        $data = $this->describe($reference);
        if ($data === null) {
            return ['status' => 'failed', 'reason' => 'Unknown reference.'];
        }
        return [
            'status' => $data['status'],
            'amount_minor' => (int) $data['amount_minor'],
            'currency' => $data['currency'],
            'transaction_reference' => $data['transaction_reference'] ?? null,
        ];
    }

    public function processWebhook(array $headers, string $body): array
    {
        return ['valid' => false];
    }
}
