<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\PageCache;
use App\Core\Database;
use App\Models\Post;
use App\Models\Webhook;

final class PublicationService
{
    /** @return array{published:int} */
    public static function processDue(int $limit = 100): array
    {
        $published = 0;
        foreach (Post::duePublicationIds($limit) as $postId) {
            if (self::processPost($postId)) {
                $published++;
            }
        }
        return ['published' => $published];
    }

    public static function processPost(int $postId): bool
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $post = Post::markPublicationNotified($postId);
            if ($post === null) {
                $pdo->rollBack();
                return false;
            }
            $url = url('/' . $post['slug']);
            Webhook::dispatch('post.published', [
                'id' => (int) $post['id'],
                'title' => (string) $post['title'],
                'slug' => (string) $post['slug'],
                'url' => $url,
            ]);
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            error_log('Scheduled publication dispatch failed: ' . $error->getMessage());
            return false;
        }

        PageCache::clearAll();
        IndexNowService::ping($url);
        return true;
    }
}
