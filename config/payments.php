<?php

$production = env('APP_ENV', 'production') === 'production';

return [
    'demo_enabled' => !$production && env('DEMO_PAYMENTS_ALLOWED', false) === true,
    'dpo' => [
        'mode' => env('DPO_MODE', 'sandbox'),
        'company_token' => env('DPO_COMPANY_TOKEN'),
        'service_type' => env('DPO_SERVICE_TYPE'),
        'currencies' => array_values(array_filter(array_map('trim', explode(',', strtoupper((string) env('DPO_CURRENCIES', 'UGX,USD')))))),
    ],
];
