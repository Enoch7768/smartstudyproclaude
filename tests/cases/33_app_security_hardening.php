<?php

declare(strict_types=1);

use App\Core\Env;
use App\Core\Request;
use App\Core\Response;

T::group('Security hardening: trusted proxy IP extraction');
T::fresh();
Env::set('TRUSTED_PROXY', 'true');
App\Core\Config::flush();
$spoofed = Request::make('GET', '/', [], ['X-Forwarded-For' => '198.51.100.99, 203.0.113.10'], [], '10.0.0.2');
T::eq($spoofed->ip(), '203.0.113.10', 'trusted proxy uses the rightmost proxy-appended IP instead of client-spoofed leftmost header');
$invalidProxyIp = Request::make('GET', '/', [], ['X-Forwarded-For' => 'not-an-ip, <bad>'], [], '10.0.0.2');
T::eq($invalidProxyIp->ip(), '10.0.0.2', 'invalid X-Forwarded-For values fall back to REMOTE_ADDR');
Env::set('TRUSTED_PROXY', 'false');
App\Core\Config::flush();
$untrusted = Request::make('GET', '/', [], ['X-Forwarded-For' => '203.0.113.10'], [], '192.0.2.5');
T::eq($untrusted->ip(), '192.0.2.5', 'untrusted X-Forwarded-For header is ignored when TRUSTED_PROXY is off');

T::group('Security hardening: response header CRLF / control-byte protection');
$rejectedRedirect = false;
try {
    Response::redirect("/login\r\nSet-Cookie: evil=1");
} catch (\InvalidArgumentException) {
    $rejectedRedirect = true;
}
T::ok($rejectedRedirect, 'Response::redirect rejects CRLF header injection attempts');
$rejectedHeader = false;
try {
    Response::text('ok')->header('X-Test', "bad\nvalue");
} catch (\InvalidArgumentException) {
    $rejectedHeader = true;
}
T::ok($rejectedHeader, 'Response::header rejects newline characters');

T::group('Security hardening: weak RSA WebAuthn key rejection');
T::fresh();
$weakUserId = make_user('weakrsa@example.com', 'Weak RSA User');
$webAuthn = new App\Services\WebAuthnService(db(), session());
$options = $webAuthn->registrationOptions($weakUserId);
$head = static function (int $major, int $length): string {
    if ($length < 24) return chr(($major << 5) | $length);
    if ($length < 256) return chr(($major << 5) | 24) . chr($length);
    if ($length < 65536) return chr(($major << 5) | 25) . pack('n', $length);
    return chr(($major << 5) | 26) . pack('N', $length);
};
$cbor = null;
$cbor = static function (mixed $value) use (&$cbor, $head): string {
    if (is_int($value)) return $value >= 0 ? $head(0, $value) : $head(1, -1 - $value);
    if (is_string($value)) return $head(3, strlen($value)) . $value;
    if (is_array($value)) {
        $isList = array_is_list($value);
        $out = $head($isList ? 4 : 5, count($value));
        foreach ($value as $k => $v) {
            if (!$isList) $out .= $cbor($k);
            $out .= $cbor($v);
        }
        return $out;
    }
    throw new RuntimeException('Unsupported test CBOR');
};
$bytes = static fn (string $v): string => $head(2, strlen($v)) . $v;
$b64 = static fn (string $v): string => rtrim(strtr(base64_encode($v), '+/', '-_'), '=');
$credId = random_bytes(32);
$weakModulus = "\x80" . str_repeat("\x01", 255);
$weakCose = $head(5, 4) . $cbor(1) . $cbor(3) . $cbor(3) . $cbor(-257) . $cbor(-1) . $bytes($weakModulus) . $cbor(-2) . $bytes("\x01");
$authData = hash('sha256', 'localhost', true) . chr(0x45) . pack('N', 0) . str_repeat("\x00", 16) . pack('n', strlen($credId)) . $credId . $weakCose;
$clientData = json_encode(['type' => 'webauthn.create', 'challenge' => $options['challenge'], 'origin' => 'http://localhost:3000', 'crossOrigin' => false], JSON_THROW_ON_ERROR);
$attestation = $head(5, 3) . $cbor('fmt') . $cbor('none') . $cbor('authData') . $bytes($authData) . $cbor('attStmt') . $head(5, 0);
$weakRejected = false;
try {
    $webAuthn->finishRegistration($weakUserId, [
        'id' => $b64($credId),
        'rawId' => $b64($credId),
        'type' => 'public-key',
        'response' => ['clientDataJSON' => $b64($clientData), 'attestationObject' => $b64($attestation)],
    ], 'Weak key');
} catch (RuntimeException) {
    $weakRejected = true;
}
T::ok($weakRejected, 'WebAuthn rejects degenerate RSA public exponent e=1');

T::group('Security hardening: gitignore, Apache access rules, and AI markdown link safety');
$gitignore = (string) file_get_contents(BASE_PATH . '/.gitignore');
T::contains($gitignore, 'storage/mfa.key', '.gitignore excludes storage/mfa.key from commits');
$rootHtaccess = (string) file_get_contents(BASE_PATH . '/.htaccess');
T::contains($rootHtaccess, 'audit|', 'root .htaccess blocks the audit directory');
T::contains($rootHtaccess, 'RewriteRule ^\\.', 'root .htaccess blocks dotfiles and dot-directories');
$aiJs = (string) file_get_contents(BASE_PATH . '/public/assets/js/ai.js');
T::contains($aiJs, '%5c', 'AI markdown renderer rejects backslash and %5c links');
