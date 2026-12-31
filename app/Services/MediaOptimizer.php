<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Produces the only copy stored in the Media Library. Originals are temporary
 * upload inputs and are discarded after successful processing.
 */
final class MediaOptimizer
{
    private string $ffmpeg;

    public function __construct()
    {
        $this->ffmpeg = (string) env('FFMPEG_BIN', 'ffmpeg');
    }

    public function optimize(string $source, string $extension, string $category): array
    {
        if ($category === 'images') {
            return $this->image($source);
        }
        if ($category === 'videos') {
            return $this->video($source);
        }
        return [
            'path' => $source,
            'extension' => $extension,
            'mime' => $this->mimeFor($extension),
            'size' => (int) filesize($source),
            'temporary' => false,
        ];
    }

    private function image(string $source): array
    {
        $dir = sys_get_temp_dir();
        $best = null;
        $bestSize = PHP_INT_MAX;
        $targetBytes = 1024 * 1024;
        $attempts = [
            [2560, 82], [2560, 74], [2048, 70], [1920, 66],
            [1600, 62], [1280, 56], [1024, 50], [768, 45], [640, 40],
        ];
        foreach ($attempts as [$maxDimension, $quality]) {
            $output = $dir . DIRECTORY_SEPARATOR . 'ssp-media-' . bin2hex(random_bytes(12)) . '.webp';
            $filter = "scale=w='min(" . $maxDimension . "\\,iw)':h='min(" . $maxDimension . "\\,ih)':force_original_aspect_ratio=decrease";
            try {
                $this->run([
                    $this->ffmpeg, '-hide_banner', '-loglevel', 'error', '-y',
                    '-i', $source, '-frames:v', '1', '-vf', $filter,
                    '-an', '-map_metadata', '-1', '-c:v', 'libwebp',
                    '-quality', (string) $quality, '-compression_level', '6',
                    '-threads', '2', $output,
                ], 'Image optimization failed. Check that FFmpeg includes the WebP encoder.');
            } catch (\Throwable $e) {
                @unlink($output);
                if ($best !== null) @unlink($best);
                throw $e;
            }
            clearstatcache(true, $output);
            $size = is_file($output) ? (int) filesize($output) : 0;
            if ($size > 0 && $size < $bestSize) {
                if ($best !== null) @unlink($best);
                $best = $output;
                $bestSize = $size;
            } else {
                @unlink($output);
            }
            if ($best !== null && $bestSize <= $targetBytes) {
                break;
            }
        }
        if ($best === null || $bestSize <= 0) {
            throw new RuntimeException('The image could not be optimized. The original was not stored.');
        }
        return ['path' => $best, 'extension' => 'webp', 'mime' => 'image/webp', 'size' => $bestSize, 'temporary' => true];
    }

    private function video(string $source): array
    {
        $output = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ssp-video-' . bin2hex(random_bytes(12)) . '.mp4';
        $filter = "scale=w='min(1280\\,iw)':h='min(1280\\,ih)':force_original_aspect_ratio=decrease:force_divisible_by=2";
        try {
            $this->run([
                $this->ffmpeg, '-hide_banner', '-loglevel', 'error', '-y',
                '-i', $source, '-map', '0:v:0', '-map', '0:a:0?',
                '-vf', $filter, '-c:v', 'libx264', '-preset', 'medium',
                '-crf', '28', '-pix_fmt', 'yuv420p', '-c:a', 'aac',
                '-b:a', '96k', '-ac', '2', '-map_metadata', '-1',
                '-movflags', '+faststart', '-threads', '2', $output,
            ], 'Video optimization failed. Check that FFmpeg includes H.264 and AAC encoders.');
        } catch (\Throwable $e) {
            @unlink($output);
            throw $e;
        }
        clearstatcache(true, $output);
        $size = is_file($output) ? (int) filesize($output) : 0;
        if ($size <= 0) {
            @unlink($output);
            throw new RuntimeException('The video could not be optimized. The original was not stored.');
        }
        return ['path' => $output, 'extension' => 'mp4', 'mime' => 'video/mp4', 'size' => $size, 'temporary' => true];
    }

    private function run(array $command, string $failureMessage): void
    {
        if (!function_exists('proc_open')) {
            throw new RuntimeException('Automatic media optimization is unavailable because PHP proc_open is disabled. The original was not stored.');
        }
        $pipes = [];
        $process = @proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('FFmpeg is unavailable. Install FFmpeg or configure FFMPEG_BIN; unoptimized media is never stored.');
        }
        fclose($pipes[0]);
        stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $code = proc_close($process);
        if ($code !== 0) {
            throw new RuntimeException($failureMessage . ($error !== '' ? ' ' . mb_substr(trim($error), 0, 500) : ''));
        }
    }

    private function mimeFor(string $extension): string
    {
        return match ($extension) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'mp4' => 'video/mp4',
            'mp3' => 'audio/mpeg',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'txt' => 'text/plain',
            'zip' => 'application/zip',
            default => 'application/octet-stream',
        };
    }
}
