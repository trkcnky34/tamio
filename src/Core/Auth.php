<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

final class Auth
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_SECONDS = 600;
    private const SESSION_TIMEOUT = 1800;

    public static function attempt(string $username, string $password): bool
    {
        $state = $_SESSION['_login_attempts'] ?? ['count' => 0, 'until' => 0];
        if (($state['until'] ?? 0) > time()) {
            return false;
        }

        $user = User::findByUsername($username);
        if ($user !== null) {
            $lockedUntil = (string) ($user['locked_until'] ?? '');
            if ($lockedUntil !== '') {
                $lockTs = strtotime($lockedUntil . ' UTC');
                if ($lockTs !== false && $lockTs > time()) {
                    return false;
                }
            }
        }

        if ($user !== null && User::isSuspended($user)) {
            return false;
        }

        if ($user !== null && password_verify($password, (string) $user['password_hash'])) {
            User::clearFailedLogin((int) $user['id']);
            unset($_SESSION['_login_attempts']);
            session_regenerate_id(true);
            $_SESSION['auth_version'] = (int) ($user['session_version'] ?? 0);
            $_SESSION['_last_activity'] = time();
            if (!empty($user['totp_enabled'])) {
                unset($_SESSION['user_id']);
                $_SESSION['_2fa_pending'] = (int) $user['id'];
                $_SESSION['_2fa_attempts'] = 0;
                return true;
            }
            $_SESSION['user_id'] = (int) $user['id'];
            return true;
        }

        if ($user !== null) {
            User::recordFailedLogin((int) $user['id']);
        }

        $state['count'] = (int) ($state['count'] ?? 0) + 1;
        if ($state['count'] >= self::MAX_ATTEMPTS) {
            $state['count'] = 0;
            $state['until'] = time() + self::LOCK_SECONDS;
        }
        $_SESSION['_login_attempts'] = $state;
        return false;
    }

    public static function lockedSeconds(): int
    {
        $until = (int) ($_SESSION['_login_attempts']['until'] ?? 0);
        return max(0, $until - time());
    }

    public static function check(): bool
    {
        if (empty($_SESSION['user_id'])) {
            return false;
        }
        $last = (int) ($_SESSION['_last_activity'] ?? 0);
        if ($last > 0 && (time() - $last) > self::SESSION_TIMEOUT) {
            self::logout();
            return false;
        }
        $user = User::find((int) $_SESSION['user_id']);
        if ($user === null || User::isSuspended($user)) {
            self::logout();
            return false;
        }
        if (isset($_SESSION['auth_version']) && (int) $_SESSION['auth_version'] !== (int) ($user['session_version'] ?? 0)) {
            self::logout();
            return false;
        }
        $_SESSION['_last_activity'] = time();
        return true;
    }

    /** @return array<string, mixed>|null */
    public static function user(): ?array
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        $user = User::find((int) $_SESSION['user_id']);
        if ($user === null || User::isSuspended($user)) {
            return null;
        }
        return $user;
    }

    public static function logout(): void
    {
        unset($_SESSION['user_id'], $_SESSION['_2fa_pending'], $_SESSION['_2fa_attempts'], $_SESSION['auth_version'], $_SESSION['_last_activity']);
        session_regenerate_id(true);
    }

    public static function pending2fa(): bool
    {
        return !empty($_SESSION['_2fa_pending']);
    }

    public static function verify2fa(string $code): bool
    {
        if (empty($_SESSION['_2fa_pending'])) {
            return false;
        }
        $attempts = (int) ($_SESSION['_2fa_attempts'] ?? 0);
        if ($attempts >= self::MAX_ATTEMPTS) {
            unset($_SESSION['_2fa_pending'], $_SESSION['_2fa_attempts']);
            return false;
        }
        $user = User::find((int) $_SESSION['_2fa_pending']);
        if ($user === null || User::isSuspended($user) || empty($user['totp_secret'])) {
            unset($_SESSION['_2fa_pending'], $_SESSION['_2fa_attempts']);
            return false;
        }
        $secret = (string) $user['totp_secret'];
        $ok = Totp::verify($secret, $code);
        if (!$ok) {
            // Yedek kod denemesi.
            $backupCodes = json_decode((string) ($user['totp_backup_codes'] ?? ''), true);
            if (is_array($backupCodes)) {
                foreach ($backupCodes as $index => $hashedCode) {
                    if (is_string($hashedCode) && password_verify(trim($code), $hashedCode)) {
                        unset($backupCodes[$index]);
                        User::updateTotp((int) $user['id'], $secret, true, json_encode(array_values($backupCodes)));
                        if ($backupCodes === []) {
                            User::clearBackupCodes((int) $user['id']);
                        }
                        $ok = true;
                        break;
                    }
                }
            }
        }
        if (!$ok) {
            $_SESSION['_2fa_attempts'] = $attempts + 1;
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['auth_version'] = (int) ($user['session_version'] ?? 0);
        $_SESSION['_last_activity'] = time();
        unset($_SESSION['_2fa_pending'], $_SESSION['_2fa_attempts']);
        return true;
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            flash('error', 'Bu sayfayı görmek için giriş yapmalısınız.');
            redirect('/admin/login');
        }
    }

    public static function hasRole(string $role): bool
    {
        $user = self::user();
        if ($user === null) {
            return false;
        }
        $rank = ['author' => 1, 'editor' => 2, 'admin' => 3];
        $current = $rank[(string) ($user['role'] ?? 'author')] ?? 0;
        $required = $rank[$role] ?? 99;
        return $current >= $required;
    }

    public static function requireRole(string $role): void
    {
        self::requireLogin();
        if (!self::hasRole($role)) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            echo '403 Forbidden: Bu işlem için yetkiniz yok.';
            exit;
        }
    }
}
