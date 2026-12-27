<?php
declare(strict_types=1);

namespace App\Core;

final class PageCache
{
    private const NONCE_MARKER = '__TAMIO_CSP_NONCE__';
    private static string $dir = '';

    private static function dir(): string
    {
        if (self::$dir === '') {
            $root = defined('ROOT_PATH') ? ROOT_PATH : (__DIR__ . '/../..');
            self::$dir = rtrim((string) $root, '/') . '/storage/cache/pages';
        }
        if (!is_dir(self::$dir)) {
            @mkdir(self::$dir, 0775, true);
        }
        return self::$dir;
    }

    public static function key(): string
    {
        return md5((string) config('base_url') . "\n" . (string) ($_SERVER['REQUEST_URI'] ?? '/'));
    }

    /** @return string|null */
    public static function get(string $key): ?string
    {
        $file = self::dir() . '/' . $key . '.html';
        if (!is_file($file)) {
            return null;
        }
        $raw = @file_get_contents($file);
        if (!is_string($raw) || $raw === '') {
            return null;
        }
        $parts = explode("\n\n", $raw, 2);
        if (count($parts) !== 2) {
            return null;
        }
        [$expires, $body] = $parts;
        if (preg_match('/^v2:(\d+)$/', $expires, $match) !== 1) {
            @unlink($file);
            return null;
        }
        if ((int) $match[1] < time()) {
            @unlink($file);
            return null;
        }
        return str_replace(self::NONCE_MARKER, Security::nonce(), $body);
    }

    public static function set(string $key, string $body, int $ttl = 300): void
    {
        $file = self::dir() . '/' . $key . '.html';
        $body = str_replace(Security::nonce(), self::NONCE_MARKER, $body);
        @file_put_contents($file, 'v2:' . (time() + $ttl) . "\n\n" . $body, LOCK_EX);
    }

    public static function forgetUrl(string $url): void
    {
        $parts = parse_url($url);
        if (!is_array($parts) || !isset($parts['path'])) {
            return;
        }
        $requestUri = (string) $parts['path'];
        if (isset($parts['query'])) {
            $requestUri .= '?' . $parts['query'];
        }
        $file = self::dir() . '/' . md5((string) config('base_url') . "\n" . $requestUri) . '.html';
        if (is_file($file)) {
            @unlink($file);
        }
    }

    public static function clearAll(): void
    {
        $dir = self::dir();
        if (!is_dir($dir)) {
            return;
        }
        foreach (glob($dir . '/*.html') ?: [] as $file) {
            @unlink($file);
        }
    }
}
