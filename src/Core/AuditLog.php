<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Auth;
use App\Core\Database;

final class AuditLog
{
    public static function record(string $action, string $targetType = '', ?int $targetId = null, string $detail = ''): void
    {
        try {
            $user = Auth::user();
            $stmt = Database::pdo()->prepare(
                'INSERT INTO audit_log (user_id, username, action, target_type, target_id, detail) VALUES (:uid, :uname, :action, :ttype, :tid, :detail)'
            );
            $stmt->execute([
                ':uid' => $user !== null ? (int) $user['id'] : null,
                ':uname' => $user !== null ? (string) $user['username'] : '',
                ':action' => $action,
                ':ttype' => $targetType,
                ':tid' => $targetId,
                ':detail' => $detail,
            ]);
        } catch (\Throwable $e) {
            // Audit logging must never break the request.
        }
    }

    /** @return list<array<string, mixed>> */
    public static function recent(int $limit = 100): array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM audit_log ORDER BY id DESC LIMIT :limit');
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
