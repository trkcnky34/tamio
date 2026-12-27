<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Security;
use App\Models\Post;

final class LinkCheckService
{
    public static function enqueueFromContent(): int
    {
        $pdo = Database::pdo();
        $stmt = $pdo->query("SELECT title, content FROM posts WHERE status = 'published' AND deleted_at IS NULL
            AND (published_at IS NULL OR published_at <= tamio_now())");
        $insert = $pdo->prepare('INSERT INTO link_checks (url, source_title) VALUES (:url, :title)
            ON CONFLICT(url) DO UPDATE SET source_title = excluded.source_title');
        $count = 0;
        foreach ($stmt->fetchAll() as $post) {
            preg_match_all('/<a\b[^>]*href\s*=\s*["\']([^"\']+)["\']/i', (string) $post['content'], $matches);
            foreach ($matches[1] ?? [] as $href) {
                $url = trim(html_entity_decode((string) $href, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($url === '' || str_starts_with($url, '#') || preg_match('/^(mailto|tel|javascript):/i', $url)) {
                    continue;
                }
                if (!preg_match('#^https?://#i', $url)) {
                    $url = url('/' . ltrim($url, '/'));
                }
                if (!Security::isSafeExternalUrl($url, ['http', 'https'])) {
                    continue;
                }
                $insert->execute([':url' => $url, ':title' => (string) $post['title']]);
                $count++;
            }
        }
        return $count;
    }

    /** @return array{checked:int,failed:int} */
    public static function process(int $limit = 10): array
    {
        $pdo = Database::pdo();
        $select = $pdo->prepare('SELECT url FROM link_checks ORDER BY checked_at IS NOT NULL, queued_at ASC LIMIT :limit');
        $select->bindValue(':limit', max(1, min(50, $limit)), \PDO::PARAM_INT);
        $select->execute();
        $update = $pdo->prepare('UPDATE link_checks SET status_code = :status, checked_at = :checked, last_error = :error, queued_at = CURRENT_TIMESTAMP WHERE url = :url');
        $checked = $failed = 0;
        foreach ($select->fetchAll() as $row) {
            $url = (string) $row['url'];
            $status = 0;
            $error = '';
            try {
                if (!Security::isSafeExternalUrl($url, ['http', 'https'])) {
                    throw new \RuntimeException('Unsafe URL');
                }
                $context = stream_context_create(['http' => ['method' => 'HEAD', 'timeout' => 3, 'ignore_errors' => true, 'follow_location' => 0, 'header' => "User-Agent: TamioLinkCheck/1.0\r\n"], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
                @file_get_contents($url, false, $context);
                $headers = $http_response_header ?? [];
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', (string) ($headers[0] ?? ''), $match) === 1) {
                    $status = (int) $match[1];
                }
                if ($status === 405 || $status === 501) {
                    $context = stream_context_create(['http' => ['method' => 'GET', 'timeout' => 3, 'ignore_errors' => true, 'follow_location' => 0, 'header' => "Range: bytes=0-0\r\nUser-Agent: TamioLinkCheck/1.0\r\n"], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
                    @file_get_contents($url, false, $context, 0, 1);
                    $headers = $http_response_header ?? [];
                    $status = preg_match('#^HTTP/\S+\s+(\d{3})#', (string) ($headers[0] ?? ''), $match) === 1 ? (int) $match[1] : 0;
                }
                if ($status === 0) {
                    $error = 'No HTTP response';
                } elseif ($status >= 400) {
                    $error = 'HTTP error';
                }
            } catch (\Throwable $exception) {
                $error = $exception->getMessage();
            }
            $update->execute([':status' => $status, ':checked' => date('Y-m-d H:i:s'), ':error' => $error, ':url' => $url]);
            $checked++;
            if ($status === 0 || $status >= 400) {
                $failed++;
            }
        }
        return ['checked' => $checked, 'failed' => $failed];
    }

    /** @return list<array<string, mixed>> */
    public static function results(int $limit = 200): array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM link_checks ORDER BY checked_at IS NULL DESC, status_code >= 400 DESC, queued_at DESC LIMIT :limit');
        $stmt->bindValue(':limit', max(1, min(500, $limit)), \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
