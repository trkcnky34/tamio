<?php

declare(strict_types=1);

namespace App\Core;

final class PluginManager
{
    /** Desteklenen eklenti API sürümü. */
    public const API_VERSION = '1';

    public static function baseDir(): string
    {
        return ROOT_PATH . '/plugins';
    }

    /** @return list<array{slug:string,name:string,version:string,description:string,active:bool}> */
    public static function all(): array
    {
        $dir = self::baseDir();
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $active = self::activeSlugs();
        $plugins = [];
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . '/' . $entry;
            if (!is_dir($path) || !is_file($path . '/plugin.php')) {
                continue;
            }
            $meta = self::readMeta($path);
            $plugins[] = [
                'slug' => $entry,
                'name' => $meta['name'] ?? $entry,
                'version' => $meta['version'] ?? '1.0',
                'description' => $meta['description'] ?? '',
                'active' => in_array($entry, $active, true),
            ];
        }
        return $plugins;
    }

    private static function isSafeSlug(string $slug): bool
    {
        return preg_match('/^[a-z0-9][a-z0-9-]*$/', $slug) === 1;
    }

    public static function loadActive(): void
    {
        $base = realpath(self::baseDir());
        if ($base === false) {
            return;
        }
        $prefix = rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        foreach (self::activeSlugs() as $slug) {
            if (!self::isSafeSlug($slug)) {
                error_log('Geçersiz eklenti adı atlandı: ' . $slug);
                continue;
            }
            $path = self::baseDir() . '/' . $slug;
            $file = $path . '/plugin.php';
            $realFile = realpath($file);
            if ($realFile === false || !is_file($realFile) || !str_starts_with($realFile, $prefix)) {
                continue;
            }
            $meta = self::readMeta($path);
            if (!self::isCompatible((string) ($meta['api_version'] ?? '1'))) {
                error_log('Plugin API sürümü uyumsuz, atlandı: ' . $slug);
                continue;
            }
            try {
                require $realFile;
            } catch (\Throwable $e) {
                error_log('Plugin yüklenemedi: ' . $slug . ' - ' . $e->getMessage());
            }
        }
    }

    public static function isCompatible(string $apiVersion): bool
    {
        return version_compare($apiVersion, self::API_VERSION, '<=') && version_compare($apiVersion, '1', '>=');
    }

    /** @return list<string> */
    public static function activeSlugs(): array
    {
        $raw = trim(setting('active_plugins', ''));
        if ($raw === '') {
            return [];
        }
        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    public static function activate(string $slug): void
    {
        if (!self::isSafeSlug($slug)) {
            return;
        }
        $base = realpath(self::baseDir());
        $realFile = realpath(self::baseDir() . '/' . $slug . '/plugin.php');
        if ($base === false || $realFile === false || !is_file($realFile) || !str_starts_with($realFile, rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
            return;
        }
        $active = self::activeSlugs();
        if (!in_array($slug, $active, true)) {
            $active[] = $slug;
        }
        Settings::set('active_plugins', implode(',', $active));
    }

    public static function deactivate(string $slug): void
    {
        $active = array_values(array_filter(self::activeSlugs(), static fn (string $s): bool => $s !== $slug));
        Settings::set('active_plugins', implode(',', $active));
    }

    /** @return array<string, mixed> */
    private static function readMeta(string $path): array
    {
        $jsonFile = $path . '/plugin.json';
        if (is_file($jsonFile)) {
            $decoded = json_decode((string) file_get_contents($jsonFile), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return [];
    }
}