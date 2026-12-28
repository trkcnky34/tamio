<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\PageCache;

final class Category
{
    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        $sql = "SELECT c.*, parent.name AS parent_name, (
                    SELECT COUNT(*) FROM posts p
                    WHERE p.category_id = c.id AND p.type = 'post' AND p.status = 'published'
                      AND p.deleted_at IS NULL AND (p.published_at IS NULL OR p.published_at <= tamio_now())
                ) AS post_count
                FROM categories c
                LEFT JOIN categories parent ON parent.id = c.parent_id
                ORDER BY COALESCE(parent.name, c.name) COLLATE NOCASE ASC,
                    (c.parent_id IS NOT NULL) ASC, c.name COLLATE NOCASE ASC";
        return Database::pdo()->query($sql)->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public static function findBySlug(string $slug): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM categories WHERE slug = :slug LIMIT 1');
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function uniqueSlug(string $slug, ?int $ignoreId = null): string
    {
        $base = $slug !== '' ? $slug : 'kategori';
        $candidate = $base;
        $i = 2;
        $pdo = Database::pdo();
        while (true) {
            $sql = 'SELECT id FROM categories WHERE slug = :slug';
            $params = [':slug' => $candidate];
            if ($ignoreId !== null) {
                $sql .= ' AND id != :id';
                $params[':id'] = $ignoreId;
            }
            $stmt = $pdo->prepare($sql . ' LIMIT 1');
            $stmt->execute($params);
            if ($stmt->fetch() === false) {
                return $candidate;
            }
            $candidate = $base . '-' . $i;
            $i++;
        }
    }

    public static function create(string $name, string $slug, string $description, ?int $parentId = null): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO categories (name, slug, description, parent_id) VALUES (:name, :slug, :description, :parent_id)'
        );
        $stmt->execute([':name' => $name, ':slug' => $slug, ':description' => $description, ':parent_id' => $parentId]);
        PageCache::clearAll();
        return (int) Database::pdo()->lastInsertId();
    }

    public static function update(int $id, string $name, string $slug, string $description, ?int $parentId = null): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE categories SET name = :name, slug = :slug, description = :description, parent_id = :parent_id WHERE id = :id'
        );
        $stmt->execute([':name' => $name, ':slug' => $slug, ':description' => $description, ':parent_id' => $parentId, ':id' => $id]);
        PageCache::clearAll();
    }

    public static function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);
        PageCache::clearAll();
    }
}
