<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Sayfa türüne göre meta etiketleri ve JSON-LD üretir.
 * (ECC seo skill: benzersiz başlık/açıklama, canonical, yapısal veri, breadcrumb)
 */
final class Seo
{
    public static function home(): array
    {
        $site = setting('site_title', 'Tamio');
        $tagline = setting('tagline', '');
        $description = setting('site_description', $tagline);
        $manualTitle = trim(setting('home_seo_title', ''));
        $title = $manualTitle !== '' ? $manualTitle : trim($site . ($tagline !== '' ? ' — ' . $tagline : ''));

        $canonical = url('/');
        $image = image_url(setting('default_og_image', ''));

        $organization = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => $canonical . '#organization',
            'name' => setting('organization_name', $site),
            'url' => $canonical,
            'logo' => $image !== '' ? ['@type' => 'ImageObject', 'url' => $image] : null,
            'email' => setting('contact_email', '') !== '' ? setting('contact_email') : null,
            'sameAs' => self::socialProfiles() ?: null,
        ], static fn ($value): bool => $value !== null && $value !== []);

        $website = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => $canonical . '#website',
            'name' => $site,
            'url' => $canonical,
            'description' => $description,
            'inLanguage' => setting('language', 'tr'),
            'publisher' => ['@id' => $canonical . '#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => url('/ara') . '?q={search_term_string}'],
                'query-input' => 'required name=search_term_string',
            ],
        ];

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => 'index,follow,max-image-preview:large,max-snippet:-1',
            'type' => 'website',
            'image' => $image,
            'jsonld' => [$organization, $website],
            'prev' => null,
            'next' => null,
            'markdown' => null,
        ];
    }

    public static function paginatedHome(int $page): array
    {
        $seo = self::home();
        if ($page > 1) {
            $seo['title'] = 'Sayfa ' . $page . ' | ' . setting('site_title', 'Tamio');
            $seo['canonical'] = url('/sayfa/' . $page);
            $seo['prev'] = $page === 2 ? url('/') : url('/sayfa/' . ($page - 1));
        }
        return $seo;
    }

    public static function post(array $post): array
    {
        $site = setting('site_title', 'Tamio');
        $title = trim((string) $post['seo_title']) !== ''
            ? (string) $post['seo_title']
            : (trim(setting('seo_title_template', '')) !== ''
                ? self::applyTemplate(setting('seo_title_template', ''), $post, $site)
                : (string) $post['title'] . ' | ' . $site);
        $description = trim((string) $post['seo_description']) !== ''
            ? (string) $post['seo_description']
            : (trim(setting('seo_description_template', '')) !== ''
                ? self::applyTemplate(setting('seo_description_template', ''), $post, $site)
                : (trim((string) $post['excerpt']) !== '' ? (string) $post['excerpt'] : excerpt_text((string) $post['content'], 155)));
        $robots = trim((string) ($post['robots'] ?? '')) !== '' ? (string) $post['robots'] : 'index,follow,max-image-preview:large';

        $canonical = url('/' . $post['slug']);
        $image = image_url((string) $post['featured_image'] !== '' ? (string) $post['featured_image'] : setting('default_og_image', ''));
        $published = (string) ($post['published_at'] ?? $post['created_at'] ?? '');
        $modified = (string) ($post['updated_at'] ?? $published);

        $article = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            '@id' => $canonical . '#article',
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonical],
            'headline' => (string) $post['title'],
            'description' => $description,
            'url' => $canonical,
            'datePublished' => iso_date($published),
            'dateModified' => iso_date($modified),
            'inLanguage' => setting('language', 'tr'),
            'author' => ['@type' => 'Organization', 'name' => $site, 'url' => url('/')],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $site,
                'url' => url('/'),
                ...($image !== '' ? ['logo' => ['@type' => 'ImageObject', 'url' => $image]] : []),
            ],
            'image' => $image !== '' ? [$image] : null,
            'articleSection' => $post['category_name'] ?? null,
            'wordCount' => count(preg_split('/\s+/u', trim(strip_tags((string) $post['content'])), -1, PREG_SPLIT_NO_EMPTY) ?: []),
        ], static fn ($value): bool => $value !== null && $value !== '');

        $breadcrumbs = self::breadcrumb([
            ['name' => 'Ana Sayfa', 'url' => url('/')],
            ...($post['category_slug'] ?? null ? [['name' => (string) $post['category_name'], 'url' => url('/kategori/' . $post['category_slug'])]] : []),
            ['name' => (string) $post['title'], 'url' => $canonical],
        ]);

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => $robots,
            'type' => 'article',
            'image' => $image,
            'jsonld' => [$article, $breadcrumbs],
            'prev' => null,
            'next' => null,
            'markdown' => url('/' . $post['slug'] . '.md'),
            'published' => iso_date($published),
            'modified' => iso_date($modified),
        ];
    }

    public static function page(array $page): array
    {
        $site = setting('site_title', 'Tamio');
        $title = trim((string) $page['seo_title']) !== ''
            ? (string) $page['seo_title']
            : (trim(setting('seo_title_template', '')) !== ''
                ? self::applyTemplate(setting('seo_title_template', ''), $page, $site)
                : (string) $page['title'] . ' | ' . $site);
        $description = trim((string) $page['seo_description']) !== ''
            ? (string) $page['seo_description']
            : (trim(setting('seo_description_template', '')) !== ''
                ? self::applyTemplate(setting('seo_description_template', ''), $page, $site)
                : (trim((string) $page['excerpt']) !== '' ? (string) $page['excerpt'] : excerpt_text((string) $page['content'], 155)));
        $robots = trim((string) ($page['robots'] ?? '')) !== '' ? (string) $page['robots'] : 'index,follow,max-image-preview:large';
        $canonical = url('/' . $page['slug']);
        $image = image_url((string) $page['featured_image'] !== '' ? (string) $page['featured_image'] : setting('default_og_image', ''));

        $webpage = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            '@id' => $canonical . '#webpage',
            'url' => $canonical,
            'name' => (string) $page['title'],
            'description' => $description,
            'inLanguage' => setting('language', 'tr'),
            'isPartOf' => ['@id' => url('/') . '#website'],
            'dateModified' => iso_date((string) ($page['updated_at'] ?? '')),
            'image' => $image !== '' ? $image : null,
        ], static fn ($value): bool => $value !== null && $value !== '');

        $breadcrumbs = self::breadcrumb([
            ['name' => 'Ana Sayfa', 'url' => url('/')],
            ['name' => (string) $page['title'], 'url' => $canonical],
        ]);

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => $robots,
            'type' => 'website',
            'image' => $image,
            'jsonld' => [$webpage, $breadcrumbs],
            'prev' => null,
            'next' => null,
            'markdown' => url('/' . $page['slug'] . '.md'),
        ];
    }

    public static function category(array $category, int $page): array
    {
        $site = setting('site_title', 'Tamio');
        $description = trim((string) $category['description']) !== ''
            ? (string) $category['description']
            : $category['name'] . ' kategorisindeki tüm yazılar.';
        $canonical = url('/kategori/' . $category['slug'] . ($page > 1 ? '/sayfa/' . $page : ''));
        $title = $category['name'] . ' Yazıları' . ($page > 1 ? ' — Sayfa ' . $page : '') . ' | ' . $site;

        $collection = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            '@id' => $canonical . '#collection',
            'url' => $canonical,
            'name' => $category['name'] . ' Yazıları',
            'description' => $description,
            'inLanguage' => setting('language', 'tr'),
            'isPartOf' => ['@id' => url('/') . '#website'],
        ];
        $breadcrumbs = self::breadcrumb([
            ['name' => 'Ana Sayfa', 'url' => url('/')],
            ['name' => (string) $category['name'], 'url' => url('/kategori/' . $category['slug'])],
        ]);

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => 'index,follow,max-image-preview:large',
            'type' => 'website',
            'image' => image_url(setting('default_og_image', '')),
            'jsonld' => [$collection, $breadcrumbs],
            'prev' => $page > 1 ? url('/kategori/' . $category['slug'] . ($page === 2 ? '' : '/sayfa/' . ($page - 1))) : null,
            'next' => null,
            'markdown' => null,
        ];
    }

    public static function tag(array $tag): array
    {
        $site = setting('site_title', 'Tamio');
        $canonical = url('/etiket/' . $tag['slug']);
        $description = $tag['name'] . ' etiketli tüm yazılar.';
        $collection = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            '@id' => $canonical . '#collection',
            'url' => $canonical,
            'name' => $tag['name'] . ' Etiketi',
            'description' => $description,
            'inLanguage' => setting('language', 'tr'),
            'isPartOf' => ['@id' => url('/') . '#website'],
        ];
        $breadcrumbs = self::breadcrumb([
            ['name' => 'Ana Sayfa', 'url' => url('/')],
            ['name' => (string) $tag['name'], 'url' => $canonical],
        ]);

        return [
            'title' => $tag['name'] . ' Etiketi | ' . $site,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => 'index,follow,max-image-preview:large',
            'type' => 'website',
            'image' => image_url(setting('default_og_image', '')),
            'jsonld' => [$collection, $breadcrumbs],
            'prev' => null,
            'next' => null,
            'markdown' => null,
        ];
    }

    public static function search(string $query): array
    {
        return [
            'title' => '"' . $query . '" için arama sonuçları | ' . setting('site_title', 'Tamio'),
            'description' => $query . ' için sitedeki yazılar.',
            'canonical' => url('/ara'),
            'robots' => 'noindex,follow',
            'type' => 'website',
            'image' => '',
            'jsonld' => [],
            'prev' => null,
            'next' => null,
            'markdown' => null,
        ];
    }

    public static function notFound(): array
    {
        return [
            'title' => 'Sayfa bulunamadı | ' . setting('site_title', 'Tamio'),
            'description' => 'Aradığınız sayfa bulunamadı.',
            'canonical' => url('/'),
            'robots' => 'noindex,follow',
            'type' => 'website',
            'image' => '',
            'jsonld' => [],
            'prev' => null,
            'next' => null,
            'markdown' => null,
        ];
    }

    /**
     * @param array<string,mixed> $post
     */
    private static function applyTemplate(string $template, array $post, string $site): string
    {
        $replacements = [
            '{title}' => (string) ($post['title'] ?? ''),
            '{slug}' => (string) ($post['slug'] ?? ''),
            '{category}' => (string) ($post['category_name'] ?? ''),
            '{site}' => $site,
            '{excerpt}' => (string) ($post['excerpt'] ?? ''),
        ];
        return trim(strtr($template, $replacements));
    }

    /**
     * @param list<array{name:string, url:string}> $items
     */
    private static function breadcrumb(array $items): array
    {
        $elements = [];
        foreach ($items as $index => $item) {
            $elements[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ];
        }
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $elements,
        ];
    }

    /** @return list<string> */
    public static function socialProfiles(): array
    {
        $profiles = [];
        foreach (['social_x', 'social_github', 'social_linkedin', 'social_youtube', 'social_instagram'] as $key) {
            $value = trim(setting($key, ''));
            if ($value !== '' && Security::isSafeUrl($value)) {
                $profiles[] = $value;
            }
        }
        return $profiles;
    }
}
