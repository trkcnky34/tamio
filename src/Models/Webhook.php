<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Webhook
{
    /** @return list<array<string,mixed>> */
    public static function all(): array
    {
        return Database::pdo()->query('SELECT * FROM webhooks ORDER BY id DESC')->fetchAll();
    }

    public static function create(string $url, string $event, string $secret = ''): int
    {
        $stmt = Database::pdo()->prepare('INSERT INTO webhooks (url, event, secret) VALUES (:url, :event, :secret)');
        $stmt->execute([':url' => $url, ':event' => $event, ':secret' => $secret]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM webhooks WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public static function dispatch(string $event, array $payload): void
    {
        $hooks = Database::pdo()->prepare('SELECT * FROM webhooks WHERE active = 1 AND event = :event');
        $hooks->execute([':event' => $event]);
        foreach ($hooks->fetchAll() as $hook) {
            $body = json_encode(['event' => $event, 'data' => $payload], JSON_UNESCAPED_UNICODE);
            $headers = "Content-Type: application/json\r\n";
            if (!empty($hook['secret'])) {
                $headers .= 'X-Tamio-Signature: ' . hash_hmac('sha256', (string) $body, (string) $hook['secret']) . "\r\n";
            }
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => $headers,
                    'content' => $body,
                    'timeout' => 5,
                    'ignore_errors' => true,
                ],
            ]);
            @file_get_contents((string) $hook['url'], false, $context);
        }
    }
}
