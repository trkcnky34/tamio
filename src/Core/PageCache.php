<?php
declare(strict_types=1);

namespace App\Core;

final class PageCache
{
    private static string $dir = '';

    private static function dir(): string
    {
        if (self::$dir === '') {
            $root = defined('ROOT_PATH') ? ROOT_PATH : (__DIR__ . '/../..');
            $storage = rtrim((string) config('storage_dir', rtrim((string) $root, '/') . '/storage'), '/\\');
            self::$dir = $storage . '/cache/pages';
        }
        if (!is_dir(self::$dir)) {
            @mkdir(self::$dir, 0775, true);
        }
        return self::$dir;
    }

    public static function key(): string
    {
        $consent = cookie_consent_accepted() ? '1' : '0';
        return md5((string) config('base_url') . "\n" . $consent . "\n" . (string) ($_SERVER['REQUEST_URI'] ?? '/'));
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
        [$header, $body] = $parts;
        if (preg_match('/^v3:(\d+):(__TAMIO_NONCE_[a-f0-9]{32}__)$/', $header, $match) !== 1) {
            @unlink($file);
            return null;
        }
        if ((int) $match[1] < time()) {
            @unlink($file);
            return null;
        }
        return str_replace($match[2], Security::nonce(), $body);
    }

    public static function set(string $key, string $body, int $ttl = 300): void
    {
        $file = self::dir() . '/' . $key . '.html';
        $marker = '__TAMIO_NONCE_' . bin2hex(random_bytes(16)) . '__';
        $body = str_replace(Security::nonce(), $marker, $body);
        @file_put_contents($file, 'v3:' . (time() + $ttl) . ':' . $marker . "\n\n" . $body, LOCK_EX);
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
        foreach (['0', '1'] as $consent) {
            $file = self::dir() . '/' . md5((string) config('base_url') . "\n" . $consent . "\n" . $requestUri) . '.html';
            if (is_file($file)) {
                @unlink($file);
            }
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
