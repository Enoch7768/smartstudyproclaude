<?php

return [
    'name' => env('APP_NAME', 'SmartStudyPro'),
    'env' => env('APP_ENV', 'production'),
    'debug' => env('APP_DEBUG', false) === true,
    'url' => rtrim((string) env('APP_URL', 'http://localhost:3000'), '/'),
    'timezone' => env('APP_TIMEZONE', 'Africa/Kampala'),
    'currency' => strtoupper((string) env('APP_CURRENCY', 'UGX')),
    'admin_email' => env('ADMIN_EMAIL'),
    'developer_emails' => array_values(array_filter(array_map(fn ($e) => strtolower(trim($e)), explode(',', (string) env('DEVELOPER_EMAILS', ''))))),
    'trusted_proxy' => env('TRUSTED_PROXY', false) === true,
    'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXY_IPS', ''))))),
    'session' => [
        'idle_minutes' => (int) env('SESSION_IDLE_MINUTES', 120),
        'absolute_hours' => (int) env('SESSION_ABSOLUTE_HOURS', 12),
    ],
    'footer_offerings' => [
        'Subject tutoring and academic guidance',
        'Homework and assignment support',
        'Science projects and STEM learning',
        'ICT and practical digital skills',
        'Exam preparation and guided learning',
    ],
    'social' => [
        'x' => (string) env('SOCIAL_X', ''),
        'facebook' => (string) env('SOCIAL_FACEBOOK', ''),
        'instagram' => (string) env('SOCIAL_INSTAGRAM', ''),
        'linkedin' => (string) env('SOCIAL_LINKEDIN', ''),
    ],
    'mail' => [
        'driver' => env('MAIL_DRIVER', env('APP_ENV', 'production') === 'production' ? 'smtp' : 'log'),
        'from' => env('MAIL_FROM', 'no-reply@smartstudypro.local'),
        'from_name' => env('MAIL_FROM_NAME', env('APP_NAME', 'SmartStudyPro')),
        'host' => env('MAIL_HOST', 'mail.smtp2go.com'),
        'port' => (int) env('MAIL_PORT', 2525),
        'username' => env('MAIL_USERNAME', ''),
        'password' => env('MAIL_PASSWORD', ''),
        'encryption' => env('MAIL_ENCRYPTION', 'tls'),
        'timeout' => (int) env('MAIL_TIMEOUT', 20),
    ],
];
