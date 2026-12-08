<?php

$path = trim((string) env('STORAGE_PATH', 'storage'));
if ($path === '') {
    throw new RuntimeException('STORAGE_PATH must point to a private writable directory.');
}
if (!preg_match('#^(/|[A-Za-z]:[\\\\/])#', $path)) {
    $path = BASE_PATH . '/' . $path;
}
$path = rtrim($path, '/\\\\');
if ($path === '') {
    throw new RuntimeException('STORAGE_PATH must not be a filesystem root.');
}

$publicRoot = realpath(BASE_PATH . '/public');
$probe = $path;
while (!file_exists($probe)) {
    $parent = dirname($probe);
    if ($parent === $probe) {
        break;
    }
    $probe = $parent;
}
$resolvedProbe = realpath($probe);
if ($publicRoot !== false && $resolvedProbe !== false) {
    $tail = ltrim(substr($path, strlen($probe)), '/\\\\');
    $resolvedPath = rtrim($resolvedProbe, '/\\\\');
    if ($tail !== '') {
        $resolvedPath .= DIRECTORY_SEPARATOR . str_replace(['/', '\\\\'], DIRECTORY_SEPARATOR, $tail);
    }
    if ($resolvedPath === $publicRoot || str_starts_with($resolvedPath, rtrim($publicRoot, '/\\\\') . DIRECTORY_SEPARATOR)) {
        throw new RuntimeException('STORAGE_PATH must be outside the public web directory.');
    }
    $path = $resolvedPath;
}

return [
    'path' => $path,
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
