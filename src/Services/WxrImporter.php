<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Security;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\Tag;
use App\Models\User;
use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * WordPress WXR (XML) içe aktarıcı: güvenli XML ayrıştırma, önizleme,
 * parça parça işleme, kaldığı yerden devam ve kopya/XXE/SSRF korumaları.
 */
final class WxrImporter
{
    public const CHUNK_SIZE = 2;
    public const MAX_CHUNK_SIZE = 50;
    private const CHUNK_TARGET_SECONDS = 3.0;
    public const MAX_BYTES = 10 * 1024 * 1024;
    private const MAX_ERRORS = 50;

    public static function baseDir(): string
    {
        return rtrim((string) config('storage_dir'), '/\\') . '/imports';
    }

    public static function jobDir(string $token): ?string
    {
        if (preg_match('/^[a-f0-9]{32}$/', $token) !== 1) {
            return null;
        }
        return self::baseDir() . '/' . $token;
    }

    /** @return array{ok: bool, error?: string, state?: array<string, mixed>} */
    public static function createFromFile(string $tmpPath, string $originalName): array
    {
        if (!is_file($tmpPath)) {
            return ['ok' => false, 'error' => 'XML dosyası bulunamadı.'];
        }
        $size = (int) filesize($tmpPath);
        if ($size <= 0 || $size > self::MAX_BYTES) {
            return ['ok' => false, 'error' => 'WXR dosyası boş veya 10 MB sınırından büyük.'];
        }
        $raw = @file_get_contents($tmpPath);
        if (!is_string($raw) || $raw === '') {
            return ['ok' => false, 'error' => 'WXR dosyası okunamadı.'];
        }
        $parsed = self::parseWxr($raw);
        if (($parsed['ok'] ?? false) !== true) {
            return ['ok' => false, 'error' => (string) ($parsed['error'] ?? 'WXR dosyası ayrıştırılamadı.')];
        }
        $tasks = $parsed['tasks'];
        $token = bin2hex(random_bytes(16));
        $dir = self::jobDir($token);
        if ($dir === null || (!is_dir($dir) && !mkdir($dir, 0770, true) && !is_dir($dir))) {
            return ['ok' => false, 'error' => 'Aktarım çalışma klasörü oluşturulamadı.'];
        }
        $dataFile = $dir . '/data.json';
        $encoded = json_encode(['tasks' => $tasks], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded === false || file_put_contents($dataFile, $encoded, LOCK_EX) === false) {
            self::removeDir($dir);
            return ['ok' => false, 'error' => 'Aktarım verisi kaydedilemedi.'];
        }
        $state = [
            'id' => $token,
            'original_name' => mb_substr(basename($originalName), 0, 200, 'UTF-8'),
            'created_at' => time(),
            'updated_at' => time(),
            'stage' => 'preview',
            'total' => count($tasks),
            'processed' => 0,
            'chunk_size' => self::CHUNK_SIZE,
            'counts' => $parsed['counts'],
            'sample' => $parsed['sample'],
            'created' => 0,
            'skipped' => 0,
            'comments' => 0,
            'images' => 0,
            'redirects' => 0,
            'authors_created' => 0,
            'errors' => [],
            'image_cache' => [],
            'author_map' => [],
        ];
        if (!self::saveState($state)) {
            self::removeDir($dir);
            return ['ok' => false, 'error' => 'Aktarım durumu kaydedilemedi.'];
        }
        return ['ok' => true, 'state' => $state];
    }

    /** @return array<string, mixed>|null */
    public static function loadState(string $token): ?array
    {
        $dir = self::jobDir($token);
        if ($dir === null) {
            return null;
        }
        $file = $dir . '/state.json';
        if (!is_file($file)) {
            return null;
        }
        $decoded = json_decode((string) file_get_contents($file), true);
        return is_array($decoded) && ($decoded['id'] ?? '') === $token ? $decoded : null;
    }

    /** @param array<string, mixed> $state */
    private static function saveState(array $state): bool
    {
        $dir = self::jobDir((string) ($state['id'] ?? ''));
        if ($dir === null || !is_dir($dir)) {
            return false;
        }
        $state['updated_at'] = time();
        $encoded = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            return false;
        }
        $tmp = $dir . '/state.json.tmp';
        if (file_put_contents($tmp, $encoded, LOCK_EX) === false) {
            return false;
        }
        return @rename($tmp, $dir . '/state.json');
    }

    /** @return list<array<string, mixed>> */
    public static function activeJobs(): array
    {
        $base = self::baseDir();
        if (!is_dir($base)) {
            return [];
        }
        $jobs = [];
        foreach (scandir($base) ?: [] as $entry) {
            if (preg_match('/^[a-f0-9]{32}$/', $entry) !== 1) {
                continue;
            }
            $state = self::loadState($entry);
            if ($state === null) {
                continue;
            }
            $state['id'] = $entry;
            if (($state['stage'] ?? '') !== 'done') {
                $jobs[] = $state;
            }
        }
        usort($jobs, static fn (array $a, array $b): int => (int) ($b['updated_at'] ?? 0) <=> (int) ($a['updated_at'] ?? 0));
        return array_slice($jobs, 0, 10);
    }

    public static function cancelJob(string $token): bool
    {
        $dir = self::jobDir($token);
        if ($dir === null || !is_dir($dir)) {
            return false;
        }
        self::removeDir($dir);
        return true;
    }

    private static function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            if ($item instanceof \SplFileInfo) {
                $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
            }
        }
        @rmdir($dir);
    }

    /** @return array{ok: bool, error?: string, state?: array<string, mixed>} */
    public static function processChunk(string $token, int $limit = 0): array
    {
        $state = self::loadState($token);
        $dir = self::jobDir($token);
        if ($state === null || $dir === null) {
            return ['ok' => false, 'error' => 'Aktarım işi bulunamadı.'];
        }
        if (($state['stage'] ?? '') === 'done') {
            return ['ok' => true, 'state' => $state];
        }
        if ($limit <= 0) {
            $limit = (int) ($state['chunk_size'] ?? self::CHUNK_SIZE);
        }
        $limit = max(1, min(self::MAX_CHUNK_SIZE, $limit));
        $startedAt = microtime(true);
        $lockHandle = @fopen($dir . '/.lock', 'c');
        if ($lockHandle === false) {
            return ['ok' => false, 'error' => 'Aktarım kilidi açılamadı.'];
        }
        if (!flock($lockHandle, LOCK_EX | LOCK_NB)) {
            fclose($lockHandle);
            return ['ok' => false, 'error' => 'Aktarım şu anda başka bir istekte işleniyor.'];
        }
        try {
            $dataFile = $dir . '/data.json';
            if (!is_file($dataFile)) {
                return ['ok' => false, 'error' => 'Aktarım verisi bulunamadı.'];
            }
            $decoded = json_decode((string) file_get_contents($dataFile), true);
            $tasks = is_array($decoded) ? ($decoded['tasks'] ?? null) : null;
            if (!is_array($tasks)) {
                return ['ok' => false, 'error' => 'Aktarım verisi bozuk.'];
            }
            $total = count($tasks);
            $state['total'] = $total;
            $state['stage'] = 'processing';
            $start = max(0, min($total, (int) ($state['processed'] ?? 0)));
            $end = min($total, $start + $limit);
            for ($i = $start; $i < $end; $i++) {
                $task = is_array($tasks[$i] ?? null) ? $tasks[$i] : [];
                try {
                    self::processTask($task, $state);
                } catch (\Throwable $error) {
                    $state['errors'][] = [
                        'index' => $i + 1,
                        'title' => mb_substr((string) ($task['title'] ?? $task['url'] ?? 'Kayıt'), 0, 120, 'UTF-8'),
                        'message' => mb_substr($error->getMessage(), 0, 300, 'UTF-8'),
                    ];
                    if (count($state['errors']) > self::MAX_ERRORS) {
                        $state['errors'] = array_slice($state['errors'], -self::MAX_ERRORS);
                    }
                    error_log('WXR import task failed: ' . $error->getMessage());
                }
                $state['processed'] = $i + 1;
                self::saveState($state);
            }
            if ((int) $state['processed'] >= $total) {
                $state['stage'] = 'done';
                self::saveState($state);
                @unlink($dataFile);
            } else {
                // Parça boyutunu harcanan süreye göre büyüt veya küçült.
                $elapsed = max(0.001, microtime(true) - $startedAt);
                if ($elapsed < 1.0) {
                    $next = $limit * 2;
                } elseif ($elapsed > 6.0) {
                    $next = (int) floor($limit * self::CHUNK_TARGET_SECONDS / $elapsed);
                } else {
                    $next = $limit;
                }
                $state['chunk_size'] = max(1, min(self::MAX_CHUNK_SIZE, $next));
                self::saveState($state);
            }
            return ['ok' => true, 'state' => $state];
        } finally {
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    /**
     * @param array<string, mixed> $task
     * @param array<string, mixed> $state
     */
    private static function processTask(array $task, array &$state): void
    {
        $kind = (string) ($task['kind'] ?? '');
        if ($kind === 'media') {
            $url = trim((string) ($task['url'] ?? ''));
            if ($url !== '' && array_key_exists($url, $state['image_cache'])) {
                return; // Aynı aktarımda yazı içinde zaten işlendi; atlanan sayılmaz.
            }
            if ($url !== '' && Security::isSafeUrl($url, ['http', 'https'])) {
                $existingStmt = Database::pdo()->prepare('SELECT path FROM media_meta WHERE source = :source LIMIT 1');
                $existingStmt->execute([':source' => $url]);
                $existingPath = $existingStmt->fetchColumn();
                if (is_string($existingPath) && $existingPath !== '' && Media::isStoredPath($existingPath)) {
                    $state['image_cache'][$url] = $existingPath;
                    $state['skipped']++;
                    return;
                }
            }
            self::importImage($url, (string) ($task['alt'] ?? ''), $state);
            return;
        }
        if ($kind !== 'post') {
            return;
        }

        $marker = trim((string) ($task['source_marker'] ?? ''));
        if ($marker !== '' && Post::findBySourceUrl($marker) !== null) {
            $state['skipped']++;
            return;
        }

        $authorId = self::resolveAuthor(is_array($task['author'] ?? null) ? $task['author'] : [], $state);
        $content = (string) ($task['content'] ?? '');
        $featuredUrl = trim((string) ($task['featured_url'] ?? ''));
        $featuredImage = '';
        if ($featuredUrl !== '') {
            $featuredImage = self::importImage($featuredUrl, (string) ($task['featured_alt'] ?? ''), $state) ?? '';
        }
        if (preg_match_all('/<img\b[^>]*\bsrc=(["\'])(https?:\/\/[^"\']+)\1/i', $content, $matches) > 0) {
            $seen = [];
            foreach ($matches[2] ?? [] as $inlineUrl) {
                $inlineUrl = html_entity_decode((string) $inlineUrl, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (isset($seen[$inlineUrl]) || count($seen) >= 5) {
                    continue;
                }
                $seen[$inlineUrl] = true;
                $localPath = self::importImage($inlineUrl, '', $state);
                if ($localPath !== null) {
                    $content = str_replace((string) $inlineUrl, $localPath, $content);
                }
            }
        }
        $content = Security::sanitizeHtml($content);
        $title = trim(strip_tags((string) ($task['title'] ?? '')));
        if ($title === '') {
            $title = 'Başlıksız içerik';
        }
        $excerpt = trim(strip_tags((string) ($task['excerpt'] ?? '')));
        if ($excerpt === '') {
            $excerpt = excerpt_text($content, 180);
        }
        $excerpt = mb_substr($excerpt, 0, 400, 'UTF-8');
        $type = ($task['type'] ?? '') === 'page' ? 'page' : 'post';
        $status = ($task['status'] ?? '') === 'published' ? 'published' : 'draft';
        $publishedAt = $status === 'published' ? (string) ($task['published_at'] ?? '') : null;
        if ($publishedAt === '') {
            $publishedAt = null;
        }
        $baseSlug = slugify((string) ($task['slug'] ?? ''));
        if ($baseSlug === '') {
            $baseSlug = slugify($title);
        }
        $slug = Post::uniqueSlug($baseSlug);
        $newPath = '/' . $slug;

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $categoryId = null;
            foreach ((array) ($task['categories'] ?? []) as $category) {
                if (!is_array($category)) {
                    continue;
                }
                $name = trim(strip_tags((string) ($category['name'] ?? '')));
                if ($name === '') {
                    continue;
                }
                $categorySlug = slugify((string) ($category['slug'] ?? '')) ?: slugify($name);
                $existing = Category::findBySlug($categorySlug);
                $categoryId = $existing !== null
                    ? (int) $existing['id']
                    : Category::create(mb_substr($name, 0, 120, 'UTF-8'), Category::uniqueSlug($categorySlug), '');
                break; // Tamio yazı başına tek kategori tutar.
            }
            $postId = Post::create([
                'type' => $type,
                'title' => mb_substr($title, 0, 200, 'UTF-8'),
                'slug' => $slug,
                'excerpt' => $excerpt,
                'content' => $content,
                'category_id' => $categoryId,
                'status' => $status,
                'featured_image' => $featuredImage,
                'is_headline' => 0,
                'seo_title' => '',
                'seo_description' => '',
                'focus_keyword' => '',
                'robots' => '',
                'source_url' => $marker,
                'published_at' => $publishedAt,
                'author_id' => $authorId,
            ]);
            $tagIds = [];
            foreach (array_slice((array) ($task['tags'] ?? []), 0, 30) as $tag) {
                if (!is_array($tag)) {
                    continue;
                }
                $name = trim(strip_tags((string) ($tag['name'] ?? '')));
                if ($name === '') {
                    continue;
                }
                $tagSlug = slugify((string) ($tag['slug'] ?? '')) ?: slugify($name);
                $existingTag = Tag::findBySlug($tagSlug);
                $tagIds[] = $existingTag !== null
                    ? (int) $existingTag['id']
                    : Tag::create(mb_substr($name, 0, 80, 'UTF-8'), Tag::uniqueSlug($tagSlug));
            }
            if ($tagIds !== []) {
                Tag::syncPost($postId, array_values(array_unique($tagIds)));
            }

            $oldPath = (string) ($task['old_path'] ?? '');
            if ($oldPath !== '' && $oldPath !== '/' && $oldPath !== $newPath && str_starts_with($oldPath, '/') && !str_starts_with($oldPath, '//') && !str_contains($oldPath, '\\')) {
                Redirect::create($oldPath, $newPath, 301);
                $state['redirects']++;
            }

            $comments = is_array($task['comments'] ?? null) ? $task['comments'] : [];
            if ($comments !== []) {
                $state['comments'] += self::importComments($postId, $comments);
            }
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
        $state['created']++;
    }

    /**
     * @param list<array<string, mixed>> $comments
     */
    private static function importComments(int $postId, array $comments): int
    {
        $pdo = Database::pdo();
        $insert = $pdo->prepare(
            'INSERT INTO comments (post_id, parent_id, author_name, author_email, author_url, content, ip, status, created_at)
             VALUES (:post_id, :parent_id, :name, :email, :url, :content, :ip, :status, :created_at)'
        );
        $insertOne = static function (array $comment, ?int $parentId) use ($insert, $pdo, $postId): ?array {
            $content = trim(strip_tags((string) ($comment['content'] ?? '')));
            if ($content === '') {
                return null;
            }
            $statusRaw = trim((string) ($comment['approved'] ?? '0'));
            $status = match (true) {
                $statusRaw === '1' => 'approved',
                strtolower($statusRaw) === 'spam' => 'spam',
                strtolower($statusRaw) === 'trash' => 'trash',
                default => 'pending',
            };
            $email = trim((string) ($comment['email'] ?? ''));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $email = '';
            }
            $url = trim((string) ($comment['url'] ?? ''));
            if ($url !== '' && !Security::isSafeUrl($url, ['http', 'https'])) {
                $url = '';
            }
            $date = self::parseDate((string) ($comment['date_gmt'] ?? ''), (string) ($comment['date'] ?? '')) ?? date('Y-m-d H:i:s');
            $oldId = trim((string) ($comment['id'] ?? ''));
            $insert->execute([
                ':post_id' => $postId,
                ':parent_id' => $parentId,
                ':name' => mb_substr(trim(strip_tags((string) ($comment['author'] ?? ''))) ?: 'Anonim', 0, 80, 'UTF-8'),
                ':email' => mb_substr($email, 0, 150, 'UTF-8'),
                ':url' => mb_substr($url, 0, 200, 'UTF-8'),
                ':content' => mb_substr($content, 0, 2000, 'UTF-8'),
                ':ip' => mb_substr(trim((string) ($comment['ip'] ?? '')), 0, 45, 'UTF-8'),
                ':status' => $status,
                ':created_at' => $date,
            ]);
            return [$oldId, (int) $pdo->lastInsertId()];
        };
        $pending = [];
        $seenIds = [];
        foreach ($comments as $comment) {
            if (!is_array($comment)) {
                continue;
            }
            $type = strtolower(trim((string) ($comment['type'] ?? '')));
            if (in_array($type, ['pingback', 'trackback'], true)) {
                continue;
            }
            $oldId = trim((string) ($comment['id'] ?? ''));
            if ($oldId !== '') {
                if (isset($seenIds[$oldId])) {
                    continue; // Aynı WXR içindeki yinelenen yorum kimliği.
                }
                $seenIds[$oldId] = true;
            }
            $pending[] = $comment;
        }
        // Ebeveyni olan yorumları, ebeveyni işlendikten sonra ekle.
        $map = [];
        $count = 0;
        while ($pending !== []) {
            $remaining = [];
            $progress = false;
            foreach ($pending as $comment) {
                $oldParent = trim((string) ($comment['parent'] ?? ''));
                if ($oldParent !== '' && $oldParent !== '0' && !isset($map[$oldParent])) {
                    $remaining[] = $comment;
                    continue;
                }
                $progress = true;
                $parentId = ($oldParent !== '' && isset($map[$oldParent])) ? $map[$oldParent] : null;
                $imported = $insertOne($comment, $parentId);
                if ($imported === null) {
                    continue;
                }
                [$oldId, $newId] = $imported;
                if ($oldId !== '') {
                    $map[$oldId] = $newId;
                }
                $count++;
            }
            if (!$progress) {
                // Ebeveyni bulunmayan ya da döngüsel yanıtları kök yorum olarak ekle.
                foreach ($remaining as $comment) {
                    $imported = $insertOne($comment, null);
                    if ($imported === null) {
                        continue;
                    }
                    [$oldId, $newId] = $imported;
                    if ($oldId !== '') {
                        $map[$oldId] = $newId;
                    }
                    $count++;
                }
                break;
            }
            $pending = $remaining;
        }
        return $count;
    }

    /**
     * @param array<string, mixed> $author
     * @param array<string, mixed> $state
     */
    private static function resolveAuthor(array $author, array &$state): ?int
    {
        $login = trim((string) ($author['login'] ?? ''));
        $name = trim((string) ($author['name'] ?? ''));
        $email = trim((string) ($author['email'] ?? ''));
        $key = $login !== '' ? $login : $name;
        if ($key === '') {
            $current = Auth::user();
            return $current !== null ? (int) $current['id'] : null;
        }
        if (isset($state['author_map'][$key])) {
            $mapped = User::find((int) $state['author_map'][$key]);
            if ($mapped !== null) {
                return (int) $mapped['id'];
            }
        }
        $existing = null;
        if ($login !== '') {
            $existing = User::findByUsername($login);
        }
        if ($existing === null && $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            $existing = User::findByEmail($email);
        }
        if ($existing === null && $name !== '') {
            $existing = User::findByUsername($name);
        }
        if ($existing === null) {
            $base = slugify($login !== '' ? $login : $name);
            if ($base === '') {
                $base = 'yazar';
            }
            $base = mb_substr($base, 0, 60, 'UTF-8');
            $username = $base;
            $suffix = 2;
            while (User::findByUsername($username) !== null) {
                $username = $base . '-' . $suffix++;
            }
            $useEmail = ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false && User::findByEmail($email) === null)
                ? $email
                : $base . '@wxr-import.local';
            $emailSuffix = 2;
            while (User::findByEmail($useEmail) !== null) {
                $useEmail = $base . '-' . $emailSuffix++ . '@wxr-import.local';
            }
            $id = User::create($username, $useEmail, bin2hex(random_bytes(16)), 'author');
            $state['authors_created']++;
            $existing = User::find($id);
        }
        $id = $existing !== null ? (int) $existing['id'] : null;
        if ($id !== null) {
            $state['author_map'][$key] = $id;
        }
        return $id;
    }

    /**
     * @param array<string, mixed> $state
     */
    private static function importImage(string $url, string $alt, array &$state): ?string
    {
        $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($url === '') {
            return null;
        }
        if (array_key_exists($url, $state['image_cache'])) {
            $cached = (string) $state['image_cache'][$url];
            return $cached !== '' ? $cached : null;
        }
        $path = null;
        if (Security::isSafeUrl($url, ['http', 'https']) && Security::isSafeExternalUrl($url, ['http', 'https'])) {
            [$imported, $error] = Media::importFromUrl($url, $alt, $url);
            if ($imported !== null) {
                $path = $imported;
                $state['images']++;
            } elseif ($error !== null) {
                $state['errors'][] = ['index' => (int) ($state['processed'] ?? 0) + 1, 'title' => 'Görsel', 'message' => $error . ' (' . mb_substr($url, 0, 120, 'UTF-8') . ')'];
                if (count($state['errors']) > self::MAX_ERRORS) {
                    $state['errors'] = array_slice($state['errors'], -self::MAX_ERRORS);
                }
            }
        }
        $state['image_cache'][$url] = $path ?? '';
        return $path;
    }

    /** @return array{ok: bool, error?: string, tasks?: list<array<string, mixed>>, counts?: array<string,int>, sample?: list<array<string,mixed>>} */
    private static function parseWxr(string $raw): array
    {
        if (stripos($raw, '<!DOCTYPE') !== false || stripos($raw, '<!ENTITY') !== false) {
            return ['ok' => false, 'error' => 'XML güvenlik denetimi: DOCTYPE ve varlık (ENTITY) tanımları kabul edilmez.'];
        }
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $dom = new DOMDocument();
        $dom->resolveExternals = false;
        $dom->substituteEntities = false;
        $loaded = $dom->loadXML($raw, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT);
        $xmlErrors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$loaded || $dom->doctype !== null) {
            $message = $xmlErrors !== [] ? trim((string) $xmlErrors[0]->message) : 'Geçersiz XML.';
            return ['ok' => false, 'error' => 'WXR XML ayrıştırılamadı: ' . $message];
        }
        $xp = new DOMXPath($dom);
        $channelNode = $xp->query('/*[local-name()="rss"]/*[local-name()="channel"]')->item(0);
        if (!$channelNode instanceof DOMElement) {
            $channelNode = $xp->query('//*[local-name()="channel"]')->item(0);
        }
        if (!$channelNode instanceof DOMElement) {
            return ['ok' => false, 'error' => 'Bu dosya bir WXR (WordPress) akışı değil: channel bulunamadı.'];
        }
        $channelTitle = self::childText($channelNode, 'title');
        $channelLink = self::childText($channelNode, 'link');
        $siteKey = parse_url($channelLink, PHP_URL_HOST) ?: 'site';

        $authors = [];
        foreach (self::childElements($channelNode, 'author', 'wordpress.org/export') as $authorEl) {
            $login = trim(self::childText($authorEl, 'author_login', 'wordpress.org/export'));
            $display = trim(self::childText($authorEl, 'author_display_name', 'wordpress.org/export'));
            $email = trim(self::childText($authorEl, 'author_email', 'wordpress.org/export'));
            $key = $login !== '' ? $login : $display;
            if ($key !== '') {
                $authors[$key] = ['login' => $login !== '' ? $login : $key, 'name' => $display !== '' ? $display : $login, 'email' => $email];
            }
        }

        $postTasks = [];
        $mediaTasks = [];
        $attachments = [];
        $categorySet = [];
        $tagSet = [];
        $commentCount = 0;
        $sample = [];

        foreach (self::childElements($channelNode, 'item') as $item) {
            $type = strtolower(trim(self::childText($item, 'post_type', 'wordpress.org/export')));
            if ($type === '') {
                $type = 'post';
            }
            $postId = trim(self::childText($item, 'post_id', 'wordpress.org/export'));
            $title = trim(strip_tags(self::childText($item, 'title')));
            $link = trim(self::childText($item, 'link'));
            $guid = trim(self::childText($item, 'guid'));
            $postName = trim(self::childText($item, 'post_name', 'wordpress.org/export'));
            $rawContent = self::childText($item, 'encoded', 'purl.org/rss');
            $rawExcerpt = self::childText($item, 'encoded', 'wordpress.org/export');
            $meta = self::itemMeta($item);
            $thumbnailId = trim((string) ($meta['_thumbnail_id'] ?? ''));
            $attachmentAlt = trim((string) ($meta['_wp_attachment_image_alt'] ?? ''));

            if ($type === 'attachment') {
                $url = trim(self::childText($item, 'attachment_url', 'wordpress.org/export'));
                if ($url === '') {
                    $url = $guid !== '' ? $guid : $link;
                }
                if ($url !== '' && $postId !== '') {
                    $attachments[$postId] = ['url' => $url, 'alt' => $attachmentAlt, 'title' => $title];
                    $mediaTasks[] = ['kind' => 'media', 'source_id' => $postId, 'url' => $url, 'alt' => $attachmentAlt, 'title' => $title !== '' ? $title : 'Görsel'];
                }
                continue;
            }
            if (!in_array($type, ['post', 'page'], true)) {
                continue;
            }
            $statusRaw = strtolower(trim(self::childText($item, 'status', 'wordpress.org/export')));
            $status = in_array($statusRaw, ['publish', 'future'], true) ? 'published' : 'draft';
            $date = self::parseDate(
                self::childText($item, 'post_date_gmt', 'wordpress.org/export'),
                self::childText($item, 'post_date', 'wordpress.org/export')
            );
            $creator = trim(self::childText($item, 'creator', 'purl.org/dc/elements/1.1/'));
            $author = $authors[$creator] ?? ['login' => $creator, 'name' => $creator, 'email' => ''];
            $categories = [];
            $tags = [];
            foreach (self::childElements($item, 'category') as $categoryEl) {
                $domain = strtolower(trim($categoryEl->getAttribute('domain')));
                $name = trim(strip_tags($categoryEl->textContent));
                if ($name === '') {
                    continue;
                }
                $nicename = trim($categoryEl->getAttribute('nicename'));
                $entry = ['name' => $name, 'slug' => slugify($nicename !== '' ? $nicename : $name)];
                if ($domain === 'post_tag') {
                    $key = $entry['slug'] !== '' ? $entry['slug'] : slugify($name);
                    $entry['slug'] = $key;
                    $tagSet[$key] = $name;
                    $tags[$key] = $entry;
                } elseif ($domain === 'category' || $domain === '') {
                    $key = $entry['slug'] !== '' ? $entry['slug'] : slugify($name);
                    $entry['slug'] = $key;
                    $categorySet[$key] = $name;
                    $categories[$key] = $entry;
                }
            }
            $comments = [];
            foreach (self::childElements($item, 'comment', 'wordpress.org/export') as $commentEl) {
                $comment = [
                    'id' => trim(self::childText($commentEl, 'comment_id', 'wordpress.org/export')),
                    'author' => trim(self::childText($commentEl, 'comment_author', 'wordpress.org/export')),
                    'email' => trim(self::childText($commentEl, 'comment_author_email', 'wordpress.org/export')),
                    'url' => trim(self::childText($commentEl, 'comment_author_url', 'wordpress.org/export')),
                    'ip' => trim(self::childText($commentEl, 'comment_author_IP', 'wordpress.org/export')),
                    'date_gmt' => trim(self::childText($commentEl, 'comment_date_gmt', 'wordpress.org/export')),
                    'date' => trim(self::childText($commentEl, 'comment_date', 'wordpress.org/export')),
                    'content' => self::childText($commentEl, 'comment_content', 'wordpress.org/export'),
                    'approved' => trim(self::childText($commentEl, 'comment_approved', 'wordpress.org/export')),
                    'parent' => trim(self::childText($commentEl, 'comment_parent', 'wordpress.org/export')),
                    'type' => trim(self::childText($commentEl, 'comment_type', 'wordpress.org/export')),
                ];
                $comments[] = $comment;
                if (!in_array(strtolower($comment['type']), ['pingback', 'trackback'], true)) {
                    $commentCount++;
                }
            }
            $oldPath = '';
            if ($link !== '') {
                $path = parse_url($link, PHP_URL_PATH);
                if (is_string($path) && $path !== '' && str_starts_with($path, '/') && !str_starts_with($path, '//') && !str_contains($path, '\\')) {
                    $oldPath = rtrim($path, '/');
                    if ($oldPath === '') {
                        $oldPath = '/';
                    }
                }
            }
            $marker = '';
            if ($link !== '' && Security::isSafeUrl($link, ['http', 'https'])) {
                $marker = $link;
            } elseif ($postId !== '') {
                $marker = 'wxr:' . $siteKey . ':' . $postId;
            } else {
                $marker = 'wxr:' . $siteKey . ':' . md5($title . '|' . $date);
            }
            $sanitizedContent = Security::sanitizeHtml($rawContent);
            $cleanTitle = $title !== '' ? mb_substr($title, 0, 200, 'UTF-8') : 'Başlıksız içerik';
            $task = [
                'kind' => 'post',
                'type' => $type,
                'source_id' => $postId,
                'title' => $cleanTitle,
                'slug' => $postName !== '' ? $postName : $cleanTitle,
                'status' => $status,
                'published_at' => $date,
                'author' => $author,
                'content' => $sanitizedContent,
                'excerpt' => trim(strip_tags($rawExcerpt)),
                'categories' => array_values($categories),
                'tags' => array_values($tags),
                'old_path' => $oldPath,
                'source_marker' => $marker,
                'thumbnail_id' => $thumbnailId,
                'featured_url' => '',
                'featured_alt' => '',
                'comments' => $comments,
            ];
            $postTasks[] = $task;
            if (count($sample) < 8) {
                $sample[] = [
                    'title' => $cleanTitle,
                    'type' => $type,
                    'status' => $status,
                    'date' => $date ?? '',
                    'author' => (string) ($author['name'] ?? ''),
                    'comments' => count($comments),
                ];
            }
        }

        // Ek dosyalar yazıdan sonra listelenmiş olabilir; küçük resim bağlantılarını sonra çöz.
        foreach ($postTasks as &$postTask) {
            $thumbId = (string) ($postTask['thumbnail_id'] ?? '');
            if ($thumbId !== '' && isset($attachments[$thumbId])) {
                $postTask['featured_url'] = (string) $attachments[$thumbId]['url'];
                $postTask['featured_alt'] = (string) $attachments[$thumbId]['alt'];
            }
            unset($postTask['thumbnail_id']);
        }
        unset($postTask);
        $tasks = array_merge($postTasks, $mediaTasks);
        if ($tasks === []) {
            return ['ok' => false, 'error' => 'WXR dosyasında içe aktarılabilecek yazı, sayfa veya görsel bulunamadı.'];
        }
        $counts = [
            'posts' => count(array_filter($postTasks, static fn (array $t): bool => $t['type'] === 'post')),
            'pages' => count(array_filter($postTasks, static fn (array $t): bool => $t['type'] === 'page')),
            'categories' => count($categorySet),
            'tags' => count($tagSet),
            'authors' => count($authors),
            'comments' => $commentCount,
            'images' => count($mediaTasks),
            'tasks' => count($tasks),
        ];
        return ['ok' => true, 'tasks' => $tasks, 'counts' => $counts, 'sample' => $sample];
    }

    /** @return array<string, string> */
    private static function itemMeta(DOMElement $item): array
    {
        $meta = [];
        foreach (self::childElements($item, 'postmeta', 'wordpress.org/export') as $metaEl) {
            $key = trim(self::childText($metaEl, 'meta_key', 'wordpress.org/export'));
            if ($key !== '') {
                $meta[$key] = self::childText($metaEl, 'meta_value', 'wordpress.org/export');
            }
        }
        return $meta;
    }

    /** @return list<DOMElement> */
    private static function childElements(DOMElement $parent, string $localName, string $nsHint = ''): array
    {
        $result = [];
        foreach ($parent->childNodes as $node) {
            if (!$node instanceof DOMElement || $node->localName !== $localName) {
                continue;
            }
            if ($nsHint !== '' && !str_contains((string) $node->namespaceURI, $nsHint)) {
                continue;
            }
            $result[] = $node;
        }
        return $result;
    }

    private static function childText(DOMElement $parent, string $localName, string $nsHint = ''): string
    {
        $fallback = '';
        foreach ($parent->childNodes as $node) {
            if (!$node instanceof DOMElement || $node->localName !== $localName) {
                continue;
            }
            $ns = (string) $node->namespaceURI;
            if ($nsHint === '' || str_contains($ns, $nsHint)) {
                return trim($node->textContent);
            }
            if ($fallback === '') {
                $fallback = trim($node->textContent);
            }
        }
        return $fallback;
    }

    private static function parseDate(string $gmt, string $local): ?string
    {
        $gmt = trim($gmt);
        if ($gmt !== '' && !str_starts_with($gmt, '0000-00-00')) {
            $ts = strtotime($gmt . ' UTC');
            if ($ts !== false) {
                return gmdate('Y-m-d H:i:s', $ts);
            }
        }
        $local = trim($local);
        if ($local !== '' && !str_starts_with($local, '0000-00-00')) {
            $ts = strtotime($local);
            if ($ts !== false) {
                return date('Y-m-d H:i:s', $ts);
            }
        }
        return null;
    }
}
