<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$checks = [
    'PHP 8.2+' => version_compare(PHP_VERSION, '8.2.0', '>='),
    'PDO' => extension_loaded('pdo'),
    'PDO SQLite' => extension_loaded('pdo_sqlite') && in_array('sqlite', PDO::getAvailableDrivers(), true),
    'Sodium (Ed25519 certificate signing)' => extension_loaded('sodium') && function_exists('sodium_crypto_sign_keypair'),
    'Fileinfo (secure upload MIME detection)' => extension_loaded('fileinfo'),
    'OpenSSL (secure transport and OAuth)' => extension_loaded('openssl'),
    'mbstring (Unicode-safe text handling)' => extension_loaded('mbstring'),
    'allow_url_fopen (native outbound HTTPS integrations)' => filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN),
];

$ffmpegAvailable = false;
if (function_exists('proc_open')) {
    $binary = (string) (getenv('FFMPEG_BIN') ?: 'ffmpeg');
    $pipes = [];
    $process = @proc_open([$binary, '-hide_banner', '-encoders'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (is_resource($process)) {
        fclose($pipes[0]);
        $encoderOutput = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        $ffmpegAvailable = $exitCode === 0
            && str_contains($encoderOutput, 'libwebp')
            && str_contains($encoderOutput, 'libx264')
            && preg_match('/\\baac\\b/', $encoderOutput) === 1;
    }
}

$optional = [
    'cURL (native HTTPS streams are used instead)' => extension_loaded('curl'),
    'SimpleXML (DPO payments only)' => extension_loaded('simplexml'),
    'iconv (improved slug transliteration)' => extension_loaded('iconv'),
    'Intl (locale-aware formatting)' => extension_loaded('intl'),
    'ZipArchive (not required; uploads are not deep-scanned)' => extension_loaded('zip'),
];

echo "SmartStudyPro hosting compatibility check\n";
echo "PHP " . PHP_VERSION . " on " . PHP_OS_FAMILY . "\n\n";

$failed = [];
foreach ($checks as $label => $ok) {
    printf("[%s] %s\n", $ok ? 'OK' : 'MISSING', $label);
    if (!$ok) {
        $failed[] = $label;
    }
}

echo "\nMedia optimization capability\n";
printf("[%s] FFmpeg with libwebp, libx264 and AAC (required for image/video uploads)\n", $ffmpegAvailable ? "OK" : "MISSING");
echo "\nOther optional capabilities\n";
foreach ($optional as $label => $ok) {
    printf("[%s] %s\n", $ok ? 'OK' : 'OPTIONAL', $label);
}

$drivers = class_exists(PDO::class) ? PDO::getAvailableDrivers() : [];
echo "\nDatabase drivers: " . (implode(', ', $drivers) ?: 'none') . "\n";

if ($failed) {
    echo "\nThis host is missing one or more minimum core runtime requirements.\n";
    echo "Enable the missing PHP extensions in your hosting control panel, then run this check again.\n";
    exit(1);
}

echo "\nThis host meets SmartStudyPro's minimum core runtime requirements.\n";
echo "Certificate signing keys can be generated or verified with: php tools/configure-certificate-keys.php --initial-install\n";
