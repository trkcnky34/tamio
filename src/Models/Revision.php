<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Revision
{
    /** @return list<array<string, mixed>> */
    public static function forPost(int $postId, int $limit = 20): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT * FROM post_revisions WHERE post_id = :id ORDER BY created_at DESC, id DESC LIMIT :limit'
        );
        $stmt->bindValue(':id', $postId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function create(int $postId, string $title, string $content, string $excerpt): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO post_revisions (post_id, title, content, excerpt) VALUES (:post_id, :title, :content, :excerpt)'
        );
        $stmt->execute([
            ':post_id' => $postId,
            ':title' => $title,
            ':content' => $content,
            ':excerpt' => $excerpt,
        ]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM post_revisions WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }
}
