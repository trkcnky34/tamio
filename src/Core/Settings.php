<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Anahtar-değer ayarları (settings tablosu).
 */
final class Settings
{
    /** @var array<string, string>|null */
    private static ?array $cache = null;

    public static function load(): void
    {
        self::$cache = [];
        try {
            $rows = Database::pdo()->query('SELECT key, value FROM settings')->fetchAll();
            foreach ($rows as $row) {
                self::$cache[(string) $row['key']] = (string) $row['value'];
            }
        } catch (\PDOException) {
            // Şema henüz oluşmadıysa boş ayarlarla devam et.
            self::$cache = [];
        }
    }

    public static function get(string $key, string $default = ''): string
    {
        if (self::$cache === null) {
            self::load();
        }
        return self::$cache[$key] ?? $default;
    }

    public static function set(string $key, string $value): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO settings (key, value) VALUES (:key, :value)
             ON CONFLICT(key) DO UPDATE SET value = excluded.value'
        );
        $stmt->execute([':key' => $key, ':value' => $value]);
        if (self::$cache === null) {
            self::load();
        }
        self::$cache[$key] = $value;
    }

    /**
     * @return array<string, string>
     */
    public static function all(): array
    {
        if (self::$cache === null) {
            self::load();
        }
        return self::$cache ?? [];
    }
}
