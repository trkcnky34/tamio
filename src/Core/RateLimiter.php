<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Database;

final class RateLimiter
{
    /**
     * Returns true when the request is allowed, false when rate-limited.
     * Increments the counter when allowed.
     */
    public static function attempt(string $action, string $ip, int $max, int $windowSeconds): bool
    {
        $ip = trim($ip);
        if ($ip === '') {
            $ip = 'unknown';
        }
        $now = time();
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('SELECT count, reset_at FROM rate_limits WHERE ip = :ip AND action = :action LIMIT 1');
        $stmt->execute([':ip' => $ip, ':action' => $action]);
        $row = $stmt->fetch();
        if ($row === false) {
            $stmt = $pdo->prepare('INSERT INTO rate_limits (ip, action, count, reset_at) VALUES (:ip, :action, 1, :reset)');
            $stmt->execute([':ip' => $ip, ':action' => $action, ':reset' => $now + $windowSeconds]);
            return true;
        }
        $resetAt = (int) $row['reset_at'];
        if ($resetAt <= $now) {
            $stmt = $pdo->prepare('UPDATE rate_limits SET count = 1, reset_at = :reset WHERE ip = :ip AND action = :action');
            $stmt->execute([':reset' => $now + $windowSeconds, ':ip' => $ip, ':action' => $action]);
            return true;
        }
        $count = (int) $row['count'];
        if ($count >= $max) {
            return false;
        }
        $stmt = $pdo->prepare('UPDATE rate_limits SET count = count + 1 WHERE ip = :ip AND action = :action');
        $stmt->execute([':ip' => $ip, ':action' => $action]);
        return true;
    }

    public static function reset(string $action, string $ip): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM rate_limits WHERE ip = :ip AND action = :action');
        $stmt->execute([':ip' => $ip, ':action' => $action]);
    }
}
