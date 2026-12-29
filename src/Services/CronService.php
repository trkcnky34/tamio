<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BackupManager;
use App\Core\Security;
use App\Models\Comment;
use App\Models\Webhook;

/**
 * Zamanlanmış görevler: webhook kuyruğu, zamanlanmış yayınlar, bağlantı denetimi, yorum özeti ve yedek.
 * Hem bin/cron.php (terminal) hem /cron/{gizli-anahtar} (web) bu sınıfı çağırır.
 */
final class CronService
{
    public static function run(): string
    {
        $root = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);

        // Eklentilerin zamanlanmış görev kancası; hatalı eklenti siteyi çökertmez.
        \App\Core\Plugin::doAction('cron');

        $webhookResult = Webhook::processQueue(100);
        $prunedWebhooks = Webhook::pruneQueue();
        $publicationResult = PublicationService::processDue(100);
        LinkCheckService::enqueueFromContent();
        $linkCheckResult = LinkCheckService::process(25);

        // Bekleyen yorumlar için günlük özet
        $pending = Comment::countPending();
        if ($pending > 0) {
            $adminEmail = setting('contact_email', '');
            if ($adminEmail !== '' && filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
                \App\Core\Mailer::send($adminEmail, 'Tamio: bekleyen yorumlar', "Bekleyen yorum sayısı: {$pending}\nYönetim: " . url('/admin/yorumlar'));
            }
        }

        // Yedek
        $dir = BackupManager::backupDirectory();
        $backup = BackupManager::create('daily');
        $backupCreated = $backup !== null;
        $file = $backupCreated ? $dir . '/' . $backup['file'] : '';
        if ($backupCreated) {
            BackupManager::pruneDaily(14);
        } else {
            error_log('Cron backup failed: SQLite online backup could not be created.');
        }

        // İsteğe bağlı bulut yedek yüklemesi
        $remote = setting('backup_webhook_url', '');
        if ($remote !== '' && is_file($file) && Security::isSafeExternalUrl($remote, ['https'])) {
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

        return 'Cron completed. Webhooks: ' . $webhookResult['processed'] . ' processed, '
            . $webhookResult['sent'] . ' sent, ' . $webhookResult['failed'] . ' failed; '
            . $prunedWebhooks . ' old webhook records pruned; '
            . $publicationResult['published'] . ' publications announced; '
            . $linkCheckResult['checked'] . ' links checked, ' . $linkCheckResult['failed'] . ' failed; Backup: '
            . ($backupCreated ? basename($file) : 'failed') . '.';
    }
}
