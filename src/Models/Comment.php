<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\PageCache;

final class Comment
{
    /** @return list<array<string, mixed>> */
    public static function approvedForPost(int $postId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT * FROM comments WHERE post_id = :post_id AND status = \'approved\' ORDER BY created_at ASC, id ASC'
        );
        $stmt->execute([':post_id' => $postId]);
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public static function all(?string $status = null): array
    {
        $sql = 'SELECT c.*, p.title AS post_title, p.slug AS post_slug FROM comments c JOIN posts p ON p.id = c.post_id';
        $params = [];
        if ($status !== null) {
            $sql .= ' WHERE c.status = :status';
            $params[':status'] = $status;
        }
        $sql .= ' ORDER BY c.created_at DESC, c.id DESC';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM comments WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function create(int $postId, string $name, string $email, string $url, string $content, string $ip = '', ?int $parentId = null): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO comments (post_id, parent_id, author_name, author_email, author_url, content, ip, status)
             VALUES (:post_id, :parent_id, :name, :email, :url, :content, :ip, \'pending\')'
        );
        $stmt->execute([
            ':post_id' => $postId,
            ':parent_id' => $parentId,
            ':name' => $name,
            ':email' => $email,
            ':url' => $url,
            ':content' => $content,
            ':ip' => $ip,
        ]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function setStatus(int $id, string $status): void
    {
        $current = Database::pdo()->prepare('SELECT status FROM comments WHERE id = :id');
        $current->execute([':id' => $id]);
        $previous = $current->fetchColumn();
        $stmt = Database::pdo()->prepare('UPDATE comments SET status = :status WHERE id = :id');
        $stmt->execute([':status' => $status, ':id' => $id]);
        if ($previous !== false && $previous !== $status && ($previous === 'approved' || $status === 'approved')) {
            PageCache::clearAll();
        }
    }

    public static function delete(int $id): void
    {
        $current = Database::pdo()->prepare('SELECT status FROM comments WHERE id = :id');
        $current->execute([':id' => $id]);
        $wasApproved = $current->fetchColumn() === 'approved';
        $stmt = Database::pdo()->prepare('DELETE FROM comments WHERE id = :id');
        $stmt->execute([':id' => $id]);
        if ($wasApproved) {
            PageCache::clearAll();
        }
    }

    public static function countPending(): int
    {
        return (int) Database::pdo()->query("SELECT COUNT(*) FROM comments WHERE status = 'pending'")->fetchColumn();
    }
}
