<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class BotRun
{
    /** @return list<array<string, mixed>> */
    public static function latest(int $limit = 20): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT * FROM bot_runs ORDER BY created_at DESC, id DESC LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM bot_runs WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function start(): int
    {
        $pdo = Database::pdo();
        $pdo->prepare(
            "UPDATE bot_runs SET status = 'error', message = 'İşlem kesintiye uğradı.', finished_at = :finished_at WHERE status = 'running'"
        )->execute([':finished_at' => date('Y-m-d H:i:s')]);
        $stmt = $pdo->prepare("INSERT INTO bot_runs (status) VALUES ('running')");
        $stmt->execute();
        return (int) $pdo->lastInsertId();
    }

    public static function finish(int $id, string $status, int $fetched, int $generated, int $skipped, string $errors, string $message): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE bot_runs SET status = :status, fetched = :fetched, generated = :generated,
                skipped = :skipped, errors = :errors, message = :message, finished_at = :finished_at
             WHERE id = :id'
        );
        $stmt->execute([
            ':status' => $status,
            ':fetched' => $fetched,
            ':generated' => $generated,
            ':skipped' => $skipped,
            ':errors' => $errors,
            ':message' => $message,
            ':finished_at' => date('Y-m-d H:i:s'),
            ':id' => $id,
        ]);
    }
}
