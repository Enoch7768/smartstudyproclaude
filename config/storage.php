<?php

$path = trim((string) env('STORAGE_PATH', 'storage'));
if ($path === '') {
    throw new RuntimeException('STORAGE_PATH must point to a private writable directory.');
}
if (!preg_match('#^(/|[A-Za-z]:[\\\\/])#', $path)) {
    $path = BASE_PATH . '/' . $path;
}
$path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
$path = rtrim($path, '/\\');
if ($path === '' || preg_match('#^[A-Za-z]:$#', $path)) {
    throw new RuntimeException('STORAGE_PATH must not be a filesystem root.');
}

$normalize = static function (string $value): string {
    $value = rtrim(str_replace('\\', '/', $value), '/');
    return DIRECTORY_SEPARATOR === '\\' ? strtolower($value) : $value;
};
$within = static function (string $candidate, string $root): bool {
    $candidate = rtrim($candidate, '/');
    $root = rtrim($root, '/');
    return $candidate === $root || str_starts_with($candidate, $root . '/');
};
$baseLexical = $normalize(BASE_PATH);
$publicLexical = $baseLexical . '/public';
$storageLexical = $baseLexical . '/storage';
$pathLexical = $normalize($path);
if ($within($pathLexical, $publicLexical)) {
    throw new RuntimeException('STORAGE_PATH must be outside the public web directory.');
}
if ($within($pathLexical, $baseLexical) && !$within($pathLexical, $storageLexical)) {
    throw new RuntimeException('STORAGE_PATH inside the project must use the protected storage directory.');
}

$publicRoot = realpath(BASE_PATH . '/public');
$baseRoot = realpath(BASE_PATH);
$probe = $path;
while (!file_exists($probe)) {
    $parent = dirname($probe);
    if ($parent === $probe) {
        break;
    }
    $probe = $parent;
}
$resolvedProbe = realpath($probe);
if ($resolvedProbe !== false) {
    $tail = ltrim(substr($path, strlen($probe)), '/\\');
    $resolvedPath = rtrim($resolvedProbe, '/\\');
    if ($tail !== '') {
        $resolvedPath .= DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $tail);
    }
    $publicPrefix = $publicRoot !== false ? rtrim(str_replace('\\', '/', $publicRoot), '/') . '/' : null;
    $resolvedLexical = $normalize($resolvedPath);
    if ($publicRoot !== false && $within($resolvedLexical, $normalize($publicRoot))) {
        throw new RuntimeException('STORAGE_PATH must be outside the public web directory.');
    }
    $protectedStorage = rtrim((string) $baseRoot, '/\\') . DIRECTORY_SEPARATOR . 'storage';
    $insideProject = $baseRoot !== false && $within($resolvedLexical, $normalize($baseRoot));
    $insideProtectedStorage = $within($resolvedLexical, $normalize($protectedStorage));
    if ($insideProject && !$insideProtectedStorage) {
        throw new RuntimeException('STORAGE_PATH inside the project must use the protected storage directory.');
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
