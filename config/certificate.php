<?php

$publicKeys = json_decode((string) env('CERTIFICATE_SIGNING_PUBLIC_KEYS', '{}'), true);

return [
    'key_id' => (string) env('CERTIFICATE_SIGNING_KEY_ID', ''),
    'secret_key' => (string) env('CERTIFICATE_SIGNING_SECRET_KEY', ''),
    'public_keys' => is_array($publicKeys) ? $publicKeys : [],
];
