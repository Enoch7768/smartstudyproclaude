<?php

T::group('MFA: WebAuthn passkey registration and signature verification');
T::fresh();
$userId = make_user('passkey@example.com', 'Passkey User');
$webAuthn = new App\Services\WebAuthnService(db(), session());
$options = $webAuthn->registrationOptions($userId);
T::eq($options['rp']['id'], 'localhost', 'passkey relying-party ID comes from configured application host');
T::eq($options['authenticatorSelection']['userVerification'], 'required', 'passkey enrollment requires local user verification');
T::eq($options['attestation'], 'none', 'passkey enrollment requests privacy-preserving no-attestation mode');
T::ok(strlen($options['challenge']) >= 40, 'passkey registration uses a random challenge');

$key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
$rsaPrivate = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
$opensslUsable = ($key !== false && $rsaPrivate !== false);
if (!$opensslUsable) {
    echo "  skip  WebAuthn signature verification is unavailable on this build (OpenSSL P-256/RSA key generation returned false).\n";
} else {
$details = openssl_pkey_get_details($key);
T::ok(is_array($details) && isset($details['ec']['x'], $details['ec']['y']), 'test creates a P-256 authenticator key pair');
$coordinateX = str_pad((string) ($details['ec']['x'] ?? ''), 32, "\0", STR_PAD_LEFT);
$coordinateY = str_pad((string) ($details['ec']['y'] ?? ''), 32, "\0", STR_PAD_LEFT);
T::eq(strlen($coordinateX), 32, 'test encodes the P-256 X coordinate at its fixed-width size');
T::eq(strlen($coordinateY), 32, 'test encodes the P-256 Y coordinate at its fixed-width size');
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
        $out = $head($isList ? 4 : 5, $isList ? count($value) : count($value));
        foreach ($value as $key => $item) {
            if (!$isList) $out .= $cbor($key);
            $out .= $cbor($item);
        }
        return $out;
    }
    throw new RuntimeException('Unsupported test CBOR value.');
};
$bytes = static fn (string $value): string => $head(2, strlen($value)) . $value;
$b64 = static fn (string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
$credentialId = random_bytes(32);
$cose = $head(5, 5)
    . $cbor(1) . $cbor(2)
    . $cbor(3) . $cbor(-7)
    . $cbor(-1) . $cbor(1)
    . $cbor(-2) . $bytes($coordinateX)
    . $cbor(-3) . $bytes($coordinateY);
$authData = hash('sha256', 'localhost', true) . chr(0x45) . pack('N', 0) . str_repeat(chr(0), 16)
    . pack('n', strlen($credentialId)) . $credentialId . $cose;
$clientData = json_encode(['type' => 'webauthn.create', 'challenge' => $options['challenge'], 'origin' => 'http://localhost:3000', 'crossOrigin' => false], JSON_THROW_ON_ERROR);
$attestation = $head(5, 3)
    . $cbor('fmt') . $cbor('none')
    . $cbor('authData') . $bytes($authData)
    . $cbor('attStmt') . $head(5, 0);
$webAuthn->finishRegistration($userId, [
    'id' => $b64($credentialId),
    'rawId' => $b64($credentialId),
    'type' => 'public-key',
    'response' => [
        'clientDataJSON' => $b64($clientData),
        'attestationObject' => $b64($attestation),
        'transports' => ['internal'],
    ],
], 'Test device');
$stored = db()->one('SELECT * FROM user_passkeys WHERE user_id = ?', [$userId]);
T::ok($stored !== null, 'valid WebAuthn registration stores a passkey credential');
T::eq($stored['name'], 'Test device', 'passkey receives a safe display label');
T::ok((new App\Services\MfaService(db(), session()))->enabled($userId), 'passkey enrollment enables MFA for the account');

$assertOptions = $webAuthn->assertionOptions($userId);
T::eq(count($assertOptions['allowCredentials']), 1, 'passkey assertion is scoped to credentials owned by the account');
$assertClientData = json_encode(['type' => 'webauthn.get', 'challenge' => $assertOptions['challenge'], 'origin' => 'http://localhost:3000', 'crossOrigin' => false], JSON_THROW_ON_ERROR);
$assertAuthData = hash('sha256', 'localhost', true) . chr(0x05) . pack('N', 1);
$signature = '';
openssl_sign($assertAuthData . hash('sha256', $assertClientData, true), $signature, $key, OPENSSL_ALGO_SHA256);
$assertion = [
    'id' => $b64($credentialId),
    'rawId' => $b64($credentialId),
    'type' => 'public-key',
    'response' => [
        'clientDataJSON' => $b64($assertClientData),
        'authenticatorData' => $b64($assertAuthData),
        'signature' => $b64($signature),
    ],
];
T::ok($webAuthn->finishAssertion($userId, $assertion), 'valid WebAuthn assertion verifies its P-256 signature');
T::eq((int) db()->value('SELECT sign_count FROM user_passkeys WHERE id = ?', [$stored['id']]), 1, 'authenticator signature counter is advanced');
$replayRejected = false;
try {
    $webAuthn->finishAssertion($userId, $assertion);
} catch (Throwable $e) {
    $replayRejected = true;
}
T::ok($replayRejected, 'a consumed WebAuthn challenge cannot be replayed');
$uvOptions = $webAuthn->assertionOptions($userId);
$uvClientData = json_encode(['type' => 'webauthn.get', 'challenge' => $uvOptions['challenge'], 'origin' => 'http://localhost:3000'], JSON_THROW_ON_ERROR);
$uvAuthData = hash('sha256', 'localhost', true) . chr(0x01) . pack('N', 2);
$uvSignature = '';
openssl_sign($uvAuthData . hash('sha256', $uvClientData, true), $uvSignature, $key, OPENSSL_ALGO_SHA256);
$userVerificationRejected = false;
try {
    $webAuthn->finishAssertion($userId, [
        'id' => $b64($credentialId), 'rawId' => $b64($credentialId), 'type' => 'public-key',
        'response' => [
            'clientDataJSON' => $b64($uvClientData),
            'authenticatorData' => $b64($uvAuthData),
            'signature' => $b64($uvSignature),
        ],
    ]);
} catch (RuntimeException) {
    $userVerificationRejected = true;
}
T::ok($userVerificationRejected, 'passkey assertions without local user verification are rejected');

$rsaUserId = make_user('passkey.rsa@example.com', 'RSA Passkey User');
$rsaDetails = openssl_pkey_get_details($rsaPrivate);
$rsaOptions = $webAuthn->registrationOptions($rsaUserId);
$rsaCredentialId = random_bytes(32);
$rsaCose = $head(5, 4)
    . $cbor(1) . $cbor(3)
    . $cbor(3) . $cbor(-257)
    . $cbor(-1) . $bytes($rsaDetails['rsa']['n'])
    . $cbor(-2) . $bytes($rsaDetails['rsa']['e']);
$rsaAuthData = hash('sha256', 'localhost', true) . chr(0x45) . pack('N', 0) . str_repeat(chr(0), 16)
    . pack('n', strlen($rsaCredentialId)) . $rsaCredentialId . $rsaCose;
$rsaClientData = json_encode(['type' => 'webauthn.create', 'challenge' => $rsaOptions['challenge'], 'origin' => 'http://localhost:3000'], JSON_THROW_ON_ERROR);
$rsaAttestation = $head(5, 3)
    . $cbor('fmt') . $cbor('none')
    . $cbor('authData') . $bytes($rsaAuthData)
    . $cbor('attStmt') . $head(5, 0);
$webAuthn->finishRegistration($rsaUserId, [
    'id' => $b64($rsaCredentialId), 'rawId' => $b64($rsaCredentialId), 'type' => 'public-key',
    'response' => ['clientDataJSON' => $b64($rsaClientData), 'attestationObject' => $b64($rsaAttestation)],
], 'RSA security key');
$rsaAssertionOptions = $webAuthn->assertionOptions($rsaUserId);
$rsaAssertionClient = json_encode(['type' => 'webauthn.get', 'challenge' => $rsaAssertionOptions['challenge'], 'origin' => 'http://localhost:3000'], JSON_THROW_ON_ERROR);
$rsaAssertionAuth = hash('sha256', 'localhost', true) . chr(0x05) . pack('N', 1);
$rsaSignature = '';
openssl_sign($rsaAssertionAuth . hash('sha256', $rsaAssertionClient, true), $rsaSignature, $rsaPrivate, OPENSSL_ALGO_SHA256);
T::ok($webAuthn->finishAssertion($rsaUserId, [
    'id' => $b64($rsaCredentialId), 'rawId' => $b64($rsaCredentialId), 'type' => 'public-key',
    'response' => ['clientDataJSON' => $b64($rsaAssertionClient), 'authenticatorData' => $b64($rsaAssertionAuth), 'signature' => $b64($rsaSignature)],
]), 'RS256 passkey/security-key signatures are supported');
}

T::group('MFA: WebAuthn origin and account isolation');
T::fresh();
$ownerId = make_user('passkey.owner@example.com');
$otherId = make_user('passkey.other@example.com');
$webAuthn = new App\Services\WebAuthnService(db(), session());
$opts = $webAuthn->registrationOptions($ownerId);
T::ok($opts['user']['name'] === 'passkey.owner@example.com', 'registration options identify only the requested account');
$wrongOriginRejected = false;
try {
    $webAuthn->finishRegistration($ownerId, [
        'id' => 'AA',
        'rawId' => 'AA',
        'type' => 'public-key',
        'response' => [
            'clientDataJSON' => rtrim(strtr(base64_encode(json_encode(['type' => 'webauthn.create', 'challenge' => $opts['challenge'], 'origin' => 'https://attacker.example'])), '+/', '-_'), '='),
            'attestationObject' => 'AA',
        ],
    ]);
} catch (Throwable $e) {
    $wrongOriginRejected = true;
}
T::ok($wrongOriginRejected, 'passkey registration rejects an origin outside the configured SmartStudyPro origin');
T::eq((int) db()->value('SELECT COUNT(*) FROM user_passkeys WHERE user_id = ?', [$otherId]), 0, 'one account cannot receive another account passkey records');
