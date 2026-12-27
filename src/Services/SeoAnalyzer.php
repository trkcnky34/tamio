<?php

declare(strict_types=1);

namespace App\Services;

final class SeoAnalyzer
{
    /**
     * @param array<string, mixed> $data
     * @return array{score:int, checks:list<array{status:string,message:string}>}
     */
    public static function analyze(array $data): array
    {
        $title = trim((string) ($data['title'] ?? ''));
        $slug = trim((string) ($data['slug'] ?? ''));
        $content = (string) ($data['content'] ?? '');
        $seoTitle = trim((string) ($data['seo_title'] ?? ''));
        $seoDescription = trim((string) ($data['seo_description'] ?? ''));
        $focusKeyword = trim((string) ($data['focus_keyword'] ?? ''));
        $featuredImage = trim((string) ($data['featured_image'] ?? ''));

        if ($seoTitle === '') {
            $seoTitle = $title . ' | ' . (string) ($data['site_title'] ?? 'Tamio');
        }
        if ($seoDescription === '') {
            $seoDescription = excerpt_text($content, 155);
        }

        $plainText = trim(preg_replace('/\s+/u', ' ', strip_tags($content)) ?? '');
        $words = preg_split('/\s+/u', $plainText, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $wordCount = count($words);

        $checks = [];

        // SEO title length
        $titleLen = mb_strlen($seoTitle, 'UTF-8');
        if ($titleLen === 0) {
            $checks[] = ['status' => 'poor', 'message' => 'SEO başlığı boş.'];
        } elseif ($titleLen < 30) {
            $checks[] = ['status' => 'poor', 'message' => 'SEO başlığı çok kısa (' . $titleLen . ' karakter).'];
        } elseif ($titleLen < 50) {
            $checks[] = ['status' => 'ok', 'message' => 'SEO başlığı biraz kısa (' . $titleLen . ' karakter).'];
        } elseif ($titleLen <= 60) {
            $checks[] = ['status' => 'good', 'message' => 'SEO başlığı ideal uzunlukta (' . $titleLen . ' karakter).'];
        } elseif ($titleLen <= 70) {
            $checks[] = ['status' => 'ok', 'message' => 'SEO başlığı biraz uzun (' . $titleLen . ' karakter).'];
        } else {
            $checks[] = ['status' => 'poor', 'message' => 'SEO başlığı çok uzun (' . $titleLen . ' karakter).'];
        }

        // Meta description length
        $descLen = mb_strlen($seoDescription, 'UTF-8');
        if ($descLen === 0) {
            $checks[] = ['status' => 'poor', 'message' => 'Meta açıklaması boş.'];
        } elseif ($descLen < 100) {
            $checks[] = ['status' => 'poor', 'message' => 'Meta açıklaması çok kısa (' . $descLen . ' karakter).'];
        } elseif ($descLen < 120) {
            $checks[] = ['status' => 'ok', 'message' => 'Meta açıklaması biraz kısa (' . $descLen . ' karakter).'];
        } elseif ($descLen <= 160) {
            $checks[] = ['status' => 'good', 'message' => 'Meta açıklaması ideal uzunlukta (' . $descLen . ' karakter).'];
        } elseif ($descLen <= 180) {
            $checks[] = ['status' => 'ok', 'message' => 'Meta açıklaması biraz uzun (' . $descLen . ' karakter).'];
        } else {
            $checks[] = ['status' => 'poor', 'message' => 'Meta açıklaması çok uzun (' . $descLen . ' karakter).'];
        }

        // Content length
        if ($wordCount < 150) {
            $checks[] = ['status' => 'poor', 'message' => 'İçerik çok kısa (' . $wordCount . ' kelime).'];
        } elseif ($wordCount < 300) {
            $checks[] = ['status' => 'ok', 'message' => 'İçerik biraz kısa (' . $wordCount . ' kelime).'];
        } else {
            $checks[] = ['status' => 'good', 'message' => 'İçerik uzunluğu yeterli (' . $wordCount . ' kelime).'];
        }

        // Headings
        preg_match_all('/<h[23][^>]*>(.*?)<\/h[23]>/is', $content, $headingMatches);
        $headingCount = count($headingMatches[0] ?? []);
        if ($headingCount === 0) {
            $checks[] = ['status' => 'poor', 'message' => 'Alt başlık (H2/H3) yok.'];
        } elseif ($headingCount < 3) {
            $checks[] = ['status' => 'ok', 'message' => 'Alt başlık sayısı az (' . $headingCount . ').'];
        } else {
            $checks[] = ['status' => 'good', 'message' => 'Alt başlık yapısı iyi (' . $headingCount . ').'];
        }

        // Images alt
        preg_match_all('/<img\b[^>]*>/i', $content, $imgMatches);
        $images = $imgMatches[0] ?? [];
        $missingAlt = 0;
        $missingDims = 0;
        foreach ($images as $img) {
            if (!preg_match('/\salt\s*=\s*["\'][^"\']+["\']/i', $img)) {
                $missingAlt++;
            }
            if (!preg_match('/\swidth\s*=/i', $img) || !preg_match('/\sheight\s*=/i', $img)) {
                $missingDims++;
            }
        }
        if ($images === []) {
            $checks[] = ['status' => 'ok', 'message' => 'İçerikte görsel yok.'];
        } elseif ($missingAlt > 0) {
            $checks[] = ['status' => 'poor', 'message' => $missingAlt . ' görselde alt metni eksik.'];
        } else {
            $checks[] = ['status' => 'good', 'message' => 'Tüm görsellerde alt metni var.'];
        }
        if ($images !== [] && $missingDims > 0) {
            $checks[] = ['status' => 'ok', 'message' => $missingDims . ' görselde genişlik/yükseklik eksik.'];
        }

        // Links
        preg_match_all('/<a\b[^>]*href\s*=\s*["\']([^"\']+)["\']/i', $content, $linkMatches);
        $links = $linkMatches[1] ?? [];
        if ($links === []) {
            $checks[] = ['status' => 'ok', 'message' => 'İçerikte bağlantı yok.'];
        } else {
            $checks[] = ['status' => 'good', 'message' => count($links) . ' bağlantı var.'];
        }

        // Focus keyword checks
        if ($focusKeyword === '') {
            $checks[] = ['status' => 'ok', 'message' => 'Odak anahtar kelime belirlenmedi.'];
        } else {
            $needle = mb_strtolower($focusKeyword, 'UTF-8');
            $inTitle = mb_stripos($seoTitle, $focusKeyword, 0, 'UTF-8') !== false;
            $inDescription = mb_stripos($seoDescription, $focusKeyword, 0, 'UTF-8') !== false;
            $inSlug = mb_stripos($slug, $focusKeyword, 0, 'UTF-8') !== false || mb_stripos(str_replace('-', ' ', $slug), $focusKeyword, 0, 'UTF-8') !== false;
            $firstParagraph = '';
            if (preg_match('/<p[^>]*>(.*?)<\/p>/is', $content, $pm)) {
                $firstParagraph = strip_tags($pm[1]);
            } elseif ($plainText !== '') {
                $firstParagraph = implode(' ', array_slice($words, 0, 60));
            }
            $inFirstParagraph = mb_stripos($firstParagraph, $focusKeyword, 0, 'UTF-8') !== false;

            $headingText = implode(' ', $headingMatches[1] ?? []);
            $inHeadings = mb_stripos(strip_tags($headingText), $focusKeyword, 0, 'UTF-8') !== false;

            $checks[] = $inTitle
                ? ['status' => 'good', 'message' => 'Odak kelime SEO başlığında geçiyor.']
                : ['status' => 'poor', 'message' => 'Odak kelime SEO başlığında geçmiyor.'];
            $checks[] = $inDescription
                ? ['status' => 'good', 'message' => 'Odak kelime meta açıklamasında geçiyor.']
                : ['status' => 'poor', 'message' => 'Odak kelime meta açıklamasında geçmiyor.'];
            $checks[] = $inSlug
                ? ['status' => 'good', 'message' => 'Odak kelime bağlantı adında geçiyor.']
                : ['status' => 'ok', 'message' => 'Odak kelime bağlantı adında geçmiyor.'];
            $checks[] = $inFirstParagraph
                ? ['status' => 'good', 'message' => 'Odak kelime ilk paragrafta geçiyor.']
                : ['status' => 'poor', 'message' => 'Odak kelime ilk paragrafta geçmiyor.'];
            $checks[] = $inHeadings
                ? ['status' => 'good', 'message' => 'Odak kelime alt başlıklarda geçiyor.']
                : ['status' => 'ok', 'message' => 'Odak kelime alt başlıklarda geçmiyor.'];

            if ($wordCount > 0) {
                $occurrences = mb_substr_count(mb_strtolower($plainText, 'UTF-8'), $needle);
                $density = ($occurrences / max(1, $wordCount)) * 100;
                if ($density < 0.5) {
                    $checks[] = ['status' => 'poor', 'message' => 'Odak kelime yoğunluğu düşük (' . round($density, 2) . '%).'];
                } elseif ($density <= 2.5) {
                    $checks[] = ['status' => 'good', 'message' => 'Odak kelime yoğunluğu iyi (' . round($density, 2) . '%).'];
                } else {
                    $checks[] = ['status' => 'poor', 'message' => 'Odak kelime yoğunluğu çok yüksek (' . round($density, 2) . '%).'];
                }
            }
        }

        // Readability: average sentence length
        $sentences = preg_split('/[.!?]+\s*/u', $plainText, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $sentenceCount = count($sentences);
        if ($sentenceCount > 0 && $wordCount > 0) {
            $avgWordsPerSentence = $wordCount / $sentenceCount;
            if ($avgWordsPerSentence <= 15) {
                $checks[] = ['status' => 'good', 'message' => 'Okunabilirlik iyi (cümle başına ~' . round($avgWordsPerSentence) . ' kelime).'];
            } elseif ($avgWordsPerSentence <= 22) {
                $checks[] = ['status' => 'ok', 'message' => 'Okunabilirlik orta (cümle başına ~' . round($avgWordsPerSentence) . ' kelime).'];
            } else {
                $checks[] = ['status' => 'poor', 'message' => 'Cümleler çok uzun (cümle başına ~' . round($avgWordsPerSentence) . ' kelime).'];
            }
        }

        // Featured image
        if ($featuredImage === '') {
            $checks[] = ['status' => 'ok', 'message' => 'Öne çıkan görsel yok.'];
        } else {
            $checks[] = ['status' => 'good', 'message' => 'Öne çıkan görsel var.'];
        }

        $score = 0;
        $totalWeight = 0;
        foreach ($checks as $check) {
            $weight = 1;
            $totalWeight += $weight;
            if ($check['status'] === 'good') {
                $score += $weight;
            } elseif ($check['status'] === 'ok') {
                $score += 0.5;
            }
        }
        $finalScore = $totalWeight > 0 ? (int) round(($score / $totalWeight) * 100) : 0;

        return ['score' => $finalScore, 'checks' => $checks];
    }
}
