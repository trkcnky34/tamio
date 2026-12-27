<?php
declare(strict_types=1);

$root = dirname(__DIR__);
require $root . '/src/bootstrap.php';

$webhookResult = \App\Models\Webhook::processQueue(100);
$prunedWebhooks = \App\Models\Webhook::pruneQueue();
$publicationResult = \App\Services\PublicationService::processDue(100);
\App\Services\LinkCheckService::enqueueFromContent();
$linkCheckResult = \App\Services\LinkCheckService::process(25);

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
$backup = \App\Core\BackupManager::create('daily');
$backupCreated = $backup !== null;
$file = $backupCreated ? $dir . '/' . $backup['file'] : '';
if ($backupCreated) {
    \App\Core\BackupManager::pruneDaily(14);
} else {
    error_log('Cron backup failed: SQLite online backup could not be created.');
}

// Optional cloud push
$remote = setting('backup_webhook_url', '');
if ($remote !== '' && is_file($file) && \App\Core\Security::isSafeExternalUrl($remote, ['https'])) {
    $data = file_get_contents($file);
    if ($data === false) {
        error_log('Cron backup upload failed: backup could not be read.');
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/octet-stream\r\n",
                'content' => $data,
                'timeout' => 30,
                'follow_location' => 0,
                'ignore_errors' => true,
            ],
        ]);
        $response = @file_get_contents($remote, false, $context);
        $statusLine = (string) ($http_response_header[0] ?? '');
        if ($response === false || preg_match('#^HTTP/\S+\s+2\d\d\b#', $statusLine) !== 1) {
            error_log('Cron backup upload failed: remote endpoint did not return a 2xx response.');
        }
    }
}

echo 'Cron completed. Webhooks: ' . $webhookResult['processed'] . ' processed, '
    . $webhookResult['sent'] . ' sent, ' . $webhookResult['failed'] . ' failed; '
    . $prunedWebhooks . ' old webhook records pruned; '
    . $publicationResult['published'] . ' publications announced; '
    . $linkCheckResult['checked'] . ' links checked, ' . $linkCheckResult['failed'] . ' failed; Backup: '
    . ($backupCreated ? basename($file) : 'failed') . ".\n";
