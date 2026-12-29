<?php

declare(strict_types=1);

/**
 * Temiz dağıtım paketi üretir: dist/tamio-<VERSION>.zip
 * Kullanım: php bin/build-release.php
 *
 * Pakete girmez: .git, .github, .agents, tests, .env, veritabanı dosyaları,
 * yedekler, günlükler, yüklenen görseller ve geliştirme araçları.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Bu betik yalnızca komut satırından çalıştırılabilir.');
}

$root = dirname(__DIR__);
$version = trim((string) @file_get_contents($root . '/VERSION'));
if ($version === '' || preg_match('/^[0-9A-Za-z._-]+$/', $version) !== 1) {
    fwrite(STDERR, "VERSION dosyası geçersiz veya eksik.\n");
    exit(1);
}
if (!class_exists('ZipArchive')) {
    fwrite(STDERR, "PHP zip eklentisi gerekli.\n");
    exit(1);
}

$distDir = $root . '/dist';
if (!is_dir($distDir) && !mkdir($distDir, 0775, true) && !is_dir($distDir)) {
    fwrite(STDERR, "dist klasörü oluşturulamadı.\n");
    exit(1);
}
$zipPath = $distDir . '/tamio-' . $version . '.zip';
if (is_file($zipPath) && !unlink($zipPath)) {
    fwrite(STDERR, "Eski paket silinemedi: {$zipPath}\n");
    exit(1);
}

$skipDirs = [
    '.git' => true,
    '.github' => true,
    '.agents' => true,
    '.claude' => true,
    '.freebuff' => true,
    '.impeccable' => true,
    '.idea' => true,
    '.vscode' => true,
    'tests' => true,
    'dist' => true,
    'node_modules' => true,
    'storage/backups' => true,
    'storage/cache' => true,
    'storage/theme-history' => true,
];

/**
 * @param string $relative
 */
function tamio_release_excluded(string $relative, array $skipDirs): bool
{
    $relative = str_replace('\\', '/', $relative);
    foreach ($skipDirs as $dir => $_) {
        if ($relative === $dir || str_starts_with($relative, $dir . '/')) {
            return true;
        }
    }
    $base = basename($relative);
    if ($base === '.DS_Store' || $base === 'Thumbs.db' || $base === '.env' || $base === 'skills-lock.json' || $relative === 'GECE.md') {
        return true;
    }
    if (str_starts_with($base, '.env.') && $base !== '.env.example') {
        return true;
    }
    if (preg_match('/\.(log|sqlite|sqlite-wal|sqlite-shm|sqlite-journal)$/i', $base) === 1) {
        return true;
    }
    if (str_starts_with($relative, 'storage/')) {
        return !in_array($relative, ['storage/.htaccess', 'storage/.gitignore', 'storage/.gitkeep'], true);
    }
    if (str_starts_with($relative, 'public/uploads/')) {
        return $relative !== 'public/uploads/.htaccess';
    }
    if ($base === 'preview.key' || $base === 'install.lock' || $base === 'install-key.txt' || $base === 'install-attempts.json') {
        return true;
    }
    return false;
}

$files = [];
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::LEAVES_ONLY
);
foreach ($iterator as $file) {
    if (!$file instanceof SplFileInfo || !$file->isFile()) {
        continue;
    }
    $full = $file->getPathname();
    $relative = str_replace('\\', '/', substr($full, strlen($root) + 1));
    if (tamio_release_excluded($relative, $skipDirs)) {
        continue;
    }
    $files[] = $relative;
}
sort($files, SORT_STRING);

$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    fwrite(STDERR, "Paket dosyası açılamadı: {$zipPath}\n");
    exit(1);
}
foreach ($files as $relative) {
    $zip->addFile($root . '/' . $relative, $relative);
}
// Boş kalması gereken klasörler pakette bulunsun.
$zip->addEmptyDir('storage');
$zip->addEmptyDir('public/uploads');

$required = [
    'VERSION', 'KURULUM.md', 'public/install.php', 'public/index.php', 'public/router.php',
    'database/schema.sql', 'database/demo-content.php', 'src/Core/Installer.php',
    'storage/.htaccess', 'public/uploads/.htaccess', '.htaccess', 'nginx.conf.example',
];
foreach ($required as $entry) {
    if ($zip->locateName($entry) === false) {
        $zip->close();
        @unlink($zipPath);
        fwrite(STDERR, "Pakette zorunlu dosya eksik: {$entry}\n");
        exit(1);
    }
}
$forbiddenPattern = '#(^|/)(\.git|\.github|\.agents|tests)(/|$)|(^|/)\.env$|(^|/)(storage/(database\.sqlite.*|backups|cache|theme-history|php-error\.log|install-key\.txt|install\.lock|config\.php)|public/uploads/(?!\.htaccess$)[^/]+)|\.(sqlite|sqlite-wal|sqlite-shm|log)$#';
foreach ($files as $relative) {
    if (preg_match($forbiddenPattern, $relative) === 1) {
        $zip->close();
        @unlink($zipPath);
        fwrite(STDERR, "Pakete girmemesi gereken dosya bulundu: {$relative}\n");
        exit(1);
    }
}

$count = $zip->numFiles;
$zip->close();
$size = (int) filesize($zipPath);
echo "Paket hazır: {$zipPath}\n";
echo "Sürüm: {$version} | Dosya: {$count} | Boyut: " . round($size / 1024, 1) . " KB\n";
