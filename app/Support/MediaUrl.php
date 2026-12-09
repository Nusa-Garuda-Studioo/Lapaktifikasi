<?php

namespace App\Support;

class MediaUrl
{
    /**
     * Return WebP asset URL if a sibling .webp file exists on disk,
     * otherwise return the original asset URL.
     */
    public static function optimized(?string $relativePath): string
    {
        if (!$relativePath) {
            return '';
        }

        $trimmed = ltrim($relativePath, '/');
        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $relativePath;
        }

        $webpPath = preg_replace('/\.(png|jpe?g)$/i', '.webp', $trimmed);
        if ($webpPath && $webpPath !== $trimmed && file_exists(public_path($webpPath))) {
            return asset($webpPath);
        }

        return asset($trimmed);
    }

    /**
     * Return sibling WebP relative path if it exists on disk, else null.
     */
    public static function webpPath(?string $relativePath): ?string
    {
        if (!$relativePath) {
            return null;
        }

        $trimmed = ltrim($relativePath, '/');
        $webpPath = preg_replace('/\.(png|jpe?g)$/i', '.webp', $trimmed);
        if ($webpPath && $webpPath !== $trimmed && file_exists(public_path($webpPath))) {
            return $webpPath;
        }

        return null;
    }

    /**
     * Check whether the relative public asset (or its sibling WebP) exists on disk.
     */
    public static function exists(?string $relativePath): bool
    {
        if (!$relativePath) {
            return false;
        }

        $trimmed = ltrim($relativePath, '/');
        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return true;
        }

        if (file_exists(public_path($trimmed))) {
            return true;
        }

        return self::webpPath($trimmed) !== null;
    }
}
