<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Redirect
{
    /** @return list<array<string,mixed>> */
    public static function all(): array
    {
        $stmt = Database::pdo()->query('SELECT * FROM redirects ORDER BY created_at DESC, id DESC');
        return $stmt->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public static function findByOldPath(string $oldPath): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM redirects WHERE old_path = :old LIMIT 1');
        $stmt->execute([':old' => $oldPath]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function create(string $oldPath, string $newPath, int $statusCode = 301): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO redirects (old_path, new_path, status_code) VALUES (:old, :new, :status)
             ON CONFLICT(old_path) DO UPDATE SET new_path = excluded.new_path, status_code = excluded.status_code'
        );
        $stmt->execute([':old' => $oldPath, ':new' => $newPath, ':status' => $statusCode]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM redirects WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
