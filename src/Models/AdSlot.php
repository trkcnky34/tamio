<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\PageCache;

final class AdSlot
{
    /** Yerleşim adları ve varsayılan etiketleri. */
    public const DEFAULTS = [
        'header' => ['Yerleşim', 'Üst alan'],
        'home_infeed' => ['Ana sayfa akışı', 'İçerik arası'],
        'article_inline' => ['Yazı içi', 'Makale içi'],
        'sidebar' => ['Kenar çubuğu', 'Yan sütun'],
        'footer' => ['Alt alan', 'Alt bilgi üstü'],
    ];

    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        $rows = Database::pdo()->query('SELECT * FROM ad_slots ORDER BY id ASC')->fetchAll();
        return $rows;
    }

    /** @return array<string, mixed>|null */
    public static function findByName(string $name): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM ad_slots WHERE name = :name LIMIT 1');
        $stmt->execute([':name' => $name]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function update(string $name, array $data): void
    {
        self::updateMany([$name => $data]);
    }

    /** @param array<string, array<string, int|string>> $updates */
    public static function updateMany(array $updates): void
    {
        if ($updates === []) {
            return;
        }
        $pdo = Database::pdo();
        $stmt = $pdo->prepare(
            'UPDATE ad_slots SET enabled = :enabled, adsense_slot = :adsense_slot,
                min_height = :min_height, custom_html = :custom_html
             WHERE name = :name'
        );
        $pdo->beginTransaction();
        try {
            foreach ($updates as $name => $data) {
                $stmt->execute([
                    ':enabled' => $data['enabled'],
                    ':adsense_slot' => $data['adsense_slot'],
                    ':min_height' => $data['min_height'],
                    ':custom_html' => $data['custom_html'],
                    ':name' => $name,
                ]);
            }
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
        PageCache::clearAll();
    }

    /** AdSense yayıncı kimliği geçerli mi? */
    public static function publisherId(): string
    {
        $publisher = trim(setting('adsense_publisher'));
        return preg_match('/^ca-pub-\d{6,20}$/', $publisher) === 1 ? $publisher : '';
    }

    /** ads.txt için yayıncı kimliği (pub-XXXX). */
    public static function adsTxtPublisher(): string
    {
        $publisher = self::publisherId();
        return $publisher !== '' ? substr($publisher, 3) : '';
    }

    /** Etkin bir AdSense alanı var mı? (Betik yüklemesi için.) */
    public static function adsenseActive(): bool
    {
        if (self::publisherId() === '') {
            return false;
        }
        $stmt = Database::pdo()->query(
            "SELECT COUNT(*) FROM ad_slots WHERE enabled = 1 AND adsense_slot != ''"
        );
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Reklam alanını HTML olarak üretir. */
    public static function render(string $name): string
    {
        $slot = self::findByName($name);
        if ($slot === null || (int) $slot['enabled'] !== 1) {
            return '';
        }

        $publisher = self::publisherId();
        $adsenseSlot = trim((string) $slot['adsense_slot']);
        $customHtml = trim((string) $slot['custom_html']);
        $minHeight = max(50, min(600, (int) $slot['min_height']));
        $label = trim((string) $slot['label']) !== '' ? (string) $slot['label'] : 'Reklam';

        $inner = '';
        if ($customHtml !== '') {
            $inner = $customHtml;
        } elseif ($publisher !== '' && $adsenseSlot !== '' && ctype_digit($adsenseSlot)) {
            $inner = '<ins class="adsbygoogle" style="display:block" data-ad-client="' . e($publisher)
                . '" data-ad-slot="' . e($adsenseSlot) . '" data-ad-format="auto" data-full-width-responsive="true"></ins>';
        } elseif (setting('ads_placeholder', '0') === '1') {
            $inner = '<div class="ad-placeholder"><span>Reklam alanı</span><small>' . e($label) . ' · ' . e($name) . '</small></div>';
        }

        if ($inner === '') {
            return '';
        }

        return '<aside class="ad-slot" aria-label="Reklam">'
            . '<span class="ad-label">Reklam</span>'
            . '<div class="ad-box" style="min-height:' . $minHeight . 'px">' . $inner . '</div>'
            . '</aside>';
    }
}
