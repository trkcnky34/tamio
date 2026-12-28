<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Security;
use JsonException;

final class ArticleWriter
{
    /** @return array{title:string,excerpt:string,content:string,seo_title:string,seo_description:string,focus_keyword:string,warnings:list<string>}|null */
    public static function generate(string $topic, string $brief, string $audience, string $tone, int $wordCount): ?array
    {
        $config = AiClient::resolveConfig();
        if ($config === null) {
            return null;
        }

        $system = 'Sen Türkçe içerik editörüsün. Kullanıcının konusu ve briefine bağlı, özgün, faydalı ve doğru bir yazı hazırla. '
            . 'Bilmediğin ayrıntıları, istatistikleri, araştırmaları veya kaynakları uydurma; gerekirse kesin olmayan ifadeleri çıkar. '
            . 'Yanıtı yalnızca JSON nesnesi olarak ver: title, excerpt, content, seo_title, seo_description, focus_keyword. '
            . 'content alanı yalnızca izinli semantik HTML içersin: p, h2, h3, h4, ul, ol, li, blockquote, pre, code, strong, em, a, table, thead, tbody, tr, th, td. '
            . 'Markdown işaretleri, HTML dışı açıklama, script, style, görsel ve kod çiti ekleme. Başlığı content içinde tekrarlama. '
            . 'Yazı doğal bir giriş, konuya uygun ara başlıklar ve kısa bir sonuç içersin. Kaynak verilmediyse kaynakça uydurma.';
        $user = "Konu: {$topic}\n\nYazı briefi ve dahil edilmesi gerekenler:\n{$brief}\n\n"
            . 'Hedef okur: ' . ($audience !== '' ? $audience : 'genel okur') . "\n"
            . 'Dil ve ton: ' . ($tone !== '' ? $tone : 'açık, doğal ve profesyonel Türkçe') . "\n"
            . "Yaklaşık uzunluk: {$wordCount} kelime.\n"
            . 'excerpt alanı 1-2 cümle ve en fazla 400 karakter olsun. SEO alanlarını kısa ve konuyla ilgili hazırla.';

        $raw = AiClient::requestJson($config, $system, $user, 0.65, 120);
        if ($raw === null) {
            return null;
        }
        try {
            $data = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }
        if (!is_array($data)) {
            return null;
        }

        if (!is_string($data['title'] ?? null) || !is_string($data['content'] ?? null)) {
            return null;
        }
        foreach (['excerpt', 'seo_title', 'seo_description', 'focus_keyword'] as $field) {
            if (isset($data[$field]) && !is_string($data[$field])) {
                return null;
            }
        }
        $title = trim($data['title']);
        $content = Security::sanitizeHtml($data['content']);
        if ($title === '' || $content === '') {
            return null;
        }

        $warnings = [];
        try {
            $stmt = Database::pdo()->prepare('SELECT COUNT(*) FROM posts WHERE lower(title) = lower(:t)');
            $stmt->execute([':t' => $title]);
            if ((int) $stmt->fetchColumn() > 0) {
                $warnings[] = 'Bu başlıkta bir yazı zaten var; yinelenen içerikten kaçının.';
            }
        } catch (\Throwable $e) {
        }
        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($content)) ?? '');
        $words = preg_split('/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($words) < 150) {
            $warnings[] = 'İçerik çok kısa; yayın öncesi genişletin.';
        }

        return [
            'title' => mb_substr($title, 0, 200, 'UTF-8'),
            'excerpt' => mb_substr(trim((string) ($data['excerpt'] ?? '')), 0, 400, 'UTF-8'),
            'content' => $content,
            'seo_title' => mb_substr(trim((string) ($data['seo_title'] ?? '')), 0, 120, 'UTF-8'),
            'seo_description' => mb_substr(trim((string) ($data['seo_description'] ?? '')), 0, 320, 'UTF-8'),
            'focus_keyword' => mb_substr(trim((string) ($data['focus_keyword'] ?? '')), 0, 100, 'UTF-8'),
            'warnings' => $warnings,
        ];
    }
}
