<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Source
{
    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        $sql = 'SELECT s.*, c.name AS category_name, a.name AS author_name
                FROM sources s
                LEFT JOIN categories c ON c.id = s.category_id
                LEFT JOIN authors a ON a.id = s.author_id
                ORDER BY s.name COLLATE NOCASE ASC';
        return Database::pdo()->query($sql)->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM sources WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @return list<array<string, mixed>> */
    public static function enabled(): array
    {
        return Database::pdo()->query('SELECT * FROM sources WHERE enabled = 1 ORDER BY id ASC')->fetchAll();
    }

    public static function create(string $name, string $kind, string $url, ?int $categoryId, ?int $authorId, bool $enabled): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO sources (name, kind, url, category_id, author_id, enabled)
             VALUES (:name, :kind, :url, :category_id, :author_id, :enabled)'
        );
        $stmt->execute([
            ':name' => $name,
            ':kind' => $kind,
            ':url' => $url,
            ':category_id' => $categoryId,
            ':author_id' => $authorId,
            ':enabled' => $enabled ? 1 : 0,
        ]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function update(int $id, string $name, string $kind, string $url, ?int $categoryId, ?int $authorId, bool $enabled): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE sources SET name = :name, kind = :kind, url = :url, category_id = :category_id,
                author_id = :author_id, enabled = :enabled WHERE id = :id'
        );
        $stmt->execute([
            ':name' => $name,
            ':kind' => $kind,
            ':url' => $url,
            ':category_id' => $categoryId,
            ':author_id' => $authorId,
            ':enabled' => $enabled ? 1 : 0,
            ':id' => $id,
        ]);
    }

    public static function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM sources WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
