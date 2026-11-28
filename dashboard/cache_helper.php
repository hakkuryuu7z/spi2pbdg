<?php
/**
 * Lightweight stampede-safe file cache helper for dashboard API endpoints.
 */

if (!function_exists('dashboard_cache_dir')) {
    function dashboard_cache_dir(): string
    {
        $dir = __DIR__ . '/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $htaccess = $dir . '/.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents($htaccess, "Deny from all\n");
        }
        return $dir;
    }
}

if (!function_exists('dashboard_cache_remember')) {
    /**
     * Return cached value if fresh; otherwise compute, atomically store, and return.
     * Falls back to stale cache if producer throws or returns null/false.
     */
    function dashboard_cache_remember(string $key, int $ttlSeconds, callable $producer)
    {
        $dir = dashboard_cache_dir();
        $safeKey = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $key);
        $cacheFile = $dir . '/' . $safeKey . '.json';
        $now = time();

        if ($ttlSeconds > 0 && is_file($cacheFile)) {
            $age = $now - @filemtime($cacheFile);
            if ($age >= 0 && $age < $ttlSeconds) {
                $raw = @file_get_contents($cacheFile);
                if ($raw !== false) {
                    $decoded = json_decode($raw, true);
                    if (json_last_error() === JSON_ERROR_NONE && $decoded !== null) {
                        return $decoded;
                    }
                }
            }
        }

        // Prevent cache stampede using a per-key lock file
        $lockFile = $dir . '/' . $safeKey . '.lock';
        $lockFp = @fopen($lockFile, 'c');
        if ($lockFp) {
            @flock($lockFp, LOCK_EX);
            // Double-check after acquiring lock in case another worker just refreshed it
            clearstatcache(true, $cacheFile);
            if ($ttlSeconds > 0 && is_file($cacheFile)) {
                $age = time() - @filemtime($cacheFile);
                if ($age >= 0 && $age < $ttlSeconds) {
                    $raw = @file_get_contents($cacheFile);
                    if ($raw !== false) {
                        $decoded = json_decode($raw, true);
                        if (json_last_error() === JSON_ERROR_NONE && $decoded !== null) {
                            @flock($lockFp, LOCK_UN);
                            @fclose($lockFp);
                            return $decoded;
                        }
                    }
                }
            }
        }

        try {
            $value = $producer();
            if ($value !== null && $ttlSeconds > 0) {
                $encoded = json_encode($value);
                if ($encoded !== false) {
                    $tmpFile = $cacheFile . '.' . uniqid('', true) . '.tmp';
                    if (@file_put_contents($tmpFile, $encoded, LOCK_EX) !== false) {
                        @rename($tmpFile, $cacheFile);
                    }
                }
            }
            return $value;
        } catch (Throwable $e) {
            if (is_file($cacheFile)) {
                $raw = @file_get_contents($cacheFile);
                if ($raw !== false) {
                    $decoded = json_decode($raw, true);
                    if (json_last_error() === JSON_ERROR_NONE && $decoded !== null) {
                        return $decoded;
                    }
                }
            }
            throw $e;
        } finally {
            if ($lockFp) {
                @flock($lockFp, LOCK_UN);
                @fclose($lockFp);
            }
        }
    }
}
