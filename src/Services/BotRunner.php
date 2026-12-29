<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Security;
use App\Models\Author;
use App\Models\BotRun;
use App\Models\Post;
use App\Models\Source;
use App\Models\Tag;

final class BotRunner
{
    /**
     * @param array{source_id?:int, per_source?:int, auto_publish?:bool, author_id?:int} $options
     * @return array{runId:int, status:string, fetched:int, generated:int, skipped:int, errors:list<array<string,mixed>>, articles:list<array<string,mixed>>, message:string}
     */
    public static function run(array $options = []): array
    {
        @set_time_limit(0);
        @ignore_user_abort(true);
        $runId = BotRun::start();
        $sourceFilter = isset($options['source_id']) ? (int) $options['source_id'] : null;
        $perSource = max(1, (int) ($options['per_source'] ?? 1));
        $autoPublish = (bool) ($options['auto_publish'] ?? false);
        $authorOption = isset($options['author_id']) ? (int) $options['author_id'] : null;

        $sources = Source::enabled();
        if ($sourceFilter !== null) {
            $sources = array_values(array_filter($sources, static fn (array $s): bool => (int) $s['id'] === $sourceFilter));
        }
        $authors = Author::all();
        $config = AiClient::resolveConfig();

        $fetched = 0;
        $generated = 0;
        $skipped = 0;
        $errors = [];
        $genErrors = [];
        $articles = [];
        $cycle = 0;

        // First scan.
        $selected = [];
        $seenLinks = [];
        foreach ($sources as $source) {
            $items = [];
            try {
                if ($source['kind'] === 'rss') {
                    $items = RssFetcher::fetch((string) $source['url']);
                }
            } catch (\Throwable $e) {
                $errors[] = ['sourceId' => (int) $source['id'], 'name' => (string) $source['name'], 'error' => $e->getMessage()];
                continue;
            }
            $fetched += count($items);
            $used = 0;
            foreach ($items as $item) {
                $link = normalize_url(trim((string) ($item['link'] ?? '')));
                if ($link === '') {
                    continue;
                }
                if (!preg_match('#^https?://#i', $link)) {
                    $skipped++;
                    continue;
                }
                if (Post::findBySourceUrl($link) !== null) {
                    $skipped++;
                    continue;
                }
                if (isset($seenLinks[$link])) {
                    $skipped++;
                    continue;
                }
                $seenLinks[$link] = true;
                if ($used >= $perSource) {
                    continue;
                }
                $selected[] = ['item' => $item, 'source' => $source];
                $used++;
            }
        }

        // Generate.
        foreach ($selected as $entry) {
            /** @var array<string,mixed> $item */
            $item = $entry['item'];
            /** @var array<string,mixed> $source */
            $source = $entry['source'];
            $link = normalize_url(trim((string) $item['link']));

            $authorId = $authorOption ?? (isset($source['author_id']) ? (int) $source['author_id'] : null);
            if ($authorId === null && $authors !== []) {
                $authorId = (int) $authors[$cycle % count($authors)]['id'];
            }
            $cycle++;
            $author = $authorId !== null ? Author::find($authorId) : null;
            if ($author === null) {
                $skipped++;
                $genErrors[] = 'Yazar bulunamadı.';
                continue;
            }

            try {
                $mode = 'template';
                $title = trim(strip_tags((string) $item['title']));
                $content = trim((string) ($item['content'] ?? ''));
                if ($content === '' && $link !== '') {
                    $content = ArticleExtractor::fetch($link);
                }
                if ($content !== '') {
                    $item['content'] = $content;
                }
                $description = trim((string) ($item['description'] ?? ''));
                $excerptSource = $description !== '' ? $description : $content;
                $excerpt = excerpt_text($excerptSource, 220);
                $body = $content !== '' ? $content : strip_tags($description);
                $tags = [];
                if ($config !== null) {
                    try {
                        $system = self::buildSystemPrompt($author);
                        $user = self::buildUserPrompt($item, $source);
                        $json = AiClient::requestJson($config, $system, $user, 0.85, 120);
                        if (is_string($json)) {
                            $parsed = json_decode($json, true);
                            if (is_array($parsed) && isset($parsed['title'])) {
                                $title = trim(strip_tags((string) ($parsed['title'] ?? $title)));
                                $excerpt = trim(strip_tags((string) ($parsed['excerpt'] ?? $excerpt)));
                                $body = trim(strip_tags((string) ($parsed['body'] ?? $body)));

                                $tags = isset($parsed['tags']) && is_array($parsed['tags']) ? $parsed['tags'] : $tags;
                                $mode = 'ai';
                            }
                        }
                    } catch (\Throwable $e) {
                        error_log('BotRunner AI hatası, şablon moda geçildi: ' . $e->getMessage());
                    }
                }

                if ($title !== '') {
                    $title = self::truncate($title, 110);
                }
                if ($title === '') {
                    $title = (string) $source['name'];
                }

                if (mb_strlen($title, 'UTF-8') < 3 || mb_strlen($body, 'UTF-8') < 80) {
                    $skipped++;
                    $genErrors[] = 'İçerik çok kısa.';
                    continue;
                }

                $slug = Post::uniqueSlug(slugify($title));
                $categoryId = isset($source['category_id']) && $source['category_id'] !== null ? (int) $source['category_id'] : null;
                $status = $autoPublish ? 'published' : 'draft';
                $publishedAt = $autoPublish ? date('Y-m-d H:i:s') : null;

                // Harici içerik ve AI çıktısı HTML'e çevrilip beyaz listeye göre temizlenir.
                $bodyHtml = self::markdownToHtml($body);
                $sourceName = trim((string) $source['name']);
                $authorName = trim((string) $author['name']);
                $attribution = '<hr><p><em>Kaynak: <a href="' . e($link) . '">' . e($sourceName) . '</a> — ' . e($authorName) . '</em></p>';
                $body = Security::sanitizeHtml($bodyHtml . "\n" . $attribution);

                $postId = Post::create([
                    'type' => 'post',
                    'title' => $title,
                    'slug' => $slug,
                    'excerpt' => $excerpt,
                    'content' => $body,
                    'category_id' => $categoryId,
                    'status' => $status,
                    'featured_image' => '',
                    'seo_title' => $title,
                    'seo_description' => $excerpt,
                    'source_url' => $link,
                    'published_at' => $publishedAt,
                ]);
                if ($autoPublish) {
                    PublicationService::processPost($postId);
                }

                // Tags.
                $tagIds = [];
                foreach (array_slice($tags, 0, 8) as $tagName) {
                    $tagName = trim((string) $tagName);
                    if ($tagName === '') {
                        continue;
                    }
                    $tagSlug = slugify($tagName);
                    $tag = Tag::findBySlug($tagSlug);
                    if ($tag === null) {
                        $tagId = Tag::create($tagName, $tagSlug);
                    } else {
                        $tagId = (int) $tag['id'];
                    }
                    $tagIds[] = $tagId;
                }
                Tag::syncPost($postId, $tagIds);

                $generated++;
                $articles[] = [
                    'id' => $postId,
                    'title' => $title,
                    'authorId' => $author['id'],
                    'status' => $status,
                    'mode' => $mode,
                ];
            } catch (\Throwable $e) {
                $skipped++;
                $genErrors[] = $e->getMessage();
            }
        }

        $status = 'ok';
        if ($errors !== [] && $generated === 0 && $selected === []) {
            $status = 'error';
        } elseif ($errors !== [] || $genErrors !== []) {
            $status = 'partial';
        }
        $messages = [];
        if ($generated > 0) {
            $messages[] = $generated . ' yazı üretildi';
        }
        if ($skipped > 0) {
            $messages[] = $skipped . ' içerik atlandı (' . ($genErrors[0] ?? '') . ')';
        }
        if (count($errors) > 0) {
            $messages[] = count($errors) . ' kaynak hatası';
        }
        if ($messages === []) {
            $messages[] = 'Yeni içerik bulunamadı.';
        }
        $message = implode('; ', $messages);
        $errorText = json_encode(array_merge($errors, array_map(static fn (string $e): array => ['error' => $e], $genErrors)), JSON_UNESCAPED_UNICODE);

        BotRun::finish($runId, $status, $fetched, $generated, $skipped, $errorText ?: '[]', $message);

        return [
            'runId' => $runId,
            'status' => $status,
            'fetched' => $fetched,
            'generated' => $generated,
            'skipped' => $skipped,
            'errors' => array_merge($errors, array_map(static fn (string $e): array => ['error' => $e], $genErrors)),
            'articles' => $articles,
            'message' => $message,
        ];
    }

    private static function buildSystemPrompt(array $author): string
    {
        $siteTitle = setting('site_title', 'Tamio');
        $siteUrl = rtrim(url('/'), '/');
        $name = (string) $author['name'];
        $style = (string) ($author['style'] ?? '');
        $bio = (string) ($author['bio'] ?? '');
        return "Sen {$siteTitle} ({$siteUrl}) yazarı \"{$name}\" için çalışan bir editoryal ajansın.\n"
            . "Tema: {$bio}\nTon: {$style}\n"
            . "Verilen haberi analiz edip özgün bir Türkçe makale üret. Çıktıyı SADECE JSON olarak ver: "
            . '{"title": string, "excerpt": string, "body": string, "tags": string[]}.' . "\n"
            . "body 350-550 kelime, markdown ile 2-4 başlık (##) ve kısa sonu. excerpt 150-250 karakter. tags en fazla 5 etiket.";
    }

    private static function markdownToHtml(string $text): string
    {
        $blocks = preg_split('/\R{2,}/', trim($text)) ?: [];
        $html = [];
        foreach ($blocks as $block) {
            $block = trim($block);
            if ($block === '') {
                continue;
            }
            if (preg_match('/^###\s+(.+)$/', $block, $m) === 1) {
                $html[] = '<h3>' . e(trim($m[1])) . '</h3>';
            } elseif (preg_match('/^##\s+(.+)$/', $block, $m) === 1) {
                $html[] = '<h2>' . e(trim($m[1])) . '</h2>';
            } else {
                $html[] = '<p>' . nl2br(e($block), false) . '</p>';
            }
        }
        return implode("\n", $html);
    }

    private static function buildUserPrompt(array $item, array $source): string
    {
        $parts = [];
        $parts[] = 'Kaynak adı: ' . (string) $source['name'];
        $parts[] = 'Kaynak başlığı: ' . (string) $item['title'];
        $parts[] = 'Kaynak bağlantısı: ' . (string) $item['link'];
        if (!empty($item['description'])) {
            $parts[] = 'Kaynak özeti:';
            $parts[] = (string) $item['description'];
        }
        if (!empty($item['content'])) {
            $parts[] = 'Kaynak içeriği:';
            $parts[] = self::truncate((string) $item['content'], 5000);
        }
        $parts[] = 'Bu konuda özgün bir editoryal yazı üret.';
        return implode("\n", $parts);
    }

    private static function truncate(string $text, int $length): string
    {
        if (mb_strlen($text, 'UTF-8') <= $length) {
            return $text;
        }
        return rtrim(mb_substr($text, 0, $length - 1, 'UTF-8')) . '…';
    }
}
