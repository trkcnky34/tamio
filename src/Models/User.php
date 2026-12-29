<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class User
{
    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        $stmt = Database::pdo()->query('SELECT id, username, email, role, created_at FROM users ORDER BY id ASC');
        return $stmt->fetchAll();
    }

    public static function updateRole(int $id, string $role): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET role = :role WHERE id = :id');
        $stmt->execute([':role' => $role, ':id' => $id]);
    }

    /** @return array<string, mixed>|null */
    public static function findByUsername(string $username): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE username = :username LIMIT 1');
        $stmt->execute([':username' => $username]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function updatePassword(int $id, string $hash, bool $invalidateSessions = true): void
    {
        $sql = 'UPDATE users SET password_hash = :hash';
        if ($invalidateSessions) {
            $sql .= ', session_version = session_version + 1';
        }
        $sql .= ' WHERE id = :id';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([':hash' => $hash, ':id' => $id]);
    }

    public static function setResetToken(int $id, string $token, string $expires): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET password_reset_token = :token, password_reset_expires = :expires WHERE id = :id');
        $stmt->execute([':token' => hash('sha256', $token), ':expires' => $expires, ':id' => $id]);
    }

    public static function findByResetToken(string $token): ?array
    {
        $stmt = Database::pdo()->prepare("SELECT * FROM users WHERE password_reset_token = :token AND password_reset_expires > datetime('now') LIMIT 1");
        $stmt->execute([':token' => hash('sha256', $token)]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function clearResetToken(int $id): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET password_reset_token = NULL, password_reset_expires = NULL WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public static function updateEmail(int $id, string $email): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET email = :email WHERE id = :id');
        $stmt->execute([':email' => $email, ':id' => $id]);
    }

    public static function updateTotp(int $id, ?string $secret, bool $enabled, ?string $backupCodesJson = null): void
    {
        $sql = 'UPDATE users SET totp_secret = :secret, totp_enabled = :enabled';
        $params = [':secret' => $secret, ':enabled' => $enabled ? 1 : 0, ':id' => $id];
        if ($backupCodesJson !== null) {
            $sql .= ', totp_backup_codes = :codes';
            $params[':codes'] = $backupCodesJson;
        }
        $sql .= ' WHERE id = :id';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
    }

    public static function clearBackupCodes(int $id): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET totp_backup_codes = NULL WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public static function recordFailedLogin(int $id): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET failed_login_count = failed_login_count + 1 WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = self::find($id);
        if ($row !== null && (int) ($row['failed_login_count'] ?? 0) >= 5) {
            $stmt = Database::pdo()->prepare("UPDATE users SET locked_until = datetime('now', '+15 minutes') WHERE id = :id");
            $stmt->execute([':id' => $id]);
        }
    }

    public static function clearFailedLogin(int $id): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET failed_login_count = 0, locked_until = NULL WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public static function create(string $username, string $email, string $password, string $role = 'admin'): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO users (username, email, password_hash, role)
             VALUES (:username, :email, :hash, :role)'
        );
        $stmt->execute([
            ':username' => $username,
            ':email' => $email,
            ':hash' => password_hash($password, PASSWORD_DEFAULT),
            ':role' => $role,
        ]);
        return (int) Database::pdo()->lastInsertId();
    }
}
