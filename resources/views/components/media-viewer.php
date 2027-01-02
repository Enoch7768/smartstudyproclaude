<?php
$user = current_user();
$watermark = $user && $user['role'] !== 'admin' ? (string) ($user['email'] ?? $user['name']) : '';
$kind = match (true) {
    in_array($ext, ['mp4', 'm4v', 'mov', 'webm', 'avi', 'mkv', 'mpeg', 'mpg', '3gp', 'ogv'], true) => 'video',
    in_array($ext, ['mp3', 'm4a', 'aac', 'wav', 'ogg', 'oga', 'opus', 'flac', 'wma'], true) => 'audio',
    in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif', 'bmp', 'avif', 'tif', 'tiff', 'heic', 'heif'], true) => 'image',
    in_array($ext, ['txt', 'md', 'csv'], true) => 'text',
    $ext === 'pdf' => 'pdf',
    default => null,
};
?>
<?php if ($kind === null): ?>
<div class="alert alert-info">This file format is stored securely but cannot be previewed in the browser.</div>
<?php else: ?>
<div class="ssp-media-viewer ssp-kind-<?= $kind ?>" data-ssp-viewer data-viewer="<?= $kind ?>" data-src="<?= e($src) ?>" data-title="<?= e($title) ?>" data-subtitle="<?= e($subtitle) ?>" data-user="<?= (int) ($user['id'] ?? 0) ?>" data-watermark="<?= e($watermark) ?>" data-next="<?= e((string) $nextUrl) ?>" data-tracks="<?= e((string) json_encode($tracks)) ?>">
<?php if ($kind === 'video'): ?><video controls preload="metadata" playsinline controlsList="nodownload noremoteplayback" disablepictureinpicture disableRemotePlayback src="<?= e($src) ?>" aria-label="<?= e($title) ?>"></video>
<?php elseif ($kind === 'audio'): ?><audio controls preload="metadata" controlsList="nodownload noremoteplayback" disableRemotePlayback src="<?= e($src) ?>"></audio>
<?php elseif ($kind === 'image'): ?><div class="ssp-image-screen"><img src="<?= e($src) ?>" alt="<?= e($title) ?>" draggable="false"></div>
<?php elseif ($kind === 'text'): ?><div class="ssp-text-screen"><pre data-text-content></pre></div>
<?php endif; ?>
<p class="ssp-viewer-status" data-viewer-status role="status"></p>
</div>
<?php endif; ?>
