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
        self::setMany([$key => $value]);
    }

    /** @param array<string, string> $values */
    public static function setMany(array $values): void
    {
        if ($values === []) {
            return;
        }
        if (self::$cache === null) {
            self::load();
        }

        $changed = false;
        foreach ($values as $key => $value) {
            if (!array_key_exists($key, self::$cache) || self::$cache[$key] !== $value) {
                $changed = true;
                break;
            }
        }

        $pdo = Database::pdo();
        $stmt = $pdo->prepare(
            'INSERT INTO settings (key, value) VALUES (:key, :value)
             ON CONFLICT(key) DO UPDATE SET value = excluded.value'
        );
        $pdo->beginTransaction();
        try {
            foreach ($values as $key => $value) {
                $stmt->execute([':key' => $key, ':value' => $value]);
                self::$cache[$key] = $value;
            }
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            self::load();
            throw $error;
        }

        if ($changed) {
            PageCache::clearAll();
        }
    }

    /**
     * Verilen ayarları siler.
     *
     * @param list<string> $keys
     */
    public static function forget(array $keys): void
    {
        $keys = array_values(array_filter($keys, static fn (string $key): bool => $key !== ''));
        if ($keys === []) {
            return;
        }
        if (self::$cache === null) {
            self::load();
        }
        $existing = array_values(array_filter($keys, static fn (string $key): bool => array_key_exists($key, self::$cache ?? [])));
        if ($existing === []) {
            return;
        }
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('DELETE FROM settings WHERE key = :key');
        $pdo->beginTransaction();
        try {
            foreach ($existing as $key) {
                $stmt->execute([':key' => $key]);
                unset(self::$cache[$key]);
            }
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            self::load();
            throw $error;
        }
        PageCache::clearAll();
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
