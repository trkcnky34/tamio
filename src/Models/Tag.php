<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\PageCache;

final class Tag
{
    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        return Database::pdo()->query('SELECT * FROM tags ORDER BY name COLLATE NOCASE ASC')->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM tags WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function findBySlug(string $slug): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM tags WHERE slug = :slug LIMIT 1');
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function uniqueSlug(string $slug): string
    {
        $base = $slug !== '' ? $slug : 'etiket';
        $candidate = $base;
        $i = 2;
        $pdo = Database::pdo();
        while (true) {
            $stmt = $pdo->prepare('SELECT id FROM tags WHERE slug = :slug LIMIT 1');
            $stmt->execute([':slug' => $candidate]);
            if ($stmt->fetch() === false) {
                return $candidate;
            }
            $candidate = $base . '-' . $i;
            $i++;
        }
    }

    public static function create(string $name, string $slug): int
    {
        $stmt = Database::pdo()->prepare('INSERT INTO tags (name, slug) VALUES (:name, :slug)');
        $stmt->execute([':name' => $name, ':slug' => $slug]);
        return (int) Database::pdo()->lastInsertId();
    }

    /** @return list<array<string, mixed>> */
    public static function forPost(int $postId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT t.* FROM tags t JOIN post_tags pt ON pt.tag_id = t.id WHERE pt.post_id = :post_id ORDER BY t.name COLLATE NOCASE ASC'
        );
        $stmt->execute([':post_id' => $postId]);
        return $stmt->fetchAll();
    }

    /** @return list<int> */
    public static function idsForPost(int $postId): array
    {
        $stmt = Database::pdo()->prepare('SELECT tag_id FROM post_tags WHERE post_id = :post_id');
        $stmt->execute([':post_id' => $postId]);
        return array_map(static fn (array $r): int => (int) $r['tag_id'], $stmt->fetchAll());
    }

    public static function syncPost(int $postId, array $tagIds): void
    {
        $pdo = Database::pdo();
        $pdo->prepare('DELETE FROM post_tags WHERE post_id = :post_id')->execute([':post_id' => $postId]);
        $stmt = $pdo->prepare('INSERT OR IGNORE INTO post_tags (post_id, tag_id) VALUES (:post_id, :tag_id)');
        foreach ($tagIds as $tagId) {
            $stmt->execute([':post_id' => $postId, ':tag_id' => (int) $tagId]);
        }
        PageCache::clearAll();
    }

    /** @return list<array<string, mixed>> */
    public static function postsByTag(int $tagId, int $limit = 20): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM posts p
             JOIN post_tags pt ON pt.post_id = p.id
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE pt.tag_id = :tag_id AND p.type = \'post\' AND p.status = \'published\'
               AND p.deleted_at IS NULL AND (p.published_at IS NULL OR p.published_at <= tamio_now())
             ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':tag_id', $tagId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
