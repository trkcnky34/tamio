<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Panelden zip ile güncelleme, GitHub sürüm bildirimi, bakım modu ve otomatik geri dönüş.
 * storage, public/uploads, .env, mevcut eklenti dosyaları ve kullanıcı temaları korunur.
 */
final class UpdateManager
{
    public const BUILTIN_THEMES = ['atlas', 'dergi', 'gazete', 'gece', 'minimal', 'renkli'];
    private const MAX_ZIP_BYTES = 30 * 1024 * 1024;
    private const MAX_TOTAL_BYTES = 80 * 1024 * 1024;
    private const MAX_FILES = 5000;
    private const RELEASES_URL = 'https://api.github.com/repos/trkcnky34/tamio/releases/latest';
    private const RELEASES_PAGE = 'https://github.com/trkcnky34/tamio/releases';
    private const CHECK_TTL = 21600;

    public static function currentVersion(): string
    {
        $version = trim((string) @file_get_contents(ROOT_PATH . '/VERSION'));
        return $version !== '' ? $version : '0.0.0';
    }

    public static function storageDir(): string
    {
        return rtrim((string) config('storage_dir', ROOT_PATH . '/storage'), '/\\');
    }

    public static function updatesDir(): string
    {
        return self::storageDir() . '/updates';
    }

    public static function maintenanceFlag(): string
    {
        return self::storageDir() . '/maintenance.flag';
    }

    public static function isMaintenance(): bool
    {
        return is_file(self::maintenanceFlag());
    }

    public static function maintenanceInfo(): array
    {
        $data = json_decode((string) @file_get_contents(self::maintenanceFlag()), true);
        return is_array($data) ? $data : [];
    }

    /**
     * GitHub sürüm bildirimini (önbellekli) döndürür. Kurulum başlatmaz.
     *
     * @return array{ok:bool,current:string,latest:string,update_available:bool,url:string,published_at:string,checked_at:int,error:string,cached?:bool}
     */
    public static function checkLatest(bool $force = false): array
    {
        $current = self::currentVersion();
        $cached = self::cachedCheck();
        if (!$force && $cached !== null && (int) ($cached['checked_at'] ?? 0) > time() - self::CHECK_TTL) {
            $cached['cached'] = true;
            return $cached;
        }
        $endpoint = trim((string) config('update_feed_url', self::RELEASES_URL));
        $base = [
            'ok' => false,
            'current' => $current,
            'latest' => (string) ($cached['latest'] ?? ''),
            'update_available' => false,
            'url' => (string) ($cached['url'] ?? self::RELEASES_PAGE),
            'published_at' => (string) ($cached['published_at'] ?? ''),
            'checked_at' => time(),
            'error' => '',
        ];
        if ($endpoint === '' || !Security::isSafeExternalUrl($endpoint)) {
            $base['error'] = 'Sürüm adresi güvenli değil veya tanımlı değil.';
            return $base;
        }
        $body = HttpClient::get($endpoint, 10, 1);
        if ($body === null) {
            $base['error'] = 'GitHub sürüm bilgisine ulaşılamadı.';
            return $base;
        }
        $data = json_decode($body, true);
        if (!is_array($data)) {
            $base['error'] = 'Sürüm yanıtı okunamadı.';
            return $base;
        }
        $rawTag = trim((string) ($data['tag_name'] ?? ''));
        $latest = ltrim($rawTag, 'vV');
        if ($latest === '' || preg_match('/^[0-9]+(\.[0-9]+){1,3}([._-][0-9A-Za-z.-]+)?$/', $latest) !== 1) {
            $base['error'] = 'Sürüm etiketi geçersiz.';
            return $base;
        }
        $url = trim((string) ($data['html_url'] ?? self::RELEASES_PAGE));
        if (preg_match('#^https://github\.com/[A-Za-z0-9._/-]+$#', $url) !== 1) {
            $url = self::RELEASES_PAGE;
        }
        $result = [
            'ok' => true,
            'current' => $current,
            'latest' => $latest,
            'update_available' => version_compare($latest, $current, '>'),
            'url' => $url,
            'published_at' => mb_substr(trim((string) ($data['published_at'] ?? '')), 0, 40, 'UTF-8'),
            'checked_at' => time(),
            'error' => '',
        ];
        Settings::set('update_check', (string) json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $result;
    }

    /** @return array<string, mixed>|null */
    public static function cachedCheck(): ?array
    {
        $raw = setting('update_check', '');
        if ($raw === '') {
            return null;
        }
        $data = json_decode($raw, true);
        return is_array($data) ? $data : null;
    }

    /**
     * Yüklenen güncelleme zip dosyasını doğrular, yedek alır, uygular; hata olursa geri alır.
     *
     * @return array{ok:bool,error:string,from:string,to:string,backup_db:string,backup_code:string,changed:int}
     */
    public static function installZip(string $zipPath): array
    {
        $from = self::currentVersion();
        $result = ['ok' => false, 'error' => '', 'from' => $from, 'to' => '', 'backup_db' => '', 'backup_code' => '', 'changed' => 0];
        $lock = self::acquireLock();
        if ($lock === null) {
            $result['error'] = 'Başka bir güncelleme şu anda çalışıyor.';
            return $result;
        }
        $id = date('Ymd-His') . '-' . bin2hex(random_bytes(4));
        $work = self::updatesDir() . '/' . $id;
        $staging = $work . '/staging';
        $backupDir = $work . '/backup';
        $flagOwned = false;
        $dbBackup = null;
        $codeBackup = null;
        $journalWritten = false;
        try {
            if (!self::ensureDir($work) || !self::ensureDir($staging) || !self::ensureDir($backupDir)) {
                throw new \RuntimeException('Güncelleme çalışma klasörü oluşturulamadı.');
            }
            $release = self::prepareStaging($zipPath, $staging, $from);
            $result['to'] = $release['version'];

            $dbBackup = BackupManager::create('pre-update');
            if ($dbBackup === null) {
                throw new \RuntimeException('Güncelleme öncesi veritabanı yedeği oluşturulamadı.');
            }
            $result['backup_db'] = (string) $dbBackup['file'];
            $codeBackup = self::createCodeBackup();
            if ($codeBackup === null) {
                throw new \RuntimeException('Güncelleme öncesi kod yedeği oluşturulamadı.');
            }
            $result['backup_code'] = $codeBackup;

            $items = [];
            foreach ($release['files'] as $relative) {
                $target = ROOT_PATH . '/' . $relative;
                if (is_link($target) || is_dir($target)) {
                    throw new \RuntimeException('Güncelleme hedefi geçersiz: ' . $relative);
                }
                $existed = is_file($target);
                if ($existed) {
                    $backupTarget = $backupDir . '/' . $relative;
                    if (!self::ensureDir(dirname($backupTarget)) || !copy($target, $backupTarget)) {
                        throw new \RuntimeException('Dosya yedeği alınamadı: ' . $relative);
                    }
                }
                $items[] = ['path' => $relative, 'existed' => $existed];
            }
            $journal = [
                'id' => $id,
                'from' => $from,
                'to' => $release['version'],
                'created_at' => date('c'),
                'files' => $items,
            ];
            if (!self::writeAtomic($work . '/journal.json', (string) json_encode($journal, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))) {
                throw new \RuntimeException('Güncelleme günlüğü yazılamadı.');
            }
            $journalWritten = true;

            if (!self::writeAtomic(self::maintenanceFlag(), (string) json_encode(['update_id' => $id, 'started_at' => date('c')]))) {
                throw new \RuntimeException('Bakım modu açılamadı.');
            }
            $flagOwned = true;

            foreach ($release['files'] as $relative) {
                $source = $staging . '/' . $relative;
                $target = ROOT_PATH . '/' . $relative;
                if (!self::ensureDir(dirname($target))) {
                    throw new \RuntimeException('Klasör oluşturulamadı: ' . dirname($relative));
                }
                $mode = is_file($target) ? (fileperms($target) & 0777) : 0644;
                $tmp = $target . '.update-' . bin2hex(random_bytes(4));
                if (@copy($source, $tmp) === false || !@rename($tmp, $target)) {
                    @unlink($tmp);
                    throw new \RuntimeException('Dosya yazılamadı: ' . $relative);
                }
                @chmod($target, $mode);
            }
            if (trim((string) @file_get_contents(ROOT_PATH . '/VERSION')) !== $release['version']) {
                throw new \RuntimeException('Güncelleme sonrası sürüm dosyası doğrulanamadı.');
            }
            $result['changed'] = count($release['files']);
            $result['ok'] = true;
            @unlink(self::maintenanceFlag());
            self::removeDir($work);
            PageCache::clearAll();
        } catch (\Throwable $e) {
            $result['error'] = $e->getMessage();
            if ($journalWritten) {
                $rolledBack = self::rollbackWorkdir($work);
                if ($rolledBack) {
                    $result['error'] .= ' Değişiklikler otomatik geri alındı.';
                    if ($flagOwned) {
                        @unlink(self::maintenanceFlag());
                    }
                    self::removeDir($work);
                } else {
                    $result['error'] .= ' Otomatik geri alma tamamlanamadı; yedekler storage/backups klasöründe.';
                }
            } else {
                if ($flagOwned) {
                    @unlink(self::maintenanceFlag());
                }
                self::removeDir($work);
            }
        } finally {
            self::releaseLock($lock);
        }
        return $result;
    }

    /**
     * Yarım kalmış güncellemeyi (süreç ölmüşse) geri alır. Güncelleme etkinse false döner.
     */
    public static function recoverIfStale(): bool
    {
        $flagPath = self::maintenanceFlag();
        if (!is_file($flagPath)) {
            return true;
        }
        $info = self::maintenanceInfo();
        $id = (string) ($info['update_id'] ?? '');
        if ($id === '' || preg_match('/^[0-9A-Za-z-]+$/', $id) !== 1) {
            @unlink($flagPath);
            return !is_file($flagPath);
        }
        self::ensureDir(self::updatesDir());
        $lockPath = self::updatesDir() . '/update.lock';
        $lock = @fopen($lockPath, 'c+');
        if ($lock === false) {
            return false;
        }
        if (!@flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            return false;
        }
        $work = self::updatesDir() . '/' . $id;
        $ok = true;
        if (is_dir($work)) {
            $ok = self::rollbackWorkdir($work);
        }
        if ($ok) {
            @unlink($flagPath);
            if (is_dir($work)) {
                self::removeDir($work);
            }
            PageCache::clearAll();
        }
        @flock($lock, LOCK_UN);
        fclose($lock);
        return $ok && !is_file($flagPath);
    }

    /**
     * @return array{version:string,files:list<string>}
     */
    private static function prepareStaging(string $zipPath, string $staging, string $currentVersion): array
    {
        if (!is_file($zipPath) || filesize($zipPath) < 22 || filesize($zipPath) > self::MAX_ZIP_BYTES) {
            throw new \RuntimeException('Zip dosyası yok veya boyutu geçersiz (en fazla 30 MB).');
        }
        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('Sunucuda zip eklentisi yok.');
        }
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CHECKCONS) !== true) {
            throw new \RuntimeException('Zip dosyası bozuk veya açılamıyor.');
        }
        try {
            $count = $zip->numFiles;
            if ($count < 1 || $count > self::MAX_FILES) {
                throw new \RuntimeException('Zip içindeki dosya sayısı geçersiz.');
            }
            $raw = [];
            $total = 0;
            for ($i = 0; $i < $count; $i++) {
                $stat = $zip->statIndex($i);
                if (!is_array($stat)) {
                    throw new \RuntimeException('Zip içeriği okunamadı.');
                }
                $name = str_replace('\\', '/', (string) ($stat['name'] ?? ''));
                if ($name === '' || str_ends_with($name, '/')) {
                    continue;
                }
                if (str_contains($name, "\0") || str_contains($name, '\\') || str_starts_with($name, '/') || preg_match('#^[A-Za-z]:#', $name) === 1) {
                    throw new \RuntimeException('Zip içinde geçersiz dosya yolu var.');
                }
                $segments = explode('/', $name);
                if (in_array('..', $segments, true) || in_array('.', $segments, true)) {
                    throw new \RuntimeException('Zip içinde geçersiz dosya yolu var.');
                }
                $opsys = 0;
                $attr = 0;
                if ($zip->getExternalAttributesIndex($i, $opsys, $attr) && $opsys === \ZipArchive::OPSYS_UNIX) {
                    if ((($attr >> 16) & 0xF000) === 0xA000) {
                        throw new \RuntimeException('Zip içinde sembolik bağlantı kullanılamaz.');
                    }
                }
                $total += (int) ($stat['size'] ?? 0);
                if ($total > self::MAX_TOTAL_BYTES) {
                    throw new \RuntimeException('Zip içeriği açıldığında çok büyük.');
                }
                if (($segments[0] ?? '') === '__MACOSX' || basename($name) === '.DS_Store') {
                    continue;
                }
                $raw[$i] = $name;
            }
            if ($raw === []) {
                throw new \RuntimeException('Zip içinde dosya yok.');
            }
            $firsts = [];
            $allNested = true;
            foreach ($raw as $name) {
                if (!str_contains($name, '/')) {
                    $allNested = false;
                    break;
                }
                $firsts[explode('/', $name, 2)[0]] = true;
            }
            $prefix = ($allNested && count($firsts) === 1) ? (string) array_key_first($firsts) . '/' : '';
            $files = [];
            $version = '';
            foreach ($raw as $index => $name) {
                $relative = $prefix !== '' && str_starts_with($name, $prefix) ? substr($name, strlen($prefix)) : $name;
                if ($relative === '' || str_starts_with($relative, '../') || str_contains($relative, "\0")) {
                    throw new \RuntimeException('Zip içinde geçersiz dosya yolu var.');
                }
                $base = basename($relative);
                if ($base === '.DS_Store' || $base === 'Thumbs.db' || preg_match('/^\.env(\.|$)/', $base) === 1) {
                    if ($base !== '.env.example') {
                        throw new \RuntimeException('Zip içinde izin verilmeyen dosya var: ' . $base);
                    }
                }
                if (str_starts_with($relative, '.git/') || $relative === '.git' || str_starts_with($relative, '.github/') || str_starts_with($relative, '.agents/')
                    || str_starts_with($relative, '.claude/') || str_starts_with($relative, '.freebuff/') || str_starts_with($relative, 'tests/')
                    || str_starts_with($relative, 'dist/') || str_starts_with($relative, 'node_modules/')
                    || $relative === 'GECE.md' || $relative === 'skills-lock.json') {
                    continue;
                }
                if (str_starts_with($relative, 'storage/') || str_starts_with($relative, 'public/uploads/')) {
                    if ($relative !== 'storage/.htaccess' && $relative !== 'storage/.gitignore' && $relative !== 'public/uploads/.htaccess') {
                        throw new \RuntimeException('Zip içinde korunan klasöre ait dosya var: ' . $relative);
                    }
                    continue;
                }
                if (str_starts_with($relative, 'public/themes/')) {
                    $themeSlug = explode('/', substr($relative, strlen('public/themes/')))[0] ?? '';
                    if ($themeSlug !== 'default.css' && !in_array($themeSlug, self::BUILTIN_THEMES, true)) {
                        continue;
                    }
                }
                if (str_starts_with($relative, 'plugins/') && is_file(ROOT_PATH . '/' . $relative)) {
                    continue;
                }
                if (preg_match('/^[A-Za-z0-9._\/-]+$/', $relative) !== 1) {
                    throw new \RuntimeException('Zip içinde geçersiz dosya adı var.');
                }
                $content = $zip->getFromIndex($index);
                if (!is_string($content)) {
                    throw new \RuntimeException('Zip içindeki dosya bozuk: ' . $relative);
                }
                if ($relative === 'VERSION') {
                    $version = trim($content);
                }
                $target = $staging . '/' . $relative;
                if (!self::ensureDir(dirname($target)) || file_put_contents($target, $content, LOCK_EX) === false) {
                    throw new \RuntimeException('Zip içeriği geçici klasöre yazılamadı.');
                }
                $files[$relative] = true;
            }
            $files = array_keys($files);
            foreach (['VERSION', 'public/index.php', 'src/bootstrap.php'] as $required) {
                if (!in_array($required, $files, true)) {
                    throw new \RuntimeException('Güncelleme paketinde zorunlu dosya eksik: ' . $required);
                }
            }
            if ($version === '' || preg_match('/^[0-9]+(\.[0-9]+){1,3}([._-][0-9A-Za-z.-]+)?$/', $version) !== 1) {
                throw new \RuntimeException('Güncelleme paketindeki VERSION değeri geçersiz.');
            }
            if (version_compare($version, $currentVersion, '<=')) {
                throw new \RuntimeException('Güncelleme paketi mevcut sürümden (' . $currentVersion . ') yeni olmalı. Paket sürümü: ' . $version);
            }
            sort($files, SORT_STRING);
            return ['version' => $version, 'files' => $files];
        } finally {
            $zip->close();
        }
    }

    private static function createCodeBackup(): ?string
    {
        if (!class_exists(\ZipArchive::class)) {
            return null;
        }
        $dir = BackupManager::backupDirectory();
        if (!self::ensureDir($dir)) {
            return null;
        }
        $name = 'tamio-code-pre-update-' . date('Y-m-d-His') . '-' . bin2hex(random_bytes(3)) . '.zip';
        $path = $dir . '/' . $name;
        $skipDirs = ['.git', '.github', '.agents', '.claude', '.freebuff', '.impeccable', 'storage', 'dist', 'tests', 'node_modules', 'public/uploads'];
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return null;
        }
        $added = 0;
        try {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator(ROOT_PATH, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY
            );
            foreach ($iterator as $file) {
                if (!$file instanceof \SplFileInfo || !$file->isFile() || $file->isLink()) {
                    continue;
                }
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen(ROOT_PATH) + 1));
                $base = basename($relative);
                $skip = $base === '.DS_Store' || $base === 'Thumbs.db' || $base === 'GECE.md' || $base === 'skills-lock.json' || preg_match('/^\.env(\.|$)/', $base) === 1;
                foreach ($skipDirs as $skipDir) {
                    if ($relative === $skipDir || str_starts_with($relative, $skipDir . '/')) {
                        $skip = true;
                        break;
                    }
                }
                if ($skip) {
                    continue;
                }
                if ($zip->addFile($file->getPathname(), $relative)) {
                    $added++;
                }
            }
        } catch (\Throwable) {
            @unlink($path);
            $zip->close();
            return null;
        }
        $zip->close();
        if ($added < 1 || !is_file($path) || filesize($path) === 0) {
            @unlink($path);
            return null;
        }
        $verify = new \ZipArchive();
        $ok = $verify->open($path) === true && $verify->locateName('VERSION') !== false && $verify->locateName('public/index.php') !== false;
        $verify->close();
        if (!$ok) {
            @unlink($path);
            return null;
        }
        return $name;
    }

    private static function rollbackWorkdir(string $work): bool
    {
        $journalRaw = @file_get_contents($work . '/journal.json');
        $journal = is_string($journalRaw) ? json_decode($journalRaw, true) : null;
        if (!is_array($journal) || !is_array($journal['files'] ?? null)) {
            return false;
        }
        $ok = true;
        $items = array_reverse($journal['files']);
        foreach ($items as $item) {
            $relative = (string) ($item['path'] ?? '');
            if ($relative === '' || str_contains($relative, '..') || str_starts_with($relative, '/') || preg_match('#^[A-Za-z]:#', $relative) === 1) {
                $ok = false;
                continue;
            }
            $target = ROOT_PATH . '/' . $relative;
            $existed = !empty($item['existed']);
            if ($existed) {
                $backup = $work . '/backup/' . $relative;
                if (!is_file($backup)) {
                    $ok = false;
                    continue;
                }
                if (!self::ensureDir(dirname($target))) {
                    $ok = false;
                    continue;
                }
                $tmp = $target . '.rollback-' . bin2hex(random_bytes(4));
                if (@copy($backup, $tmp) === false || !@rename($tmp, $target)) {
                    @unlink($tmp);
                    $ok = false;
                }
            } elseif (is_file($target)) {
                if (!@unlink($target)) {
                    $ok = false;
                }
            }
        }
        PageCache::clearAll();
        return $ok;
    }

    /** @return resource|null */
    private static function acquireLock()
    {
        if (!self::ensureDir(self::updatesDir())) {
            return null;
        }
        $lock = @fopen(self::updatesDir() . '/update.lock', 'c+');
        if ($lock === false) {
            return null;
        }
        if (!@flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            return null;
        }
        return $lock;
    }

    /** @param resource $lock */
    private static function releaseLock($lock): void
    {
        @flock($lock, LOCK_UN);
        @fclose($lock);
    }

    private static function ensureDir(string $dir): bool
    {
        return is_dir($dir) || (@mkdir($dir, 0775, true) && is_dir($dir));
    }

    private static function writeAtomic(string $path, string $content): bool
    {
        if (!self::ensureDir(dirname($path))) {
            return false;
        }
        $tmp = $path . '.tmp-' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, $content, LOCK_EX) === false) {
            @unlink($tmp);
            return false;
        }
        if (!@rename($tmp, $path)) {
            @unlink($tmp);
            return false;
        }
        return true;
    }

    private static function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $path = realpath($dir);
        $base = realpath(self::storageDir());
        if ($path === false || $base === false || ($path !== $base && !str_starts_with($path, rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR))) {
            return;
        }
        try {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($iterator as $file) {
                if (!$file instanceof \SplFileInfo || $file->isLink()) {
                    continue;
                }
                if ($file->isDir()) {
                    @rmdir($file->getPathname());
                } else {
                    @unlink($file->getPathname());
                }
            }
        } catch (\Throwable) {
            // ignore
        }
        @rmdir($path);
    }
}
