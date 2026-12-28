<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * SQLite bağlantısı (PDO, hazırlanmış sorgular).
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function init(string $path, string $schemaFile): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $isNew = !is_file($path) || filesize($path) === 0;

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        $now = static fn (): string => date('Y-m-d H:i:s');
        if (class_exists('Pdo\\Sqlite')) {
            // PHP 8.5+: PDO::sqliteCreateFunction() is deprecated; use Pdo\Sqlite::createFunction().
            $sqlite = new \Pdo\Sqlite('sqlite:' . $path, null, null, $options);
            $sqlite->createFunction('tamio_now', $now, 0);
            self::$pdo = $sqlite;
        } else {
            $pdo = new PDO('sqlite:' . $path, null, null, $options);
            $pdo->sqliteCreateFunction('tamio_now', $now, 0);
            self::$pdo = $pdo;
        }
        self::$pdo->exec('PRAGMA journal_mode = WAL');
        self::$pdo->exec('PRAGMA foreign_keys = ON');

        // Eski veritabanları için sütun göçü (şema çalıştırmadan önce).
        try {
            $uCols = self::$pdo->query('PRAGMA table_info(users)')->fetchAll();
            $uNames = array_map(static fn (array $r): string => (string) $r['name'], $uCols);
            foreach (['totp_secret TEXT', 'totp_enabled INTEGER NOT NULL DEFAULT 0', 'password_reset_token TEXT', 'password_reset_expires TEXT', 'email_verified_at TEXT', 'verification_token TEXT'] as $def) {
                [$col] = explode(' ', $def, 2);
                if (!in_array($col, $uNames, true)) {
                    self::$pdo->exec('ALTER TABLE users ADD COLUMN ' . $def);
                }
            }
            $cCols = self::$pdo->query('PRAGMA table_info(comments)')->fetchAll();
            $cNames = array_map(static fn (array $r): string => (string) $r['name'], $cCols);
            if (!in_array('spam_score', $cNames, true)) {
                self::$pdo->exec('ALTER TABLE comments ADD COLUMN spam_score INTEGER NOT NULL DEFAULT 0');
            }
        } catch (\Throwable $e) {
            // tables may not exist yet
        }
        try {
            $columns = self::$pdo->query('PRAGMA table_info(posts)')->fetchAll();
            $names = array_map(static fn (array $row): string => (string) $row['name'], $columns);
            if (!in_array('source_url', $names, true)) {
                self::$pdo->exec("ALTER TABLE posts ADD COLUMN source_url TEXT NOT NULL DEFAULT ''");
            }
            if (!in_array('focus_keyword', $names, true)) {
                self::$pdo->exec("ALTER TABLE posts ADD COLUMN focus_keyword TEXT NOT NULL DEFAULT ''");
            }
            if (!in_array('robots', $names, true)) {
                self::$pdo->exec("ALTER TABLE posts ADD COLUMN robots TEXT NOT NULL DEFAULT ''");
            }
            if (!in_array('deleted_at', $names, true)) {
                self::$pdo->exec('ALTER TABLE posts ADD COLUMN deleted_at TEXT');
            }
            if (!in_array('author_id', $names, true)) {
                self::$pdo->exec('ALTER TABLE posts ADD COLUMN author_id INTEGER REFERENCES users(id) ON DELETE SET NULL');
            }
            if (!in_array('published_notified_at', $names, true)) {
                self::$pdo->exec('ALTER TABLE posts ADD COLUMN published_notified_at TEXT');
                self::$pdo->exec(
                    "UPDATE posts SET published_notified_at = COALESCE(published_at, created_at)
                     WHERE status = 'published' AND deleted_at IS NULL
                        AND (published_at IS NULL OR published_at <= tamio_now())"
                );
            }
        } catch (\Throwable $e) {
            // posts tablosu henüz yok; şema oluşturacak.
        }

        if (is_file($schemaFile)) {
            self::$pdo->exec((string) file_get_contents($schemaFile));
        }

        // Kategorilerin ebeveyn/alt kategori ilişkisi.
        $categoryColumns = self::$pdo->query('PRAGMA table_info(categories)')->fetchAll();
        $categoryNames = array_map(static fn (array $row): string => (string) $row['name'], $categoryColumns);
        if (!in_array('parent_id', $categoryNames, true)) {
            self::$pdo->exec('ALTER TABLE categories ADD COLUMN parent_id INTEGER REFERENCES categories(id) ON DELETE SET NULL');
        }
        self::$pdo->exec('CREATE INDEX IF NOT EXISTS idx_categories_parent ON categories (parent_id)');

        // Keep the full-text index in sync with existing rows.
        try {
            self::$pdo->exec("INSERT INTO posts_fts(posts_fts) VALUES ('rebuild')");
        } catch (\Throwable $e) {
            // FTS table may not exist yet; ignore.
        }
    }

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            throw new \RuntimeException('Veritabanı başlatılmadı.');
        }
        return self::$pdo;
    }

    public static function close(): void
    {
        self::$pdo = null;
    }
}
