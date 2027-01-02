<?php

use App\Core\Response;
use App\Services\EncryptedMediaStorage;
use App\Services\MediaService;

T::group('Authenticated chunked media encryption');
T::fresh();
$mediaOwnerId = make_user('media-encryption@example.com', 'Media Encryption Student');
$source = T::$tmp . '/encryption-source.txt';
$payload = str_repeat('SmartStudyPro private media integrity test. ', 40000);
file_put_contents($source, $payload);
$media = (new MediaService())->storeFromPath($source, 'private-notes.txt', 'private', $mediaOwnerId);
$path = (new MediaService())->path($media);
$crypto = new EncryptedMediaStorage();
T::ok($crypto->isEncrypted($path), 'new media is encrypted before it reaches persistent storage');
T::ok(file_get_contents($path) !== $payload, 'persistent media bytes do not contain plaintext content');
T::eq($crypto->plaintextSize($path), strlen($payload), 'encrypted header preserves original plaintext size');

$start = 1048570;
$end = 1048590;
$out = tmpfile();
$crypto->streamRange($path, $start, $end, $out);
rewind($out);
T::eq(stream_get_contents($out), substr($payload, $start, $end - $start + 1), 'range crossing an authenticated chunk boundary decrypts exactly');
fclose($out);

$response = Response::file($path, 'private-notes.txt', 'text/plain', true, Request::make('GET', '/media-test', [], ['Range' => 'bytes=12-80']));
T::eq($response->status, 206, 'encrypted media supports HTTP byte ranges');
T::eq($response->headers['Content-Range'] ?? '', 'bytes 12-80/' . strlen($payload), 'encrypted media reports plaintext range coordinates');

$tampered = T::$tmp . '/tampered-media.bin';
copy($path, $tampered);
$handle = fopen($tampered, 'c+b');
fseek($handle, 52 + 100);
$byte = fread($handle, 1);
fseek($handle, 52 + 100);
fwrite($handle, chr(ord($byte) ^ 1));
fclose($handle);
$integrityRejected = false;
try {
    $sink = tmpfile();
    $crypto->streamRange($tampered, 0, 100, $sink);
    fclose($sink);
} catch (RuntimeException) {
    $integrityRejected = true;
}
T::ok($integrityRejected, 'tampered ciphertext is rejected before corrupted plaintext is emitted');
