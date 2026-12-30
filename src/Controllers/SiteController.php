<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HtmlToMarkdown;
use App\Core\PageCache;
use App\Core\Seo;
use App\Core\Settings;
use App\Models\AdSlot;
use App\Models\Category;
use App\Models\Comment;
use App\Models\ContentType;
use App\Models\PageView;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;

final class SiteController
{
    public function home(string $page = '1'): void
    {
        $pageNumber = max(1, (int) $page);
        if ((string) $pageNumber !== (string) $page && $page !== '1') {
            $this->notFound();
            return;
        }
        $perPage = max(1, min(30, (int) setting('posts_per_page', '9')));
        $result = Post::paginate('post', $pageNumber, $perPage);
        $headline = null;
        if ($pageNumber === 1) {
            PageView::record('/', null);
            $headline = Post::headline();
        }
        if ($pageNumber > 1 && $result['items'] === []) {
            $this->notFound();
            return;
        }

        $this->cachedView('site/home', [
            'posts' => $result['items'],
            'headline' => $headline,
            'total' => $result['total'],
            'page' => $pageNumber,
            'perPage' => $perPage,
            'seo' => Seo::paginatedHome($pageNumber),
            'showSidebar' => true,
        ]);
    }

    public function category(string $slug, string $page = '1'): void
    {
        $category = Category::findBySlug($slug);
        if ($category === null) {
            $this->notFound();
            return;
        }
        $pageNumber = max(1, (int) $page);
        $perPage = max(1, min(30, (int) setting('posts_per_page', '9')));
        $result = Post::paginate('post', $pageNumber, $perPage, (int) $category['id']);
        if ($pageNumber > 1 && $result['items'] === []) {
            $this->notFound();
            return;
        }

        $seo = Seo::category($category, $pageNumber);
        $totalPages = max(1, (int) ceil($result['total'] / $perPage));
        $seo['next'] = $pageNumber < $totalPages ? url('/kategori/' . $category['slug'] . '/sayfa/' . ($pageNumber + 1)) : null;

        $this->cachedView('site/category', [
            'category' => $category,
            'posts' => $result['items'],
            'total' => $result['total'],
            'page' => $pageNumber,
            'perPage' => $perPage,
            'seo' => $seo,
            'showSidebar' => true,
        ]);
    }

    public function tag(string $slug, string $page = '1'): void
    {
        $tag = Tag::findBySlug($slug);
        if ($tag === null) {
            $this->notFound();
            return;
        }
        $pageNumber = max(1, (int) $page);
        $perPage = max(1, min(30, (int) setting('posts_per_page', '9')));
        $items = Tag::postsByTag((int) $tag['id'], 100);
        $this->cachedView('site/tag', [
            'tag' => $tag,
            'posts' => $items,
            'seo' => Seo::tag($tag),
            'showSidebar' => true,
        ]);
    }

    public function author(string $username, string $page = '1'): void
    {
        $author = User::publicByUsername($username);
        if ($author === null) {
            $this->notFound();
            return;
        }
        $pageNumber = max(1, (int) $page);
        $perPage = max(1, min(30, (int) setting('posts_per_page', '9')));
        $result = Post::paginate('post', $pageNumber, $perPage, null, 'published', null, (int) $author['id']);
        if ($pageNumber > 1 && $result['items'] === []) {
            $this->notFound();
            return;
        }
        $displayName = trim((string) ($author['display_name'] ?? ''));
        $name = $displayName !== '' ? $displayName : (string) $author['username'];
        $canonical = url('/yazar/' . rawurlencode((string) $author['username']) . ($pageNumber > 1 ? '/sayfa/' . $pageNumber : ''));
        $bio = trim((string) ($author['bio'] ?? ''));
        $seo = [
            'title' => $name . ' | ' . setting('site_title', 'Tamio'),
            'description' => $bio !== '' ? $bio : $name . ' yazar profili ve yazıları.',
            'canonical' => $canonical,
            'robots' => 'index,follow,max-image-preview:large',
            'type' => 'profile',
            'image' => '',
            'jsonld' => [[
                '@context' => 'https://schema.org',
                '@type' => 'ProfilePage',
                'name' => $name,
                'url' => $canonical,
                'mainEntity' => [
                    '@type' => 'Person',
                    'name' => $name,
                    'description' => $bio,
                ],
            ]],
        ];
        $totalPages = max(1, (int) ceil($result['total'] / $perPage));
        $seo['next'] = $pageNumber < $totalPages ? url('/yazar/' . rawurlencode((string) $author['username']) . '/sayfa/' . ($pageNumber + 1)) : null;
        $this->cachedView('site/author', [
            'author' => $author,
            'posts' => $result['items'],
            'total' => $result['total'],
            'page' => $pageNumber,
            'perPage' => $perPage,
            'seo' => $seo,
            'showSidebar' => true,
        ]);
    }

    public function contentType(string $slug, string $page = '1'): void
    {
        $type = ContentType::find($slug);
        if ($type === null) {
            $this->notFound();
            return;
        }
        $pageNumber = max(1, (int) $page);
        $perPage = max(1, min(30, (int) setting('posts_per_page', '9')));
        $result = Post::paginate($type['slug'], $pageNumber, $perPage, null, 'published');
        if ($pageNumber > 1 && $result['items'] === []) {
            $this->notFound();
            return;
        }
        $canonical = url('/tur/' . $type['slug'] . ($pageNumber > 1 ? '/sayfa/' . $pageNumber : ''));
        $seo = [
            'title' => $type['name'] . ' | ' . setting('site_title', 'Tamio'),
            'description' => $type['name'] . ' listesi.',
            'canonical' => $canonical,
            'robots' => 'index,follow,max-image-preview:large',
            'type' => 'website',
            'image' => '',
            'jsonld' => [[
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                'name' => $type['name'],
                'url' => $canonical,
                'inLanguage' => setting('language', 'tr'),
            ]],
        ];
        $totalPages = max(1, (int) ceil($result['total'] / $perPage));
        $seo['next'] = $pageNumber < $totalPages ? url('/tur/' . $type['slug'] . '/sayfa/' . ($pageNumber + 1)) : null;
        $this->cachedView('site/content-type', [
            'contentType' => $type,
            'posts' => $result['items'],
            'total' => $result['total'],
            'page' => $pageNumber,
            'perPage' => $perPage,
            'seo' => $seo,
            'showSidebar' => true,
        ]);
    }

    public function show(string $slug): void
    {
        $post = Post::findBySlug($slug);
        if ($post === null) {
            $redirect = \App\Models\Redirect::findByOldPath('/' . $slug);
            if ($redirect !== null) {
                $target = (string) $redirect['new_path'];
                $isInternal = str_starts_with($target, '/') && !str_starts_with($target, '//') && !str_contains($target, '\\');
                if ($isInternal || \App\Core\Security::isSafeUrl($target, ['https'])) {
                    http_response_code((int) $redirect['status_code']);
                    header('Location: ' . ($isInternal ? url($target) : $target));
                    return;
                }
            }
            $this->notFound();
            return;
        }

        if (ContentType::isCustom((string) $post['type'])) {
            $this->cachedView('site/custom', [
                'post' => $post,
                'fields' => ContentType::fields((string) $post['type']),
                'values' => ContentType::values((int) $post['id']),
                'seo' => Seo::page($post),
                'showSidebar' => false,
            ]);
            return;
        }

        if ($post['type'] === 'page') {
            $this->cachedView('site/page', [
                'page' => $post,
                'seo' => Seo::page($post),
                'showSidebar' => false,
            ]);
            return;
        }

        Post::incrementViews((int) $post['id']);
        PageView::record('/' . (string) $post['slug'], (int) $post['id']);
        $related = Post::related((int) $post['id'], $post['category_id'] !== null ? (int) $post['category_id'] : null, 3);
        $comments = Comment::approvedForPost((int) $post['id']);
        $tags = Tag::forPost((int) $post['id']);

        $this->cachedView('site/post', [
            'post' => $post,
            'related' => $related,
            'comments' => $comments,
            'tags' => $tags,
            'seo' => Seo::post($post),
            'showSidebar' => false,
        ]);
    }

    public function markdown(string $slug): void
    {
        $post = Post::findBySlug($slug);
        if ($post === null) {
            $this->notFound();
            return;
        }

        $lines = [
            '# ' . $post['title'],
            '',
            '> ' . (trim((string) $post['excerpt']) !== '' ? $post['excerpt'] : excerpt_text((string) $post['content'], 200)),
            '',
            '- URL: ' . url('/' . $post['slug']),
            '- Tür: ' . ($post['type'] === 'page' ? 'Sayfa' : 'Yazı'),
            '- Yayın tarihi: ' . format_date((string) ($post['published_at'] ?? $post['created_at'])),
            '- Güncelleme: ' . format_date((string) ($post['updated_at'] ?? '')),
        ];
        if (!empty($post['category_name'])) {
            $lines[] = '- Kategori: ' . $post['category_name'];
        }
        $lines[] = '- Okuma süresi: ' . reading_time((string) $post['content']) . ' dk';
        $lines[] = '';
        $lines[] = '---';
        $lines[] = '';
        $lines[] = HtmlToMarkdown::convert((string) $post['content']);

        header('Content-Type: text/markdown; charset=utf-8');
        header('X-Robots-Tag: noindex');
        echo implode("\n", $lines) . "\n";
    }

    public function search(): void
    {
        $query = trim((string) ($_GET['q'] ?? ''));
        if (mb_strlen($query, 'UTF-8') > 100) {
            $query = mb_substr($query, 0, 100, 'UTF-8');
        }
        $results = mb_strlen($query, 'UTF-8') >= 2
            ? Post::paginate('post', 1, 20, null, 'published', $query)['items']
            : [];
        if (mb_strlen($query, 'UTF-8') >= 2) {
            foreach (ContentType::all() as $customType) {
                $customItems = Post::paginate($customType['slug'], 1, 20, null, 'published', $query)['items'];
                foreach ($customItems as $customItem) {
                    $customItem['type_name'] = $customType['name'];
                    $results[] = $customItem;
                }
            }
            $results = array_slice($results, 0, 20);
        }

        view('site/search', [
            'query' => $query,
            'results' => $results,
            'seo' => Seo::search($query),
            'showSidebar' => false,
        ]);
    }

    public function feed(): void
    {
        $posts = Post::latest(20);
        $site = setting('site_title', 'Tamio');
        $description = setting('site_description', setting('tagline', ''));
        $updated = $posts[0]['updated_at'] ?? date('Y-m-d H:i:s');

        header('Content-Type: application/rss+xml; charset=utf-8');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">' . "\n";
        $xml .= '<channel>' . "\n";
        $xml .= '  <title>' . e($site) . '</title>' . "\n";
        $xml .= '  <link>' . e(url('/')) . '</link>' . "\n";
        $xml .= '  <description>' . e($description) . '</description>' . "\n";
        $xml .= '  <language>tr</language>' . "\n";
        $xml .= '  <lastBuildDate>' . e(date(DATE_RSS, strtotime((string) $updated) ?: time())) . '</lastBuildDate>' . "\n";
        $xml .= '  <atom:link href="' . e(url('/feed.xml')) . '" rel="self" type="application/rss+xml" />' . "\n";
        foreach ($posts as $post) {
            $link = url('/' . $post['slug']);
            $pubDate = (string) ($post['published_at'] ?? $post['created_at']);
            $xml .= "  <item>\n";
            $xml .= '    <title>' . e($post['title']) . "</title>\n";
            $xml .= '    <link>' . e($link) . "</link>\n";
            $xml .= '    <guid isPermaLink="true">' . e($link) . "</guid>\n";
            $xml .= '    <pubDate>' . e(date(DATE_RSS, strtotime($pubDate) ?: time())) . "</pubDate>\n";
            if (!empty($post['category_name'])) {
                $xml .= '    <category>' . e($post['category_name']) . "</category>\n";
            }
            $xml .= '    <description>' . e(trim((string) $post['excerpt']) !== '' ? $post['excerpt'] : excerpt_text((string) $post['content'], 200)) . "</description>\n";
            $xml .= "  </item>\n";
        }
        $xml .= "</channel>\n</rss>\n";
        echo $xml;
    }

    public function sitemap(): void
    {
        $posts = Post::publishedForSitemap();
        $pages = Post::publishedPages();
        $customEntries = Post::publishedCustom();
        $categories = Category::all();

        header('Content-Type: application/xml; charset=utf-8');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

        $xml .= $this->sitemapUrl(url('/'), date('c'));
        foreach ($pages as $page) {
            $xml .= $this->sitemapUrl(url('/' . $page['slug']), iso_date((string) $page['updated_at']), image_url((string) ($page['featured_image'] ?? '')));
        }
        foreach ($categories as $category) {
            $xml .= $this->sitemapUrl(url('/kategori/' . $category['slug']), null);
        }
        foreach ($posts as $post) {
            $xml .= $this->sitemapUrl(url('/' . $post['slug']), iso_date((string) ($post['updated_at'] ?? $post['published_at'])), image_url((string) ($post['featured_image'] ?? '')));
        }
        foreach ($customEntries as $entry) {
            $xml .= $this->sitemapUrl(url('/' . $entry['slug']), iso_date((string) ($entry['updated_at'] ?? $entry['published_at'])));
        }
        foreach (ContentType::all() as $customType) {
            $xml .= $this->sitemapUrl(url('/tur/' . $customType['slug']), null);
        }
        $xml .= "</urlset>\n";
        echo $xml;
    }

    private function sitemapUrl(string $loc, ?string $lastmod, string $image = ''): string
    {
        $xml = '  <url><loc>' . e($loc) . '</loc>';
        if ($lastmod !== null && $lastmod !== '') {
            $xml .= '<lastmod>' . e($lastmod) . '</lastmod>';
        }
        if ($image !== '') {
            $xml .= '<image:image><image:loc>' . e($image) . '</image:loc></image:image>';
        }
        return $xml . "</url>\n";
    }

    public function robots(): void
    {
        $lines = [];
        $lines[] = 'User-agent: *';
        $lines[] = 'Allow: /';
        $lines[] = 'Disallow: /admin';
        $lines[] = 'Disallow: /ara';
        $lines[] = '';
        $lines[] = '# AI arama ve yanıt motorları içeriğe erişebilir';
        foreach (['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'PerplexityBot', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'Bingbot', 'Amazonbot', 'meta-externalagent'] as $agent) {
            $lines[] = 'User-agent: ' . $agent;
            $lines[] = 'Allow: /';
            $lines[] = 'Disallow: /admin';
            $lines[] = '';
        }
        $lines[] = 'Sitemap: ' . url('/sitemap.xml');

        header('Content-Type: text/plain; charset=utf-8');
        echo implode("\n", $lines) . "\n";
    }

    public function llms(): void
    {
        $site = setting('site_title', 'Tamio');
        $tagline = setting('tagline', '');
        $description = setting('site_description', $tagline);

        $out = [];
        $out[] = '# ' . $site;
        $out[] = '';
        if ($description !== '') {
            $out[] = '> ' . $description;
            $out[] = '';
        }
        if ($tagline !== '' && $tagline !== $description) {
            $out[] = $tagline;
            $out[] = '';
        }

        $pages = Post::publishedPages();
        if ($pages !== []) {
            $out[] = '## Sayfalar';
            $out[] = '';
            foreach ($pages as $page) {
                $note = trim((string) $page['excerpt']) !== '' ? (string) $page['excerpt'] : excerpt_text((string) $page['content'], 140);
                $out[] = '- [' . $page['title'] . '](' . url('/' . $page['slug']) . ')' . ($note !== '' ? ': ' . $note : '');
            }
            $out[] = '';
        }

        $categories = Category::all();
        if ($categories !== []) {
            $out[] = '## Kategoriler';
            $out[] = '';
            foreach ($categories as $category) {
                $note = trim((string) $category['description']);
                $out[] = '- [' . $category['name'] . '](' . url('/kategori/' . $category['slug']) . ')'
                    . ($note !== '' ? ': ' . $note : '') . ' (' . (int) $category['post_count'] . ' yazı)';
            }
            $out[] = '';
        }

        $posts = Post::latest(100);
        if ($posts !== []) {
            $out[] = '## Yazılar';
            $out[] = '';
            foreach ($posts as $post) {
                $note = trim((string) $post['excerpt']) !== '' ? (string) $post['excerpt'] : excerpt_text((string) $post['content'], 140);
                $out[] = '- [' . $post['title'] . '](' . url('/' . $post['slug']) . '): ' . $note
                    . ' (' . format_date((string) ($post['published_at'] ?? $post['created_at'])) . ')';
            }
            $out[] = '';
        }

        $out[] = '## Kaynaklar';
        $out[] = '';
        $out[] = '- [Tam metin (Markdown)](' . url('/llms-full.txt') . '): Tüm yazıların başlık ve içerikleri';
        $out[] = '- [RSS akışı](' . url('/feed.xml') . '): Son yazılar';
        $out[] = '- [Site haritası](' . url('/sitemap.xml') . '): Tüm sayfalar';
        $out[] = '- Her yazının Markdown sürümü: yazı adresinin sonuna `.md` ekleyin (örn. ' . url('/' . ($posts[0]['slug'] ?? 'yazi') . '.md') . ')';
        $out[] = '';

        header('Content-Type: text/plain; charset=utf-8');
        echo implode("\n", $out);
    }

    public function llmsFull(): void
    {
        $site = setting('site_title', 'Tamio');
        $out = ['# ' . $site . ' — Tam İçerik', ''];
        $out[] = '> ' . setting('site_description', setting('tagline', ''));
        $out[] = '';

        $pages = Post::publishedPages();
        foreach ($pages as $page) {
            $out[] = '## ' . $page['title'];
            $out[] = '';
            $out[] = 'URL: ' . url('/' . $page['slug']);
            $out[] = '';
            $out[] = HtmlToMarkdown::convert((string) $page['content']);
            $out[] = '';
            $out[] = '---';
            $out[] = '';
        }

        foreach (Post::allPublished() as $post) {
            $out[] = '## ' . $post['title'];
            $out[] = '';
            $out[] = 'URL: ' . url('/' . $post['slug']);
            $out[] = 'Yayın tarihi: ' . format_date((string) ($post['published_at'] ?? $post['created_at']));
            if (!empty($post['category_name'])) {
                $out[] = 'Kategori: ' . $post['category_name'];
            }
            $out[] = '';
            if (trim((string) $post['excerpt']) !== '') {
                $out[] = '> ' . $post['excerpt'];
                $out[] = '';
            }
            $out[] = HtmlToMarkdown::convert((string) $post['content']);
            $out[] = '';
            $out[] = '---';
            $out[] = '';
        }

        header('Content-Type: text/plain; charset=utf-8');
        echo implode("\n", $out);
    }

    public function adsTxt(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        $publisher = AdSlot::adsTxtPublisher();
        if ($publisher === '') {
            echo "# AdSense yayıncı kimliği henüz ayarlanmadı.\n";
            return;
        }
        echo 'google.com, ' . $publisher . ", DIRECT, f08c47fec0942fa0\n";
        $extra = trim(setting('ads_txt_extra', ''));
        if ($extra !== '') {
            echo $extra . "\n";
        }
    }

    public function indexNowKey(string $key): void
    {
        $configured = trim(Settings::get('indexnow_key', ''));
        if ($configured === '' || $key !== $configured) {
            $this->notFound();
            return;
        }
        header('Content-Type: text/plain; charset=utf-8');
        echo $configured;
    }

    public function previewDraft(string $id, string $token): void
    {
        if (ctype_digit($id) === false || !\App\Core\PreviewToken::verify((int) $id, $token)) {
            $this->notFound();
            return;
        }
        $post = Post::find((int) $id);
        if ($post === null) {
            $this->notFound();
            return;
        }
        header('X-Robots-Tag: noindex');
        if ($post['type'] === 'page') {
            view('site/page', [
                'page' => $post,
                'seo' => Seo::page($post),
                'showSidebar' => false,
            ]);
            return;
        }
        $related = [];
        $comments = [];
        $tags = Tag::forPost((int) $post['id']);
        view('site/post', [
            'post' => $post,
            'related' => $related,
            'comments' => $comments,
            'tags' => $tags,
            'seo' => Seo::post($post),
            'showSidebar' => false,
        ]);
    }

    public function kvkk(): void
    {
        view('site/kvkk', [
            'seo' => ['title' => 'KVKK Aydınlatma Metni'],
            'showSidebar' => false,
        ]);
    }

    private function cachedView(string $template, array $data, string $layout = 'layouts/public'): void
    {
        // Post pages embed a session-bound CSRF token in the public comment form.
        // Bülten bileşeni oturuma bağlı CSRF belirteci içerir; bu durumda sayfa önbelleğe yazılmaz.
        $canCache = $template !== 'site/post'
            && !\App\Models\Widget::hasType('newsletter')
            && \App\Core\Auth::user() === null
            && empty($_SESSION['_flash'] ?? []);
        $canCache = \App\Core\Plugin::applyFilters('page_cache', $canCache, $template, $data) === true;
        $key = $canCache ? PageCache::key() : null;
        if ($key !== null) {
            $cached = PageCache::get($key);
            if ($cached !== null) {
                echo $cached;
                return;
            }
        }
        ob_start();
        view($template, $data, $layout);
        $output = (string) ob_get_clean();
        if ($key !== null) {
            PageCache::set($key, $output);
        }
        echo $output;
    }

    public function notFound(): void
    {
        $rawPath = rawurldecode((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));
        $base = base_path();
        if ($base !== '' && str_starts_with($rawPath, $base)) {
            $rawPath = substr($rawPath, strlen($base));
        }
        $candidate = '/' . trim($rawPath, '/');
        $redirect = $candidate !== '/' ? \App\Models\Redirect::findByOldPath($candidate) : null;
        if ($redirect !== null) {
            $target = (string) $redirect['new_path'];
            $isInternal = str_starts_with($target, '/') && !str_starts_with($target, '//') && !str_contains($target, '\\');
            if ($isInternal || \App\Core\Security::isSafeUrl($target, ['https'])) {
                http_response_code((int) $redirect['status_code']);
                header('Location: ' . ($isInternal ? url($target) : $target));
                return;
            }
        }
        http_response_code(404);
        view('site/404', [
            'seo' => Seo::notFound(),
            'showSidebar' => false,
        ]);
    }
}
