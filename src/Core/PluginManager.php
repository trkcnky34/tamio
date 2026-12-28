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
                'apiVersion' => (string) ($meta['api_version'] ?? '1'),
                'description' => $meta['description'] ?? '',
                'active' => in_array($entry, $active, true),
                'compatible' => self::isCompatible((string) ($meta['api_version'] ?? '1')),
            ];
        }
        return $plugins;
    }

    public static function loadActive(): void
    {
        foreach (self::activeSlugs() as $slug) {
            $path = self::baseDir() . '/' . $slug;
            $file = $path . '/plugin.php';
            if (!is_file($file)) {
                continue;
            }
            $meta = self::readMeta($path);
            if (!self::isCompatible((string) ($meta['api_version'] ?? '1'))) {
                error_log('Plugin API sürümü uyumsuz, atlandı: ' . $slug);
                continue;
            }
            try {
                require $file;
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