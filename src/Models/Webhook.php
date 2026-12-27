<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\HttpClient;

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
            $json = (string) json_encode(['event' => $event, 'data' => $payload], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $headers = [];
            if (!empty($hook['secret'])) {
                // İmza, gönderilen gövdenin birebir baytları üzerinden hesaplanır.
                $headers['X-Tamio-Signature'] = hash_hmac('sha256', $json, (string) $hook['secret']);
            }
            HttpClient::post((string) $hook['url'], $headers, $json, 5, 0);
        }
    }
}
