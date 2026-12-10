<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap/installer.php';

T::group('Installer environment configuration: allowlisted and safely serialized');
$input = implode("\n", [
    '# provider credentials',
    'APP_ENV=production',
    'APP_DEBUG=false',
    'MAIL_DRIVER=smtp',
    'MAIL_USERNAME="mailer@example.com"',
    'MAIL_PASSWORD="a secret with spaces # and \\"quotes\\" and \\\\slashes"',
    'DPO_MODE=sandbox',
    'GROQ_API_KEY=',
    'CERTIFICATE_SIGNING_PUBLIC_KEYS={}',
]);
$parsed = ssp_install_parse_env($input);
T::eq($parsed['MAIL_DRIVER'], 'smtp', 'supported provider settings are accepted');
T::eq($parsed['MAIL_USERNAME'], 'mailer@example.com', 'quoted values are decoded');
T::eq($parsed['DPO_MODE'], 'sandbox', 'DPO payment mode can be configured');
T::eq($parsed['GROQ_API_KEY'], '', 'blank optional integration secrets are accepted');
$serialized = ssp_install_env_contents($parsed);
T::eq(ssp_install_parse_env($serialized), $parsed, 'environment values round-trip without losing secret characters');

$unknownRejected = false;
try {
    ssp_install_parse_env("APP_DEBUG=false\nUNSUPPORTED_SETTING=1");
} catch (InvalidArgumentException) {
    $unknownRejected = true;
}
T::ok($unknownRejected, 'unknown environment keys are rejected');

$paypalRejected = false;
try {
    ssp_install_parse_env("PAYPAL_MODE=sandbox");
} catch (InvalidArgumentException) {
    $paypalRejected = true;
}
T::ok($paypalRejected, 'retired PayPal environment keys are rejected');

$duplicateRejected = false;
try {
    ssp_install_parse_env("APP_DEBUG=false\nAPP_DEBUG=true");
} catch (InvalidArgumentException) {
    $duplicateRejected = true;
}
T::ok($duplicateRejected, 'duplicate environment keys are rejected');

$malformedRejected = false;
try {
    ssp_install_parse_env("APP_DEBUG=false\nnot-an-env-entry");
} catch (InvalidArgumentException) {
    $malformedRejected = true;
}
T::ok($malformedRejected, 'malformed environment lines are rejected');

$controlRejected = false;
try {
    ssp_install_parse_env("MAIL_PASSWORD=bad\x01value");
} catch (InvalidArgumentException) {
    $controlRejected = true;
}
T::ok($controlRejected, 'control characters in secrets are rejected');

T::group('Installer environment configuration: runtime parsing');
$runtimeSecret = 'smtp password with "quotes" and \\slashes';
$runtimeEnv = tempnam(sys_get_temp_dir(), 'ssp-env-test-');
file_put_contents($runtimeEnv, ssp_install_env_contents(['MAIL_PASSWORD' => $runtimeSecret]));
\App\Core\Env::reset();
\App\Core\Env::load($runtimeEnv);
T::eq(\App\Core\Env::get('MAIL_PASSWORD'), $runtimeSecret, 'runtime environment loader preserves quoted provider secrets');
\App\Core\Env::reset();
@unlink($runtimeEnv);
