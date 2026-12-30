<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Mailer;
use App\Models\Newsletter;

/**
 * Bülten kampanyasını parça parça gönderir. Her çağrı en fazla CHUNK_SIZE aboneye e-posta yollar.
 */
final class NewsletterSender
{
    public const CHUNK_SIZE = 20;

    /**
     * @return array{ok: bool, error?: string, sent?: int, failed?: int, status?: string, last_id?: int}
     */
    public static function process(int $campaignId, int $limit = self::CHUNK_SIZE): array
    {
        $campaign = Newsletter::findCampaign($campaignId);
        if ($campaign === null) {
            return ['ok' => false, 'error' => 'Kampanya bulunamadı.'];
        }
        if ((string) $campaign['status'] === 'draft') {
            Newsletter::startCampaign($campaignId);
            $campaign = Newsletter::findCampaign($campaignId);
        }
        if ($campaign === null || (string) $campaign['status'] !== 'sending') {
            return ['ok' => false, 'error' => 'Bu kampanya gönderilemez veya tamamlanmış.'];
        }

        $limit = max(1, min(100, $limit));
        $recipients = Newsletter::recipientsAfter((int) $campaign['last_subscriber_id'], $limit);
        $sent = 0;
        $failed = 0;
        $lastId = (int) $campaign['last_subscriber_id'];
        $site = setting('site_title', 'Tamio');

        foreach ($recipients as $recipient) {
            $lastId = (int) $recipient['id'];
            $unsubscribeUrl = url('/bulten/ayril?token=' . rawurlencode((string) $recipient['token']));
            $body = (string) $campaign['body']
                . "\n\n---\n"
                . 'Bu e-postayı ' . $site . ' bültenine abone olduğunuz için aldınız.'
                . "\nBülten aboneliğinden ayrılmak için: " . $unsubscribeUrl;
            if (Mailer::send((string) $recipient['email'], (string) $campaign['subject'], $body)) {
                $sent++;
            } else {
                $failed++;
                Newsletter::logError($campaignId, (string) $recipient['email'], 'E-posta gönderilemedi.');
            }
        }

        $remaining = $recipients === [] ? [] : Newsletter::recipientsAfter($lastId, 1);
        $status = $remaining === [] ? 'sent' : 'sending';
        Newsletter::updateProgress($campaignId, $lastId, $sent, $failed, $status);

        return ['ok' => true, 'sent' => $sent, 'failed' => $failed, 'status' => $status, 'last_id' => $lastId];
    }
}
