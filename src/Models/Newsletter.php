<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Bülten aboneleri ve gönderim kampanyaları.
 * Abone durumları: pending (onay bekliyor), confirmed (onaylı), unsubscribed (ayrıldı).
 */
final class Newsletter
{
    public const DEFAULT_CONSENT = 'E-posta adresimin bülten gönderimleri için kullanılacağını okudum ve kabul ediyorum.';
    public const STATUSES = [
        'pending' => 'Onay bekliyor',
        'confirmed' => 'Onaylı',
        'unsubscribed' => 'Ayrıldı',
    ];
    public const CAMPAIGN_STATUSES = [
        'draft' => 'Taslak',
        'sending' => 'Gönderiliyor',
        'sent' => 'Gönderildi',
        'cancelled' => 'İptal edildi',
    ];

    public static function consentText(): string
    {
        $text = trim(setting('newsletter_consent_text', ''));
        return $text !== '' ? $text : self::DEFAULT_CONSENT;
    }

    /** @return array<string, mixed>|null */
    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM newsletter_subscribers WHERE LOWER(email) = LOWER(:email) LIMIT 1');
        $stmt->execute([':email' => trim($email)]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public static function findByToken(string $token): ?array
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return null;
        }
        $stmt = Database::pdo()->prepare('SELECT * FROM newsletter_subscribers WHERE token = :token LIMIT 1');
        $stmt->execute([':token' => $token]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Yeni abone ekler veya bekleyen/ayrılmış kaydı yeni onay bağlantısı için yeniler.
     *
     * @return array{status: string, token: string}
     */
    public static function subscribe(string $email, string $consentText, string $ip): array
    {
        $email = strtolower(trim($email));
        $token = bin2hex(random_bytes(32));
        $existing = self::findByEmail($email);
        if ($existing !== null && (string) $existing['status'] === 'confirmed') {
            return ['status' => 'confirmed', 'token' => (string) $existing['token']];
        }
        $now = date('Y-m-d H:i:s');
        if ($existing !== null) {
            $stmt = Database::pdo()->prepare(
                "UPDATE newsletter_subscribers
                 SET status = 'pending', token = :token, consent_text = :consent, ip = :ip,
                     created_at = :now, confirmed_at = NULL, unsubscribed_at = NULL
                 WHERE id = :id"
            );
            $stmt->execute([
                ':token' => $token,
                ':consent' => $consentText,
                ':ip' => $ip,
                ':now' => $now,
                ':id' => (int) $existing['id'],
            ]);
        } else {
            $stmt = Database::pdo()->prepare(
                "INSERT INTO newsletter_subscribers (email, status, token, consent_text, ip, created_at)
                 VALUES (:email, 'pending', :token, :consent, :ip, :now)"
            );
            $stmt->execute([
                ':email' => $email,
                ':token' => $token,
                ':consent' => $consentText,
                ':ip' => $ip,
                ':now' => $now,
            ]);
        }
        return ['status' => 'pending', 'token' => $token];
    }

    public static function confirm(int $id): void
    {
        $stmt = Database::pdo()->prepare("UPDATE newsletter_subscribers SET status = 'confirmed', confirmed_at = :now WHERE id = :id AND status != 'confirmed'");
        $stmt->execute([':now' => date('Y-m-d H:i:s'), ':id' => $id]);
    }

    public static function unsubscribe(int $id): void
    {
        $stmt = Database::pdo()->prepare("UPDATE newsletter_subscribers SET status = 'unsubscribed', unsubscribed_at = :now WHERE id = :id");
        $stmt->execute([':now' => date('Y-m-d H:i:s'), ':id' => $id]);
    }

    /** @return list<array<string, mixed>> */
    public static function all(?string $status = null, int $limit = 500): array
    {
        $limit = max(1, min(2000, $limit));
        if ($status !== null && isset(self::STATUSES[$status])) {
            $stmt = Database::pdo()->prepare('SELECT * FROM newsletter_subscribers WHERE status = :status ORDER BY id DESC LIMIT :limit');
            $stmt->bindValue(':status', $status);
            $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        }
        $stmt = Database::pdo()->prepare('SELECT * FROM newsletter_subscribers ORDER BY id DESC LIMIT :limit');
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return array{all:int, pending:int, confirmed:int, unsubscribed:int} */
    public static function counts(): array
    {
        $row = Database::pdo()->query(
            "SELECT
                COUNT(*) AS all_count,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
                SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed_count,
                SUM(CASE WHEN status = 'unsubscribed' THEN 1 ELSE 0 END) AS unsubscribed_count
             FROM newsletter_subscribers"
        )->fetch();
        return [
            'all' => (int) ($row['all_count'] ?? 0),
            'pending' => (int) ($row['pending_count'] ?? 0),
            'confirmed' => (int) ($row['confirmed_count'] ?? 0),
            'unsubscribed' => (int) ($row['unsubscribed_count'] ?? 0),
        ];
    }

    public static function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM newsletter_subscribers WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /** @return list<array<string, mixed>> */
    public static function exportRows(): array
    {
        return Database::pdo()->query('SELECT * FROM newsletter_subscribers ORDER BY id ASC')->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public static function campaigns(): array
    {
        return Database::pdo()->query('SELECT * FROM newsletter_campaigns ORDER BY id DESC LIMIT 50')->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public static function findCampaign(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM newsletter_campaigns WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function createCampaign(string $subject, string $body): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO newsletter_campaigns (subject, body, status, total_count, created_at) VALUES (:subject, :body, :status, :total, :now)'
        );
        $stmt->execute([
            ':subject' => $subject,
            ':body' => $body,
            ':status' => 'draft',
            ':total' => self::confirmedCount(),
            ':now' => date('Y-m-d H:i:s'),
        ]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function startCampaign(int $id): void
    {
        $stmt = Database::pdo()->prepare(
            "UPDATE newsletter_campaigns SET status = 'sending', started_at = :now, total_count = :total, last_subscriber_id = 0, sent_count = 0, failed_count = 0
             WHERE id = :id AND status = 'draft'"
        );
        $stmt->execute([':now' => date('Y-m-d H:i:s'), ':total' => self::confirmedCount(), ':id' => $id]);
    }

    /** @return list<array<string, mixed>> */
    public static function recipientsAfter(int $lastId, int $limit): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT id, email, token FROM newsletter_subscribers
             WHERE status = 'confirmed' AND id > :last_id ORDER BY id ASC LIMIT :limit"
        );
        $stmt->bindValue(':last_id', max(0, $lastId), \PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, $limit), \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function updateProgress(int $id, int $lastId, int $sentInc, int $failedInc, string $status): void
    {
        $finished = $status === 'sent' ? date('Y-m-d H:i:s') : null;
        $stmt = Database::pdo()->prepare(
            'UPDATE newsletter_campaigns
             SET last_subscriber_id = :last_id, sent_count = sent_count + :sent, failed_count = failed_count + :failed,
                 status = :status, finished_at = :finished
             WHERE id = :id'
        );
        $stmt->execute([
            ':last_id' => $lastId,
            ':sent' => $sentInc,
            ':failed' => $failedInc,
            ':status' => $status,
            ':finished' => $finished,
            ':id' => $id,
        ]);
    }

    public static function cancelCampaign(int $id): void
    {
        $stmt = Database::pdo()->prepare("UPDATE newsletter_campaigns SET status = 'cancelled', finished_at = :now WHERE id = :id AND status IN ('draft', 'sending')");
        $stmt->execute([':now' => date('Y-m-d H:i:s'), ':id' => $id]);
    }

    public static function confirmedCount(): int
    {
        return (int) Database::pdo()->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'confirmed'")->fetchColumn();
    }

    public static function logError(int $campaignId, string $email, string $error): void
    {
        $clean = str_replace(["\r", "\n", "\0"], ' ', trim($error));
        $line = '[' . date('c') . '] campaign=' . $campaignId . ' to=' . $email . ' error=' . $clean . "\n";
        $path = self::logPath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($path, $line, FILE_APPEND | LOCK_EX);
    }

    public static function logPath(): string
    {
        $dir = getenv('TAMIO_STORAGE_DIR');
        if (!is_string($dir) || $dir === '') {
            $dir = dirname((string) config('db_path', ROOT_PATH . '/storage/database.sqlite'));
        }
        return rtrim($dir, '/\\') . '/newsletter-error.log';
    }

    /** @return list<string> */
    public static function recentErrors(int $limit = 5): array
    {
        $path = self::logPath();
        if (!is_file($path)) {
            return [];
        }
        $content = (string) @file_get_contents($path);
        $lines = array_values(array_filter(explode("\n", $content), static fn (string $line): bool => trim($line) !== ''));
        $lines = array_slice($lines, -max(1, $limit));
        return array_map(static fn (string $line): string => mb_substr(trim($line), 0, 400, 'UTF-8'), $lines);
    }
}
