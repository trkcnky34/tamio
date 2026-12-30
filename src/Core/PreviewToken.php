<?php

declare(strict_types=1);

namespace App\Core;

final class PreviewToken
{
    private static ?string $secret = null;

    public static function create(int $postId): string
    {
        return hash_hmac('sha256', (string) $postId, self::secret());
    }

    public static function verify(int $postId, string $token): bool
    {
        return preg_match('/^[a-f0-9]{64}$/i', $token) === 1
            && hash_equals(self::create($postId), strtolower($token));
    }

    private static function secret(): string
    {
        if (self::$secret !== null) {
            return self::$secret;
        }

        $configured = trim((string) getenv('APP_KEY'));
        if ($configured !== '') {
            return self::$secret = $configured;
        }

        $path = rtrim((string) config('storage_dir', ROOT_PATH . '/storage'), '/\\') . '/preview.key';
        $handle = @fopen($path, 'c+b');
        if (!is_resource($handle) || !flock($handle, LOCK_EX)) {
            if (is_resource($handle)) { fclose($handle); }
            throw new \RuntimeException('Draft preview key is unavailable.');
        }

        try {
            rewind($handle);
            $secret = stream_get_contents($handle);
            if (!is_string($secret) || strlen($secret) < 32) {
                $secret = random_bytes(32);
                rewind($handle);
                if (!ftruncate($handle, 0) || fwrite($handle, $secret) !== strlen($secret) || !fflush($handle)) {
                    throw new \RuntimeException('Draft preview key could not be saved.');
                }
                @chmod($path, 0600);
            }
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }

        return self::$secret = $secret;
    }
}
