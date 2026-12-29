<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class PageView
{
    public static function record(string $path, ?int $postId = null): void
    {
        try {
            $stmt = Database::pdo()->prepare('INSERT INTO page_views (path, post_id) VALUES (:path, :post_id)');
            $stmt->execute([':path' => $path, ':post_id' => $postId]);
        } catch (\Throwable $e) {
            // Never break page rendering.
        }
    }

    /** @return array{total:int, today:int, topPosts: list<array<string,mixed>>} */
    public static function summary(int $limit = 5): array
    {
        $pdo = Database::pdo();
        $total = (int) $pdo->query('SELECT COUNT(*) FROM page_views')->fetchColumn();
        $today = (int) $pdo->query("SELECT COUNT(*) FROM page_views WHERE created_at >= date('now')")->fetchColumn();
        $stmt = $pdo->prepare(
            "SELECT p.id, p.title, p.slug, COUNT(v.id) AS views
             FROM page_views v
             JOIN posts p ON p.id = v.post_id
             WHERE v.post_id IS NOT NULL
               AND p.type = 'post'
               AND p.status = 'published'
               AND p.deleted_at IS NULL
               AND (p.published_at IS NULL OR p.published_at <= tamio_now())
             GROUP BY p.id
             ORDER BY views DESC
             LIMIT :limit"
        );
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        $topPosts = $stmt->fetchAll();
        return ['total' => $total, 'today' => $today, 'topPosts' => $topPosts];
    }
}
