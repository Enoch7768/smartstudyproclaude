<?php

$path = \App\Core\PrivatePath::resolve((string) env('STORAGE_PATH', 'storage'), 'STORAGE_PATH');

return [
    'path' => $path,
    // JSON map of key-id => base64-encoded 32-byte XChaCha20-Poly1305 key.
    // Keep key material in the host secret manager / environment, never in storage.
    'encryption' => [
        'active_key_id' => (string) env('MEDIA_ENCRYPTION_ACTIVE_KEY_ID', ''),
        'keys' => (static function (): array {
            $raw = (string) env('MEDIA_ENCRYPTION_KEYS', '{}');
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                throw new \\RuntimeException('MEDIA_ENCRYPTION_KEYS must be a JSON object mapping key IDs to base64 keys.');
            }
            return $decoded;
        })(),
    ],
    'max_upload_bytes' => 1024 * 1024 * 1024,
    // Common image, video, audio and document formats. Active web formats
    // (HTML/SVG/XML) are deliberately excluded to prevent stored-content XSS.
    'allowed' => [
        // Images
        'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'],
        'webp' => ['image/webp'], 'gif' => ['image/gif'], 'bmp' => ['image/bmp', 'image/x-ms-bmp'],
        'tif' => ['image/tiff'], 'tiff' => ['image/tiff'], 'avif' => ['image/avif'],
        'heic' => ['image/heic', 'image/heif'], 'heif' => ['image/heif', 'image/heic'],
        // Video
        'mp4' => ['video/mp4', 'application/mp4'], 'm4v' => ['video/x-m4v', 'video/mp4'],
        'mov' => ['video/quicktime'], 'webm' => ['video/webm'],
        'avi' => ['video/x-msvideo', 'video/avi', 'application/octet-stream'],
        'mkv' => ['video/x-matroska', 'application/octet-stream'],
        'mpeg' => ['video/mpeg'], 'mpg' => ['video/mpeg'],
        '3gp' => ['video/3gpp'], 'ogv' => ['video/ogg'],
        // Audio
        'mp3' => ['audio/mpeg', 'audio/mp3'], 'm4a' => ['audio/mp4', 'audio/x-m4a'],
        'aac' => ['audio/aac', 'audio/x-aac'], 'wav' => ['audio/wav', 'audio/x-wav', 'audio/vnd.wave'],
        'ogg' => ['audio/ogg', 'application/ogg'], 'oga' => ['audio/ogg'],
        'opus' => ['audio/opus', 'audio/ogg'], 'flac' => ['audio/flac', 'audio/x-flac'],
        'wma' => ['audio/x-ms-wma'],
        // Documents and archives
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/x-ole-storage', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'odt' => ['application/vnd.oasis.opendocument.text', 'application/zip', 'application/octet-stream'],
        'rtf' => ['application/rtf', 'text/rtf', 'text/plain'],
        'xls' => ['application/vnd.ms-excel', 'application/x-ole-storage', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        'ods' => ['application/vnd.oasis.opendocument.spreadsheet', 'application/zip', 'application/octet-stream'],
        'ppt' => ['application/vnd.ms-powerpoint', 'application/x-ole-storage', 'application/octet-stream'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
        'odp' => ['application/vnd.oasis.opendocument.presentation', 'application/zip', 'application/octet-stream'],
        'txt' => ['text/plain'], 'md' => ['text/markdown', 'text/plain', 'application/octet-stream'],
        'csv' => ['text/csv', 'text/plain', 'application/csv', 'application/octet-stream'],
        'zip' => ['application/zip', 'application/x-zip-compressed', 'application/octet-stream'],
        '7z' => ['application/x-7z-compressed', 'application/octet-stream'],
        'rar' => ['application/vnd.rar', 'application/x-rar-compressed', 'application/octet-stream'],
    ],
    'categories' => [
        'jpg' => 'images', 'jpeg' => 'images', 'png' => 'images', 'webp' => 'images',
        'gif' => 'images', 'bmp' => 'images', 'tif' => 'images', 'tiff' => 'images',
        'avif' => 'images', 'heic' => 'images', 'heif' => 'images',
        'mp4' => 'videos', 'm4v' => 'videos', 'mov' => 'videos', 'webm' => 'videos',
        'avi' => 'videos', 'mkv' => 'videos', 'mpeg' => 'videos', 'mpg' => 'videos',
        '3gp' => 'videos', 'ogv' => 'videos',
        'mp3' => 'audio', 'm4a' => 'audio', 'aac' => 'audio', 'wav' => 'audio',
        'ogg' => 'audio', 'oga' => 'audio', 'opus' => 'audio', 'flac' => 'audio', 'wma' => 'audio',
        'pdf' => 'documents', 'doc' => 'documents', 'docx' => 'documents',
        'odt' => 'documents', 'rtf' => 'documents', 'xls' => 'documents',
        'xlsx' => 'documents', 'ods' => 'documents', 'ppt' => 'documents',
        'pptx' => 'documents', 'odp' => 'documents', 'txt' => 'documents',
        'md' => 'documents', 'csv' => 'documents', 'zip' => 'documents',
        '7z' => 'documents', 'rar' => 'documents',
    ],
];
