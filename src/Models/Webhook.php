<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\HttpClient;

final class Webhook
{
    public const MAX_ATTEMPTS = 5;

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
        $json = (string) json_encode(['event' => $event, 'data' => $payload], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        foreach ($hooks->fetchAll() as $hook) {
            $stmt = Database::pdo()->prepare(
                'INSERT INTO webhook_queue (webhook_id, event, payload, next_retry_at) VALUES (:wid, :event, :payload, CURRENT_TIMESTAMP)'
            );
            $stmt->execute([
                ':wid' => (int) $hook['id'],
                ':event' => $event,
                ':payload' => $json,
            ]);
        }
    }

    /** @return list<array<string,mixed>> */
    public static function queue(int $limit = 100): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT q.* FROM webhook_queue q ORDER BY q.id DESC LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return array{processed:int,sent:int,failed:int} */
    public static function processQueue(int $limit = 20): array
    {
        $now = date('Y-m-d H:i:s');
        $pdo = Database::pdo();
        $recover = $pdo->prepare(
            "UPDATE webhook_queue SET status = CASE WHEN attempts >= :max THEN 'failed' ELSE 'pending' END
             WHERE status = 'processing' AND next_retry_at <= :now"
        );
        $recover->execute([':max' => self::MAX_ATTEMPTS, ':now' => $now]);

        $stmt = Database::pdo()->prepare(
            "SELECT q.*, w.url, w.secret, w.active FROM webhook_queue q JOIN webhooks w ON w.id = q.webhook_id
             WHERE q.status IN ('pending','failed') AND q.attempts < :max AND q.next_retry_at <= :now
             ORDER BY q.id ASC LIMIT :limit"
        );
        $stmt->bindValue(':max', self::MAX_ATTEMPTS, \PDO::PARAM_INT);
        $stmt->bindValue(':now', $now);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        $processed = 0;
        $sent = 0;
        $failed = 0;
        foreach ($rows as $row) {
            $claim = $pdo->prepare(
                "UPDATE webhook_queue SET status = 'processing', attempts = attempts + 1,
                    next_retry_at = datetime(:lease_until)
                 WHERE id = :id AND status = :status AND attempts = :attempts
                    AND attempts < :max AND next_retry_at <= :now"
            );
            $claim->execute([
                ':lease_until' => date('Y-m-d H:i:s', time() + 300),
                ':id' => (int) $row['id'],
                ':status' => (string) $row['status'],
                ':attempts' => (int) $row['attempts'],
                ':max' => self::MAX_ATTEMPTS,
                ':now' => $now,
            ]);
            if ($claim->rowCount() !== 1) {
                continue;
            }
            $processed++;
            $attempts = (int) $row['attempts'] + 1;
            $headers = [];
            $payload = (string) $row['payload'];
            if (!empty($row['secret'])) {
                $headers['X-Tamio-Signature'] = hash_hmac('sha256', $payload, (string) $row['secret']);
            }
            $result = null;
            if ((int) $row['active'] === 1) {
                $result = HttpClient::post((string) $row['url'], $headers, $payload, 5, 0);
            }
            if ($result !== null) {
                $upd = Database::pdo()->prepare(
                    "UPDATE webhook_queue SET status = 'sent', last_error = '' WHERE id = :id AND status = 'processing'"
                );
                $upd->execute([':id' => (int) $row['id']]);
                $sent++;
                continue;
            }
            $status = $attempts >= self::MAX_ATTEMPTS ? 'failed' : 'pending';
            $minutes = min(60, (int) pow(2, $attempts));
            $next = date('Y-m-d H:i:s', strtotime("+{$minutes} minutes"));
            $upd = Database::pdo()->prepare(
                "UPDATE webhook_queue SET status = :s, next_retry_at = :n, last_error = :e
                 WHERE id = :id AND status = 'processing'"
            );
            $upd->execute([
                ':s' => $status,
                ':n' => $next,
                ':e' => 'delivery failed',
                ':id' => (int) $row['id'],
            ]);
            $failed++;
        }
        return ['processed' => $processed, 'sent' => $sent, 'failed' => $failed];
    }

    public static function retry(int $queueId): bool
    {
        $stmt = Database::pdo()->prepare(
            "UPDATE webhook_queue SET status = 'pending', attempts = 0,
                next_retry_at = CURRENT_TIMESTAMP, last_error = ''
             WHERE id = :id AND status = 'failed'"
        );
        $stmt->execute([':id' => $queueId]);
        return $stmt->rowCount() === 1;
    }

    public static function pruneQueue(): int
    {
        $stmt = Database::pdo()->prepare(
            "DELETE FROM webhook_queue
             WHERE (status = 'sent' AND created_at < datetime('now', '-30 days'))
                OR (status = 'failed' AND created_at < datetime('now', '-90 days'))"
        );
        $stmt->execute();
        return $stmt->rowCount();
    }
}
