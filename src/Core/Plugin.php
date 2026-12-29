<?php

declare(strict_types=1);

namespace App\Core;

final class Plugin
{
    /** @var array<string, array<int, list<array{callback:callable,plugin:?string}>>> */
    private static array $actions = [];

    /** @var array<string, array<int, list<array{callback:callable,plugin:?string}>>> */
    private static array $filters = [];

    private static ?string $currentPlugin = null;

    public static function setCurrentPlugin(?string $slug): void
    {
        self::$currentPlugin = $slug;
    }

    public static function currentPlugin(): ?string
    {
        return self::$currentPlugin;
    }

    /** Testlerde ve uzun süreli süreçlerde kayıtlı kancaları temizler. */
    public static function reset(): void
    {
        self::$actions = [];
        self::$filters = [];
        self::$currentPlugin = null;
    }

    public static function addAction(string $hook, callable $callback, int $priority = 10): void
    {
        self::$actions[$hook][$priority][] = ['callback' => $callback, 'plugin' => self::$currentPlugin];
    }

    public static function doAction(string $hook, mixed ...$args): void
    {
        if (!isset(self::$actions[$hook])) {
            return;
        }
        ksort(self::$actions[$hook]);
        foreach (self::$actions[$hook] as $callbacks) {
            foreach ($callbacks as $entry) {
                $plugin = $entry['plugin'];
                if ($plugin !== null && PluginManager::isFailed($plugin)) {
                    continue;
                }
                $level = ob_get_level();
                ob_start();
                try {
                    ($entry['callback'])(...$args);
                    $output = (string) ob_get_clean();
                } catch (\Throwable $error) {
                    while (ob_get_level() > $level) {
                        ob_end_clean();
                    }
                    PluginManager::handleError($plugin, $error);
                    continue;
                }
                echo $output;
            }
        }
    }

    public static function addFilter(string $hook, callable $callback, int $priority = 10): void
    {
        self::$filters[$hook][$priority][] = ['callback' => $callback, 'plugin' => self::$currentPlugin];
    }

    public static function applyFilters(string $hook, mixed $value, mixed ...$args): mixed
    {
        if (!isset(self::$filters[$hook])) {
            return $value;
        }
        ksort(self::$filters[$hook]);
        foreach (self::$filters[$hook] as $callbacks) {
            foreach ($callbacks as $entry) {
                $plugin = $entry['plugin'];
                if ($plugin !== null && PluginManager::isFailed($plugin)) {
                    continue;
                }
                try {
                    $result = ($entry['callback'])($value, ...$args);
                    if ($result !== null) {
                        $value = $result;
                    }
                } catch (\Throwable $error) {
                    PluginManager::handleError($plugin, $error);
                }
            }
        }
        return $value;
    }

    /** @return list<array{title:string,path:string,icon?:string}> */
    public static function adminMenu(): array
    {
        $items = self::applyFilters('admin_menu', []);
        if (!is_array($items)) {
            return [];
        }
        $menu = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $title = trim((string) ($item['title'] ?? ''));
            $path = trim((string) ($item['path'] ?? ''));
            if ($title === '' || !str_starts_with($path, '/admin') || str_contains($path, '://') || str_contains($path, '..')) {
                continue;
            }
            $menu[] = [
                'title' => $title,
                'path' => $path,
                'icon' => (string) ($item['icon'] ?? '◆'),
            ];
        }
        return $menu;
    }
}
