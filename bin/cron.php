<?php
declare(strict_types=1);

$root = dirname(__DIR__);
require $root . '/src/bootstrap.php';

// Daily digest of pending comments
$pending = \App\Models\Comment::countPending();
if ($pending > 0) {
    $adminEmail = setting('contact_email', '');
    if ($adminEmail !== '' && filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        @mail($adminEmail, 'Tamio: bekleyen yorumlar', "Bekleyen yorum sayısı: {$pending}\nYönetim: " . url('/admin/yorumlar'), 'From: ' . $adminEmail);
    }
}

// Backup
$dir = $root . '/storage/backups';
if (!is_dir($dir)) {
    mkdir($dir, 0775, true);
}
$src = (string) config('db_path');
$file = $dir . '/tamio-' . date('Y-m-d-His') . '.sqlite';
if (is_file($src)) {
    copy($src, $file);
}

// Optional cloud push
$remote = setting('backup_webhook_url', '');
if ($remote !== '' && is_file($file) && \App\Core\Security::isSafeExternalUrl($remote, ['https'])) {
    $data = file_get_contents($file);
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/octet-stream\r\n",
            'content' => $data,
            'timeout' => 30,
            'follow_location' => 0,
        ],
    ]);
    @file_get_contents($remote, false, $context);
}

echo "Cron completed.\n";
