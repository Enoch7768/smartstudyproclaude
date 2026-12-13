<?php

declare(strict_types=1);

namespace App\Integrations\Payments;

use App\Integrations\HttpClient;
use App\Support\Money;
use RuntimeException;

final class DpoGateway implements PaymentGatewayInterface
{
    public function name(): string
    {
        return 'dpo';
    }

    public function label(): string
    {
        return 'Card or mobile money (DPO)';
    }

    public function configured(): bool
    {
        return function_exists('simplexml_load_string')
            && (string) config('payments.dpo.company_token') !== ''
            && (string) config('payments.dpo.service_type') !== '';
    }

    public function supportsCurrency(string $currency): bool
    {
        return in_array(strtoupper($currency), (array) config('payments.dpo.currencies', []), true);
    }

    private function call(string $xml): \SimpleXMLElement
    {
        if (!function_exists('simplexml_load_string')) {
            throw new RuntimeException('DPO payments require the PHP SimpleXML extension.');
        }
        $res = HttpClient::request('POST', 'https://secure.3gdirectpay.com/API/v6/', ['Content-Type' => 'application/xml'], $xml);
        if ($res['status'] !== 200) {
            throw new RuntimeException('DPO request failed (HTTP ' . $res['status'] . ').');
        }
        $prev = libxml_use_internal_errors(true);
        $parsed = simplexml_load_string($res['body'], 'SimpleXMLElement', LIBXML_NONET);
        libxml_use_internal_errors($prev);
        if ($parsed === false) {
            throw new RuntimeException('DPO returned an unreadable response.');
        }
        return $parsed;
    }

    public function initialize(array $payment): array
    {
        $x = fn (string $v) => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $xml = '<?xml version="1.0" encoding="utf-8"?><API3G>'
            . '<CompanyToken>' . $x((string) config('payments.dpo.company_token')) . '</CompanyToken><Request>createToken</Request><Transaction>'
            . '<PaymentAmount>' . Money::toDecimal((int) $payment['amount_minor'], $payment['currency']) . '</PaymentAmount>'
            . '<PaymentCurrency>' . $x($payment['currency']) . '</PaymentCurrency>'
            . '<CompanyRef>' . $x($payment['public_id']) . '</CompanyRef>'
            . '<RedirectURL>' . $x(abs_url('/payments/return/' . $payment['public_id'])) . '</RedirectURL>'
            . '<BackURL>' . $x(abs_url('/payments/cancel/' . $payment['public_id'])) . '</BackURL>'
            . '<CompanyRefUnique>1</CompanyRefUnique><PTL>60</PTL><PTLtype>minutes</PTLtype></Transaction><Services><Service>'
            . '<ServiceType>' . $x((string) config('payments.dpo.service_type')) . '</ServiceType>'
            . '<ServiceDescription>' . $x('Order ' . $payment['order_number']) . '</ServiceDescription>'
            . '<ServiceDate>' . gmdate('Y/m/d H:i') . '</ServiceDate></Service></Services></API3G>';
        $r = $this->call($xml);
        if ((string) $r->Result !== '000' || (string) $r->TransToken === '') {
            throw new RuntimeException('DPO could not create the payment: ' . (string) $r->ResultExplanation);
        }
        return ['redirect_url' => 'https://secure.3gdirectpay.com/payv3.php?ID=' . rawurlencode((string) $r->TransToken), 'provider_reference' => (string) $r->TransToken];
    }

    public function verify(string $reference): array
    {
        return $this->verifyRequest('<TransactionToken>' . htmlspecialchars($reference, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</TransactionToken>');
    }

    public function verifyCompanyReference(string $companyReference): array
    {
        return $this->verifyRequest('<CompanyRef>' . htmlspecialchars($companyReference, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</CompanyRef>');
    }

    private function verifyRequest(string $referenceXml): array
    {
        $xml = '<?xml version="1.0" encoding="utf-8"?><API3G><CompanyToken>'
            . htmlspecialchars((string) config('payments.dpo.company_token'), ENT_XML1 | ENT_QUOTES, 'UTF-8')
            . '</CompanyToken><Request>verifyToken</Request>' . $referenceXml . '</API3G>';
        $r = $this->call($xml);
        $code = (string) $r->Result;
        if ($code === '000') {
            $fraud = (string) $r->FraudAlert;
            if (!in_array($fraud, ['000', '001', '003', '005'], true)) {
                return [
                    'status' => 'failed',
                    'reason' => $fraud === '' ? 'DPO fraud assessment was missing.' : 'DPO fraud assessment requires manual review (code ' . $fraud . ').',
                ];
            }
            $currency = strtoupper((string) ($r->TransactionFinalCurrency ?: $r->TransactionCurrency));
            $amount = (string) ($r->TransactionFinalAmount ?: $r->TransactionAmount);
            return [
                'status' => 'successful',
                'amount_minor' => Money::toMinor($amount, $currency),
                'currency' => $currency,
                'transaction_reference' => (string) ($r->TransactionApproval ?: $r->TransactionRef),
                'company_reference' => trim((string) ($r->CompanyRef ?? '')),
            ];
        }
        if (in_array($code, ['001', '003', '005', '007', '900', '002'], true)) {
            return ['status' => 'pending'];
        }
        if ($code === '904') {
            return ['status' => 'cancelled'];
        }
        if (in_array($code, ['901', '903'], true)) {
            return ['status' => 'failed', 'reason' => 'DPO transaction ' . ($code === '901' ? 'was declined.' : 'payment time limit expired.')];
        }
        return ['status' => 'pending'];
    }

    public function processWebhook(array $headers, string $body): array
    {
        if (!function_exists('simplexml_load_string') || $body === '' || strlen($body) > 16384
            || stripos($body, '<!DOCTYPE') !== false || stripos($body, '<!ENTITY') !== false) {
            return ['valid' => false];
        }
        $previous = libxml_use_internal_errors(true);
        $payload = simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if ($payload === false || $payload->getName() !== 'API3G') {
            return ['valid' => false];
        }
        $result = trim((string) ($payload->Result ?? ''));
        $token = trim((string) ($payload->TransactionToken ?? ''));
        $companyReference = trim((string) ($payload->TransactionRef ?? ''));
        if (
            $result !== '000'
            || $token === ''
            || $companyReference === ''
            || strlen($token) > 128
            || strlen($companyReference) > 128
        ) {
            return ['valid' => false];
        }
        return [
            'valid' => true,
            'provider_reference' => $token,
            'company_reference' => $companyReference,
            'event_id' => 'dpo-' . hash('sha256', $companyReference . "\0" . $token),
            'event_type' => 'pushPayments',
        ];
    }
}
