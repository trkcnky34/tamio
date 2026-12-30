<?php
declare(strict_types=1);

namespace App\Core;

final class PageCache
{
    /** Toplam önbellek boyutu sınırı (bayt). */
    public const MAX_TOTAL_BYTES = 8 * 1024 * 1024;
    /** Bu yaştan eski önbellek dosyaları temizlenir (saniye). */
    private const MAX_AGE_SECONDS = 3600;
    /** Önbellek anahtarına girebilen sorgu parametreleri. */
    public const KNOWN_PARAMS = ['q'];
    private const MAX_PARAM_LENGTH = 100;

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

    /**
     * Sorgu dizesini bilinen parametrelere indirger. Bilinmeyen parametre varsa null.
     *
     * @return array{path: string, query: string}|null
     */
    public static function normalizeRequest(string $uri): ?array
    {
        $parts = parse_url($uri);
        if (!is_array($parts)) {
            return null;
        }
        $path = (string) ($parts['path'] ?? '/');
        if ($path === '') {
            $path = '/';
        }
        $params = [];
        if (isset($parts['query']) && $parts['query'] !== '') {
            parse_str((string) $parts['query'], $params);
            foreach (array_keys($params) as $name) {
                if (!in_array((string) $name, self::KNOWN_PARAMS, true)) {
                    return null;
                }
            }
        }
        $normalized = [];
        foreach (self::KNOWN_PARAMS as $name) {
            if (!array_key_exists($name, $params)) {
                continue;
            }
            $value = $params[$name];
            if (!is_string($value)) {
                return null;
            }
            $normalized[$name] = mb_substr($value, 0, self::MAX_PARAM_LENGTH, 'UTF-8');
        }
        ksort($normalized);
        return ['path' => $path, 'query' => $normalized === [] ? '' : '?' . http_build_query($normalized)];
    }

    private static function hash(string $requestUri, string $consent): string
    {
        return md5((string) config('base_url') . "\n" . $consent . "\n" . $requestUri);
    }

    public static function key(): ?string
    {
        $normalized = self::normalizeRequest((string) ($_SERVER['REQUEST_URI'] ?? '/'));
        if ($normalized === null) {
            return null;
        }
        $consent = cookie_consent_accepted() ? '1' : '0';
        return self::hash($normalized['path'] . $normalized['query'], $consent);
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
        self::prune($file);
    }

    /**
     * Eski ve sınırı aşan önbellek dosyalarını temizler.
     */
    public static function prune(string $currentFile = ''): void
    {
        $dir = self::dir();
        $files = glob($dir . '/*.html') ?: [];
        if ($files === []) {
            return;
        }
        $now = time();
        $entries = [];
        $total = 0;
        foreach ($files as $file) {
            $mtime = (int) @filemtime($file);
            $size = (int) @filesize($file);
            if ($file !== $currentFile && $mtime > 0 && ($now - $mtime) > self::MAX_AGE_SECONDS) {
                @unlink($file);
                continue;
            }
            $entries[] = ['file' => $file, 'mtime' => $mtime, 'size' => $size];
            $total += $size;
        }
        if ($total <= self::MAX_TOTAL_BYTES) {
            return;
        }
        usort($entries, static fn (array $a, array $b): int => [$a['mtime'], $a['file']] <=> [$b['mtime'], $b['file']]);
        foreach ($entries as $entry) {
            if ($total <= self::MAX_TOTAL_BYTES) {
                break;
            }
            if ($entry['file'] === $currentFile) {
                continue;
            }
            if (@unlink($entry['file'])) {
                $total -= $entry['size'];
            }
        }
    }

    public static function forgetUrl(string $url): void
    {
        $parts = parse_url($url);
        if (!is_array($parts) || !isset($parts['path'])) {
            return;
        }
        $requestUri = (string) $parts['path'];
        if (isset($parts['query']) && $parts['query'] !== '') {
            $normalized = self::normalizeRequest($requestUri . '?' . $parts['query']);
            if ($normalized === null) {
                return;
            }
            $requestUri = $normalized['path'] . $normalized['query'];
        }
        foreach (['0', '1'] as $consent) {
            $file = self::dir() . '/' . self::hash($requestUri, $consent) . '.html';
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
