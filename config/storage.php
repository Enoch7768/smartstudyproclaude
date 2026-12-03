<?php

$path = (string) env('STORAGE_PATH', 'storage');
if (!preg_match('#^(/|[A-Za-z]:[\\\\/])#', $path)) {
    $path = BASE_PATH . '/' . $path;
}

return [
    'path' => rtrim($path, '/\\'),
    'max_upload_bytes' => 50 * 1024 * 1024,
    'allowed' => [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
        'mp4' => ['video/mp4'],
        'mp3' => ['audio/mpeg'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
        'txt' => ['text/plain'],
        'zip' => ['application/zip', 'application/x-zip-compressed', 'application/octet-stream'],
    ],
    'categories' => [
        'jpg' => 'images', 'jpeg' => 'images', 'png' => 'images', 'webp' => 'images',
        'pdf' => 'documents', 'docx' => 'documents', 'xlsx' => 'documents', 'pptx' => 'documents', 'txt' => 'documents', 'zip' => 'documents',
        'mp4' => 'videos', 'mp3' => 'audio',
    ],
];
