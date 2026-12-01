<?php

declare(strict_types=1);

namespace App\Integrations\Payments;

interface PaymentGatewayInterface
{
    public function name(): string;

    public function label(): string;

    public function configured(): bool;

    public function supportsCurrency(string $currency): bool;

    public function initialize(array $payment): array;

    public function verify(string $reference): array;

    public function processWebhook(array $headers, string $body): array;
}
