<?php

declare(strict_types=1);

namespace App\Core;

use SQLite3;

final class BackupManager
{
    public static function backupDirectory(): string
    {
        return rtrim((string) config('storage_dir', ROOT_PATH . '/storage'), '/\\') . '/backups';
    }

    private static function directory(): string
    {
        return self::backupDirectory();
    }

    /** @return array{file:string,size:int,modified:int}|null */
    public static function create(string $kind = 'manual'): ?array
    {
        if (!class_exists(SQLite3::class) || !in_array($kind, ['manual', 'daily', 'pre-restore', 'pre-update'], true)) {
            return null;
        }
        $dir = self::directory();
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return null;
        }
        if ($kind === 'daily') {
            $today = glob($dir . '/tamio-daily-' . date('Y-m-d') . '-*.sqlite') ?: [];
            rsort($today, SORT_STRING);
            foreach ($today as $existing) {
                if (self::verifyPath($existing)) {
                    return ['file' => basename($existing), 'size' => (int) filesize($existing), 'modified' => (int) filemtime($existing)];
                }
            }
        }

        $sourcePath = (string) config('db_path');
        if (!is_file($sourcePath)) {
            return null;
        }
        $name = 'tamio-' . $kind . '-' . date('Y-m-d-His') . '-' . bin2hex(random_bytes(3)) . '.sqlite';
        $targetPath = $dir . '/' . $name;
        $source = null;
        $target = null;
        try {
            $source = new SQLite3($sourcePath, SQLITE3_OPEN_READONLY);
            $target = new SQLite3($targetPath);
            $ok = $source->backup($target);
            if ($ok) {
                $target->exec('PRAGMA journal_mode = DELETE');
            }
        } catch (\Throwable $error) {
            error_log('SQLite backup creation failed: ' . $error->getMessage());
            $ok = false;
        } finally {
            if ($target instanceof SQLite3) {
                $target->close();
            }
            if ($source instanceof SQLite3) {
                $source->close();
            }
        }

        if (!$ok || !is_file($targetPath) || filesize($targetPath) === 0 || !self::verifyPath($targetPath)) {
            @unlink($targetPath);
            return null;
        }
        return ['file' => $name, 'size' => (int) filesize($targetPath), 'modified' => (int) filemtime($targetPath)];
    }

    /** @return list<array{file:string,size:int,modified:int,valid:bool}> */
    public static function all(): array
    {
        $files = glob(self::directory() . '/tamio-*.sqlite') ?: [];
        rsort($files, SORT_STRING);
        $result = [];
        foreach (array_slice($files, 0, 100) as $path) {
            if (!self::isSafeName(basename($path))) {
                continue;
            }
            $result[] = [
                'file' => basename($path),
                'size' => (int) filesize($path),
                'modified' => (int) filemtime($path),
                'valid' => self::verifyPath($path),
            ];
        }
        return $result;
    }

    public static function verify(string $name): bool
    {
        if (!self::isSafeName($name)) {
            return false;
        }
        return self::verifyPath(self::directory() . '/' . $name);
    }

    public static function path(string $name): ?string
    {
        if (!self::isSafeName($name)) { return null; }
        $path = realpath(self::directory() . '/' . $name);
        $dir = realpath(self::directory());
        return $path !== false && $dir !== false && str_starts_with($path, $dir . DIRECTORY_SEPARATOR) && is_file($path) ? $path : null;
    }

    public static function pruneDaily(int $keep = 14): int
    {
        $files = glob(self::directory() . '/tamio-daily-*.sqlite') ?: [];
        rsort($files, SORT_STRING);
        $removed = 0;
        foreach (array_slice($files, max(1, $keep)) as $file) {
            if (is_file($file) && @unlink($file)) {
                $removed++;
                @unlink($file . '-wal');
                @unlink($file . '-shm');
            }
        }
        return $removed;
    }

    public static function restore(string $name): bool
    {
        if (!self::isSafeName($name)) {
            return false;
        }
        $sourcePath = realpath(self::directory() . '/' . $name);
        $backupDir = realpath(self::directory());
        if ($sourcePath === false || $backupDir === false || !str_starts_with($sourcePath, $backupDir . DIRECTORY_SEPARATOR)
            || !self::verifyPath($sourcePath)) {
            return false;
        }

        $safety = self::create('pre-restore');
        if ($safety === null) {
            error_log('Database restore cancelled: pre-restore backup could not be created.');
            return false;
        }
        $targetPath = (string) config('db_path');
        Database::close();
        $stagePath = $targetPath . '.restore-' . bin2hex(random_bytes(4));
        $oldPath = $targetPath . '.previous-' . bin2hex(random_bytes(4));
        $movedSidecars = [];
        $ok = false;
        try {
            if (!copy($sourcePath, $stagePath)) {
                throw new \RuntimeException('Could not stage verified backup.');
            }
            if (!@rename($targetPath, $oldPath)) {
                throw new \RuntimeException('Could not move current database out of the way.');
            }
            foreach ([$targetPath . '-wal', $targetPath . '-shm'] as $sidecar) {
                if (is_file($sidecar)) {
                    $oldSidecar = $oldPath . substr($sidecar, strlen($targetPath));
                    if (!@rename($sidecar, $oldSidecar)) {
                        throw new \RuntimeException('Could not move a SQLite sidecar file.');
                    }
                    $movedSidecars[$sidecar] = $oldSidecar;
                }
            }
            if (!@rename($stagePath, $targetPath)) {
                throw new \RuntimeException('Could not install staged database.');
            }
            $ok = true;
            @unlink($oldPath);
            foreach ($movedSidecars as $oldSidecar) { @unlink($oldSidecar); }
        } catch (\Throwable $error) {
            error_log('Database restore failed: ' . $error->getMessage());
            if (is_file($oldPath) && !is_file($targetPath)) {
                foreach ($movedSidecars as $sidecar => $oldSidecar) { @rename($oldSidecar, $sidecar); }
                @rename($oldPath, $targetPath);
            }
        } finally {
            if (is_file($stagePath)) { @unlink($stagePath); }
        }

        if (!$ok) {
            if (!is_file($targetPath)) {
                @copy(self::directory() . '/' . $safety['file'], $targetPath);
            }
        }
        Database::init($targetPath, ROOT_PATH . '/database/schema.sql');
        Settings::load();
        PageCache::clearAll();
        return $ok;
    }

    private static function verifyPath(string $path): bool
    {
        $dir = realpath(self::directory());
        $real = realpath($path);
        if ($dir === false || $real === false || !str_starts_with($real, $dir . DIRECTORY_SEPARATOR) || !is_file($real)) {
            return false;
        }
        $db = null;
        try {
            $db = new SQLite3($real, SQLITE3_OPEN_READONLY);
            $check = (string) $db->querySingle('PRAGMA quick_check');
            if ($check !== 'ok') {
                return false;
            }
            $count = (int) $db->querySingle(
                "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name IN ('users', 'posts', 'settings')"
            );
            return $count === 3;
        } catch (\Throwable $error) {
            return false;
        } finally {
            if ($db instanceof SQLite3) {
                $db->close();
            }
        }
    }

    private static function isSafeName(string $name): bool
    {
        return basename($name) === $name && preg_match('/^tamio-[a-z0-9-]+\.sqlite$/i', $name) === 1;
    }
}
