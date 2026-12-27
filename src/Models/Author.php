<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Author
{
    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        return Database::pdo()->query('SELECT * FROM authors ORDER BY name COLLATE NOCASE ASC')->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM authors WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function uniqueSlug(string $slug, ?int $ignoreId = null): string
    {
        $base = $slug !== '' ? $slug : 'yazar';
        $candidate = $base;
        $i = 2;
        $pdo = Database::pdo();
        while (true) {
            $sql = 'SELECT id FROM authors WHERE slug = :slug';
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

    public static function create(string $name, string $slug, string $bio, string $style): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO authors (name, slug, bio, style) VALUES (:name, :slug, :bio, :style)'
        );
        $stmt->execute([':name' => $name, ':slug' => $slug, ':bio' => $bio, ':style' => $style]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function update(int $id, string $name, string $slug, string $bio, string $style): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE authors SET name = :name, slug = :slug, bio = :bio, style = :style WHERE id = :id'
        );
        $stmt->execute([':name' => $name, ':slug' => $slug, ':bio' => $bio, ':style' => $style, ':id' => $id]);
    }

    public static function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM authors WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
