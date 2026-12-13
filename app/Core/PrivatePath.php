<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class PrivatePath
{
    public static function resolve(string $path, string $setting, bool $allowMemory = false): string
    {
        $path = trim($path);
        if ($allowMemory && $path === ':memory:') {
            return $path;
        }
        if ($path === '') {
            throw new RuntimeException($setting . ' must point to a private path.');
        }
        if (!preg_match('#^(/|[A-Za-z]:[\\\\/])#', $path)) {
            $path = BASE_PATH . '/' . $path;
        }
        $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        $path = rtrim($path, '/\\');
        if ($path === '' || preg_match('#^[A-Za-z]:$#', $path)) {
            throw new RuntimeException($setting . ' must not be a filesystem root.');
        }

        if (in_array('..', explode(DIRECTORY_SEPARATOR, $path), true)) {
            throw new RuntimeException($setting . ' must not contain parent-directory traversal.');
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
            throw new RuntimeException($setting . ' must be outside the public web directory.');
        }
        if ($within($pathLexical, $baseLexical) && !$within($pathLexical, $storageLexical)) {
            throw new RuntimeException($setting . ' inside the project must use the protected storage directory.');
        }

        $publicRoot = realpath(BASE_PATH . '/public');
        $baseRoot = realpath(BASE_PATH);
        $probe = $path;
        while (!file_exists($probe) && !is_link($probe)) {
            $parent = dirname($probe);
            if ($parent === $probe) {
                break;
            }
            $probe = $parent;
        }
        $resolvedProbe = realpath($probe);
        if ($resolvedProbe === false || $baseRoot === false) {
            throw new RuntimeException($setting . ' could not be resolved to a safe private path.');
        }
        $tail = ltrim(substr($path, strlen($probe)), '/\\');
        $resolvedPath = rtrim($resolvedProbe, '/\\');
        if ($tail !== '') {
            $resolvedPath .= DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $tail);
        }
        $resolvedLexical = $normalize($resolvedPath);
        if ($publicRoot !== false && $within($resolvedLexical, $normalize($publicRoot))) {
            throw new RuntimeException($setting . ' must be outside the public web directory.');
        }
        $protectedStorage = rtrim($baseRoot, '/\\') . DIRECTORY_SEPARATOR . 'storage';
        $insideProject = $within($resolvedLexical, $normalize($baseRoot));
        $insideProtectedStorage = $within($resolvedLexical, $normalize($protectedStorage));
        if ($insideProject && !$insideProtectedStorage) {
            throw new RuntimeException($setting . ' inside the project must use the protected storage directory.');
        }
        return $resolvedPath;
    }
}
