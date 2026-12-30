<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * SQLite bağlantısı (PDO, hazırlanmış sorgular).
 */
final class Database
{
    private const SCHEMA_VERSION = 6;
    private static ?PDO $pdo = null;

    public static function init(string $path, string $schemaFile): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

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
        self::$pdo->exec('PRAGMA busy_timeout = 5000');
        self::$pdo->exec('PRAGMA journal_mode = WAL');
        self::$pdo->exec('PRAGMA synchronous = NORMAL');
        self::$pdo->exec('PRAGMA foreign_keys = ON');

        $version = (int) self::$pdo->query('PRAGMA user_version')->fetchColumn();
        if ($version >= self::SCHEMA_VERSION) {
            return;
        }

        // Eski veritabanları için sütun göçü (şema çalıştırmadan önce).
        try {
            $uCols = self::$pdo->query('PRAGMA table_info(users)')->fetchAll();
            if ($uCols !== []) {
                $uNames = array_map(static fn (array $r): string => (string) $r['name'], $uCols);
                foreach (['totp_secret TEXT', 'totp_enabled INTEGER NOT NULL DEFAULT 0', 'totp_backup_codes TEXT', 'password_reset_token TEXT', 'password_reset_expires TEXT', 'email_verified_at TEXT', 'verification_token TEXT', 'session_version INTEGER NOT NULL DEFAULT 0', 'failed_login_count INTEGER NOT NULL DEFAULT 0', 'locked_until TEXT', 'suspended_at TEXT', "display_name TEXT NOT NULL DEFAULT ''", "avatar TEXT NOT NULL DEFAULT ''", "bio TEXT NOT NULL DEFAULT ''", "social_links TEXT NOT NULL DEFAULT '{}'"] as $def) {
                    [$col] = explode(' ', $def, 2);
                    if (!in_array($col, $uNames, true)) {
                        self::$pdo->exec('ALTER TABLE users ADD COLUMN ' . $def);
                    }
                }
            }
            $cCols = self::$pdo->query('PRAGMA table_info(comments)')->fetchAll();
            if ($cCols !== []) {
                $cNames = array_map(static fn (array $r): string => (string) $r['name'], $cCols);
                if (!in_array('spam_score', $cNames, true)) {
                    self::$pdo->exec('ALTER TABLE comments ADD COLUMN spam_score INTEGER NOT NULL DEFAULT 0');
                }
            }
        } catch (\Throwable $e) {
            error_log('users/comments göçü atlandı: ' . $e->getMessage());
        }
        try {
            $columns = self::$pdo->query('PRAGMA table_info(posts)')->fetchAll();
            if ($columns !== []) {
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
                if (!in_array('is_headline', $names, true)) {
                    self::$pdo->exec('ALTER TABLE posts ADD COLUMN is_headline INTEGER NOT NULL DEFAULT 0');
                }
                if (!in_array('editor_note', $names, true)) {
                    self::$pdo->exec("ALTER TABLE posts ADD COLUMN editor_note TEXT NOT NULL DEFAULT ''");
                }
            }
        } catch (\Throwable $e) {
            error_log('posts sütun göçü atlandı: ' . $e->getMessage());
        }

        // media_meta source sütunu göçü.
        try {
            $mediaCols = self::$pdo->query('PRAGMA table_info(media_meta)')->fetchAll();
            $mediaNames = array_map(static fn (array $r): string => (string) $r['name'], $mediaCols);
            if ($mediaCols !== [] && !in_array('source', $mediaNames, true)) {
                self::$pdo->exec("ALTER TABLE media_meta ADD COLUMN source TEXT NOT NULL DEFAULT ''");
            }
        } catch (\Throwable $e) {
            error_log('media_meta göçü atlandı: ' . $e->getMessage());
        }

        // Eski posts tablosunda 'pending' durumu CHECK kısıtı yoksa tabloyu güvenli şekilde yeniden oluştur.
        $postsExists = (int) self::$pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name = 'posts'")->fetchColumn();
        if ($postsExists === 1) {
            $postsSql = (string) self::$pdo->query("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'posts'")->fetchColumn();
            if (!str_contains($postsSql, "'pending'") || str_contains($postsSql, 'CHECK (type IN')) {
                self::$pdo->exec('PRAGMA foreign_keys = OFF');
                try {
                    self::$pdo->beginTransaction();
                    self::$pdo->exec('CREATE TABLE posts_new (
                        id INTEGER PRIMARY KEY AUTOINCREMENT,
                        type TEXT NOT NULL DEFAULT \'post\',
                        title TEXT NOT NULL,
                        slug TEXT NOT NULL UNIQUE,
                        excerpt TEXT NOT NULL DEFAULT \'\',
                        content TEXT NOT NULL DEFAULT \'\',
                        category_id INTEGER REFERENCES categories(id) ON DELETE SET NULL,
                        status TEXT NOT NULL DEFAULT \'draft\' CHECK (status IN (\'draft\', \'pending\', \'published\')),
                        featured_image TEXT NOT NULL DEFAULT \'\',
                        is_headline INTEGER NOT NULL DEFAULT 0,
                        seo_title TEXT NOT NULL DEFAULT \'\',
                        seo_description TEXT NOT NULL DEFAULT \'\',
                        focus_keyword TEXT NOT NULL DEFAULT \'\',
                        robots TEXT NOT NULL DEFAULT \'\',
                        views INTEGER NOT NULL DEFAULT 0,
                        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                        updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                        published_at TEXT,
                        source_url TEXT NOT NULL DEFAULT \'\',
                        deleted_at TEXT,
                        author_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
                        published_notified_at TEXT,
                        editor_note TEXT NOT NULL DEFAULT \'\'
                    )');
                    self::$pdo->exec('INSERT INTO posts_new (id, type, title, slug, excerpt, content, category_id, status, featured_image, is_headline, seo_title, seo_description, focus_keyword, robots, views, created_at, updated_at, published_at, source_url, deleted_at, author_id, published_notified_at, editor_note)
                        SELECT id, type, title, slug, excerpt, content, category_id, status, featured_image, is_headline, seo_title, seo_description, focus_keyword, robots, views, created_at, updated_at, published_at, source_url, deleted_at, author_id, published_notified_at, editor_note FROM posts');
                    self::$pdo->exec('DROP TABLE posts');
                    self::$pdo->exec('ALTER TABLE posts_new RENAME TO posts');
                    self::$pdo->commit();
                } catch (\Throwable $e) {
                    if (self::$pdo->inTransaction()) {
                        self::$pdo->rollBack();
                    }
                    error_log('posts tablosu göçü başarısız: ' . $e->getMessage());
                } finally {
                    self::$pdo->exec('PRAGMA foreign_keys = ON');
                }
            }
        }

        // Eski yinelenen indeks ve tetikleyicileri temizle.
        self::$pdo->exec('DROP TRIGGER IF EXISTS posts_fts_au');
        self::$pdo->exec('DROP INDEX IF EXISTS idx_comments_post_status');
        self::$pdo->exec('DROP INDEX IF EXISTS idx_redirects_old_path');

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
            error_log('posts_fts rebuild atlandı: ' . $e->getMessage());
        }

        self::$pdo->exec('PRAGMA user_version = ' . self::SCHEMA_VERSION);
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
