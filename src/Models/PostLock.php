<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Aynı yazıyı aynı anda açan kullanıcıları sezmek için kısa ömürlü düzenleme izi.
 */
final class PostLock
{
    private const WINDOW_SECONDS = 180;

    public static function touch(int $postId, int $userId, string $username): void
    {
        try {
            $stmt = Database::pdo()->prepare(
                'INSERT INTO post_locks (post_id, user_id, username, updated_at)
                 VALUES (:post_id, :user_id, :username, :updated_at)
                 ON CONFLICT(post_id, user_id) DO UPDATE SET username = excluded.username, updated_at = excluded.updated_at'
            );
            $stmt->execute([
                ':post_id' => $postId,
                ':user_id' => $userId,
                ':username' => mb_substr($username, 0, 80, 'UTF-8'),
                ':updated_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
            // Kilit tablosu yoksa düzenleme akışı bozulmasın.
        }
    }

    /** @return list<array{user_id:int, username:string, updated_at:string}> */
    public static function others(int $postId, int $currentUserId): array
    {
        try {
            $stmt = Database::pdo()->prepare(
                'SELECT user_id, username, updated_at FROM post_locks
                 WHERE post_id = :post_id AND user_id != :user_id AND updated_at >= :since
                 ORDER BY updated_at DESC'
            );
            $stmt->execute([
                ':post_id' => $postId,
                ':user_id' => $currentUserId,
                ':since' => date('Y-m-d H:i:s', time() - self::WINDOW_SECONDS),
            ]);
            return $stmt->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    public static function clear(int $postId, int $userId): void
    {
        try {
            $stmt = Database::pdo()->prepare('DELETE FROM post_locks WHERE post_id = :post_id AND user_id = :user_id');
            $stmt->execute([':post_id' => $postId, ':user_id' => $userId]);
        } catch (\Throwable) {
        }
    }
}
