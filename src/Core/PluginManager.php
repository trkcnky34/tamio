<?php

declare(strict_types=1);

namespace App\Core;

final class PluginManager
{
    /** Desteklenen eklenti API sürümü. */
    public const API_VERSION = '1';

    /** @var array<string, bool> Bu istekte hata veren eklentiler. */
    private static array $failed = [];

    /** @var array<string, bool> Hata kaydı tekrarını önler. */
    private static array $handled = [];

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

    public static function resetState(): void
    {
        self::$failed = [];
        self::$handled = [];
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
            Plugin::setCurrentPlugin($slug);
            try {
                require $realFile;
            } catch (\Throwable $error) {
                self::handleError($slug, $error);
            } finally {
                Plugin::setCurrentPlugin(null);
            }
        }
    }

    public static function handleError(?string $slug, \Throwable $error): void
    {
        $location = basename($error->getFile()) . ':' . $error->getLine();
        $message = get_class($error) . ': ' . $error->getMessage() . ' (' . $location . ')';
        error_log('Plugin error [' . ($slug ?? 'core') . ']: ' . $message);
        if ($slug === null || $slug === '' || !self::isSafeSlug($slug)) {
            return;
        }
        if (isset(self::$handled[$slug])) {
            return;
        }
        self::$handled[$slug] = true;
        self::$failed[$slug] = true;
        try {
            self::deactivate($slug);
            $warnings = self::warnings();
            $warnings[$slug] = [
                'message' => mb_substr($message, 0, 600, 'UTF-8'),
                'time' => time(),
            ];
            Settings::set('plugin_warnings', (string) json_encode($warnings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } catch (\Throwable $ignore) {
            error_log('Plugin error could not be recorded: ' . $ignore->getMessage());
        }
    }

    public static function isFailed(string $slug): bool
    {
        return !empty(self::$failed[$slug]);
    }

    /** @return array<string, array{message:string,time:int}> */
    public static function warnings(): array
    {
        $raw = trim(setting('plugin_warnings', ''));
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        $warnings = [];
        foreach ($decoded as $slug => $warning) {
            if (!is_string($slug) || !is_array($warning)) {
                continue;
            }
            $warnings[$slug] = [
                'message' => (string) ($warning['message'] ?? ''),
                'time' => (int) ($warning['time'] ?? 0),
            ];
        }
        return $warnings;
    }

    public static function dismissWarning(string $slug): void
    {
        $warnings = self::warnings();
        unset($warnings[$slug]);
        Settings::set('plugin_warnings', $warnings === [] ? '' : (string) json_encode($warnings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private static function clearWarning(string $slug): void
    {
        $warnings = self::warnings();
        if (isset($warnings[$slug])) {
            unset($warnings[$slug]);
            Settings::set('plugin_warnings', $warnings === [] ? '' : (string) json_encode($warnings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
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
        $wasActive = in_array($slug, $active, true);
        if (!$wasActive) {
            $active[] = $slug;
        }
        unset(self::$failed[$slug], self::$handled[$slug]);
        self::clearWarning($slug);
        Settings::set('active_plugins', implode(',', $active));
        if (!$wasActive) {
            // Etkinleştirme sırasında eklenti dosyasını yükle ve etkinleştirme kancasını çalıştır.
            if ($realFile !== false && $base !== false && str_starts_with($realFile, rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
                Plugin::setCurrentPlugin($slug);
                try {
                    require $realFile;
                    Plugin::doAction('plugin_activated', $slug);
                } catch (\Throwable $error) {
                    self::handleError($slug, $error);
                } finally {
                    Plugin::setCurrentPlugin(null);
                }
            }
        }
    }

    public static function deactivate(string $slug): void
    {
        if (in_array($slug, self::activeSlugs(), true)) {
            Plugin::doAction('plugin_deactivated', $slug);
        }
        $active = array_values(array_filter(self::activeSlugs(), static fn (string $s): bool => $s !== $slug));
        Settings::set('active_plugins', implode(',', $active));
    }

    /** @return array<string, mixed> */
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
