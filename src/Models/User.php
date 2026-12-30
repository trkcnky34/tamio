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
        $stmt = Database::pdo()->query('SELECT id, username, display_name, email, role, created_at, suspended_at FROM users ORDER BY id ASC');
        return $stmt->fetchAll();
    }

    /** Askıya alınmış kullanıcı oturum açamaz ve herkese açık yazar sayfası gösterilmez. */
    public static function isSuspended(array $user): bool
    {
        return trim((string) ($user['suspended_at'] ?? '')) !== '';
    }

    public static function countActiveAdmins(): int
    {
        $stmt = Database::pdo()->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND (suspended_at IS NULL OR suspended_at = '')");
        return (int) $stmt->fetchColumn();
    }

    public static function suspend(int $id): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET suspended_at = :now, session_version = session_version + 1 WHERE id = :id');
        $stmt->execute([':now' => date('Y-m-d H:i:s'), ':id' => $id]);
    }

    public static function activate(int $id): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET suspended_at = NULL WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public static function invalidateSessions(int $id): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET session_version = session_version + 1 WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /** Kullanıcıyı siler; yazıları ve diğer içerikleri seçilen kullanıcıya devreder. */
    public static function deleteWithTransfer(int $id, int $transferToId): void
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('UPDATE posts SET author_id = :new_id WHERE author_id = :id');
            $stmt->execute([':new_id' => $transferToId, ':id' => $id]);
            try {
                $lock = $pdo->prepare('DELETE FROM post_locks WHERE user_id = :id');
                $lock->execute([':id' => $id]);
            } catch (\Throwable $ignore) {
                // post_locks tablosu eski kurulumlarda olmayabilir.
            }
            $del = $pdo->prepare('DELETE FROM users WHERE id = :id');
            $del->execute([':id' => $id]);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function updateProfile(int $id, string $displayName, string $avatar, string $bio, string $socialLinksJson): void
    {
        $stmt = Database::pdo()->prepare('UPDATE users SET display_name = :dn, avatar = :avatar, bio = :bio, social_links = :social WHERE id = :id');
        $stmt->execute([':dn' => $displayName, ':avatar' => $avatar, ':bio' => $bio, ':social' => $socialLinksJson, ':id' => $id]);
    }

    /** Herkese açık yazar profili (askıdaki kullanıcılar için null). */
    public static function publicByUsername(string $username): ?array
    {
        $user = self::findByUsername($username);
        if ($user === null || self::isSuspended($user)) {
            return null;
        }
        return $user;
    }

    /** @return array<string, string> */
    public static function socialLinks(array $user): array
    {
        $decoded = json_decode((string) ($user['social_links'] ?? '{}'), true);
        if (!is_array($decoded)) {
            return [];
        }
        $links = [];
        foreach ($decoded as $platform => $url) {
            if (is_string($platform) && is_string($url) && trim($url) !== '') {
                $links[$platform] = trim($url);
            }
        }
        return $links;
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
