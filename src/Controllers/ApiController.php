<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Models\ContentType;
use App\Models\Post;

final class ApiController
{
    private static function authenticate(): bool
    {
        $header = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
        if (!preg_match('/^Bearer\s+(.+)$/i', $header, $m)) {
            return false;
        }
        $hash = hash('sha256', trim($m[1]));
        $stmt = Database::pdo()->prepare('SELECT id FROM api_tokens WHERE token_hash = :hash LIMIT 1');
        $stmt->execute([':hash' => $hash]);
        $row = $stmt->fetch();
        if ($row === false) {
            return false;
        }
        $stmt = Database::pdo()->prepare('UPDATE api_tokens SET last_used_at = datetime("now") WHERE id = :id');
        $stmt->execute([':id' => (int) $row['id']]);
        return true;
    }

    public function posts(): void
    {
        if (!self::authenticate()) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Unauthorized']);
            return;
        }
        $items = Post::paginate('post', 1, 50, null, 'published')['items'];
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['posts' => $items], JSON_UNESCAPED_UNICODE);
    }

    public function show(string $slug): void
    {
        if (!self::authenticate()) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Unauthorized']);
            return;
        }
        $post = Post::findBySlug($slug);
        header('Content-Type: application/json; charset=utf-8');
        if ($post === null) {
            http_response_code(404);
            echo json_encode(['error' => 'Not found']);
            return;
        }
        $payload = ['post' => $post];
        if (ContentType::isCustom((string) $post['type'])) {
            $payload['fields'] = ContentType::values((int) $post['id']);
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    }

    public function contentType(string $slug): void
    {
        if (!self::authenticate()) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Unauthorized']);
            return;
        }
        $type = ContentType::find($slug);
        header('Content-Type: application/json; charset=utf-8');
        if ($type === null) {
            http_response_code(404);
            echo json_encode(['error' => 'Not found']);
            return;
        }
        $items = [];
        foreach (Post::paginate($type['slug'], 1, 50, null, 'published')['items'] as $post) {
            $post['fields'] = ContentType::values((int) $post['id']);
            $items[] = $post;
        }
        echo json_encode(['type' => $type, 'fields' => ContentType::fields($type['slug']), 'items' => $items], JSON_UNESCAPED_UNICODE);
    }
}
