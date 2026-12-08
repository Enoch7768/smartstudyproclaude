<?php

use App\\Core\\Mailer;

T::group('Email transport: MIME line endings and multipart encoding');
$mailer = new Mailer();
$reflection = new ReflectionClass($mailer);
$mimeMethod = $reflection->getMethod('mimeBody');
$normalizeMethod = $reflection->getMethod('normalizeCrlf');
$boundary = 'ssp_test_boundary';
$html = '<!doctype html><html><body><h1>SmartStudyPro</h1></body></html>';
$mime = $mimeMethod->invoke($mailer, "Plain text\nwith mixed\r\nline endings\r", $html, $boundary);
$wire = $normalizeMethod->invoke($mailer, $mime);
T::lacks($wire, "\r\r\n", 'MIME normalization never creates doubled carriage returns');
T::ok(!preg_match('/(?<!\\r)\\n/', $wire), 'SMTP MIME payload contains no bare LF line endings');
T::contains($wire, "Content-Type: text/plain; charset=UTF-8\r\n", 'multipart message includes a UTF-8 plain-text part');
T::contains($wire, "Content-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n", 'multipart message declares its HTML part as base64');
T::ok((bool) preg_match('/Content-Transfer-Encoding: base64\\r\\n\\r\\n(.*?)\\r\\n--' . preg_quote($boundary, '/') . '--/s', $wire, $matches), 'HTML part is terminated by the closing MIME boundary');
$decoded = isset($matches[1]) ? base64_decode(trim($matches[1]), true) : false;
T::eq($decoded, $html, 'HTML part remains valid Base64 and decodes to the original HTML');
T::eq($normalizeMethod->invoke($mailer, "one\r\ntwo\nthree\rfour"), "one\r\ntwo\r\nthree\r\nfour", 'normalization safely handles CRLF, LF and CR input');
