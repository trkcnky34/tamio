<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

final class Auth
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_SECONDS = 600;

    public static function attempt(string $username, string $password): bool
    {
        $state = $_SESSION['_login_attempts'] ?? ['count' => 0, 'until' => 0];
        if (($state['until'] ?? 0) > time()) {
            return false;
        }

        $user = User::findByUsername($username);
        if ($user !== null && password_verify($password, (string) $user['password_hash'])) {
            unset($_SESSION['_login_attempts']);
            session_regenerate_id(true);
            if (!empty($user['totp_enabled'])) {
                unset($_SESSION['user_id']);
                $_SESSION['_2fa_pending'] = (int) $user['id'];
                return true;
            }
            $_SESSION['user_id'] = (int) $user['id'];
            return true;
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
        return User::find((int) $_SESSION['user_id']) !== null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        return User::find((int) $_SESSION['user_id']);
    }

    public static function logout(): void
    {
        unset($_SESSION['user_id'], $_SESSION['_2fa_pending']);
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
        $user = User::find((int) $_SESSION['_2fa_pending']);
        if ($user === null || empty($user['totp_secret'])) {
            unset($_SESSION['_2fa_pending']);
            return false;
        }
        if (!Totp::verify((string) $user['totp_secret'], $code)) {
            return false;
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        unset($_SESSION['_2fa_pending']);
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
