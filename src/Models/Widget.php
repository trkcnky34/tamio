<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Security;
use App\Core\Settings;

/**
 * Kenar çubuğu ve alt alan bileşenleri. Öğeler settings tablosunda
 * `widgets_sidebar` / `widgets_footer` anahtarlarında JSON olarak tutulur.
 * Anahtar hiç kaydedilmemişse mevcut varsayılan görünüm kullanılır.
 */
final class Widget
{
    public const AREAS = ['sidebar' => 'Kenar çubuğu', 'footer' => 'Alt alan'];
    public const TYPES = [
        'latest' => 'Son yazılar',
        'popular' => 'Popüler yazılar',
        'categories' => 'Kategoriler',
        'text' => 'Metin',
        'social' => 'Sosyal bağlantılar',
        'ad' => 'Reklam',
        'newsletter' => 'Bülten kaydı',
    ];
    public const MAX_ITEMS = 40;

    public static function hasCustom(string $area): bool
    {
        return array_key_exists(self::key($area), Settings::all());
    }

    /** Belirtilen tür bileşen herhangi bir alanda kullanılıyor mu? */
    public static function hasType(string $type): bool
    {
        foreach (array_keys(self::AREAS) as $area) {
            foreach (self::all($area) as $widget) {
                if ($widget['type'] === $type) {
                    return true;
                }
            }
        }
        return false;
    }

    /** @return list<array{id:string, type:string, title:string, text:string}> */
    public static function all(string $area): array
    {
        if (!isset(self::AREAS[$area])) {
            return [];
        }
        $decoded = json_decode(setting(self::key($area), '[]'), true);
        if (!is_array($decoded)) {
            return [];
        }
        $items = [];
        foreach ($decoded as $item) {
            if (!is_array($item)) {
                continue;
            }
            $type = (string) ($item['type'] ?? '');
            if (!isset(self::TYPES[$type])) {
                continue;
            }
            $items[] = [
                'id' => (string) ($item['id'] ?? ''),
                'type' => $type,
                'title' => (string) ($item['title'] ?? ''),
                'text' => (string) ($item['text'] ?? ''),
            ];
        }
        return $items;
    }

    /** @param list<array<string, mixed>> $items */
    public static function save(string $area, array $items): void
    {
        if (!isset(self::AREAS[$area])) {
            return;
        }
        $clean = [];
        foreach (array_slice($items, 0, self::MAX_ITEMS) as $item) {
            $type = (string) ($item['type'] ?? '');
            if (!isset(self::TYPES[$type])) {
                continue;
            }
            $clean[] = [
                'id' => (string) ($item['id'] ?? bin2hex(random_bytes(4))),
                'type' => $type,
                'title' => mb_substr((string) ($item['title'] ?? ''), 0, 120, 'UTF-8'),
                'text' => (string) ($item['text'] ?? ''),
            ];
        }
        $encoded = json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded !== false) {
            Settings::set(self::key($area), $encoded);
        }
    }

    /**
     * Özel bileşenler varsa HTML döndürür; hiç kayıt yoksa null döner (varsayılan görünüm).
     */
    public static function renderArea(string $area): ?string
    {
        if (!self::hasCustom($area)) {
            return null;
        }
        $html = '';
        foreach (self::all($area) as $widget) {
            $html .= self::render($widget, $area);
        }
        return $html;
    }

    /** @param array{id:string, type:string, title:string, text:string} $widget */
    private static function render(array $widget, string $area): string
    {
        $type = $widget['type'];
        $title = trim($widget['title']);
        $heading = static fn (string $default): string => '<h2 class="widget-title">' . e($title !== '' ? $title : $default) . '</h2>';

        if ($type === 'text') {
            $body = self::renderText($widget['text']);
            if ($body === '') {
                return '';
            }
            return '<section class="widget widget-text"' . ($area === 'footer' ? ' aria-label="' . e($title !== '' ? $title : 'Metin') . '"' : '') . '>'
                . ($title !== '' ? $heading('Metin') : '') . '<div class="widget-text-body">' . $body . '</div></section>';
        }
        if ($type === 'social') {
            $links = self::socialLinks();
            if ($links === []) {
                return '';
            }
            $html = '<section class="widget widget-social">' . $heading('Sosyal medya') . '<ul class="widget-list">';
            foreach ($links as $label => $href) {
                $html .= '<li><a href="' . e($href) . '" rel="noopener noreferrer">' . e($label) . '</a></li>';
            }
            return $html . '</ul></section>';
        }
        if ($type === 'ad') {
            $ad = ad_slot($area === 'footer' ? 'footer' : 'sidebar');
            if (trim($ad) === '' && $title === '') {
                return '';
            }
            return '<section class="widget widget-ad">' . ($title !== '' ? $heading('Reklam') : '') . $ad . '</section>';
        }
        if ($type === 'newsletter') {
            return self::renderNewsletter($widget, $area, $heading);
        }
        if ($type === 'categories') {
            $categories = Category::all();
            $html = '<section class="widget widget-categories">' . $heading('Kategoriler') . '<ul class="widget-list">';
            foreach ($categories as $category) {
                $html .= '<li' . (!empty($category['parent_id']) ? ' class="category-child"' : '') . '>'
                    . '<a href="' . e(url('/kategori/' . $category['slug'])) . '">' . e((string) $category['name']) . '</a>'
                    . '<span class="count">' . (int) $category['post_count'] . '</span></li>';
            }
            if ($categories === []) {
                $html .= '<li class="muted">Henüz kategori yok.</li>';
            }
            return $html . '</ul></section>';
        }
        if ($type === 'popular') {
            $popular = PageView::summary(5)['topPosts'];
            $html = '<section class="widget widget-popular">' . $heading('Popüler Yazılar') . '<ul class="widget-list widget-posts">';
            foreach ($popular as $item) {
                $html .= '<li><a href="' . e(url('/' . $item['slug'])) . '">' . e((string) $item['title']) . '</a>'
                    . '<span class="count">' . (int) $item['views'] . ' görüntülenme</span></li>';
            }
            if ($popular === []) {
                $html .= '<li class="muted">Henüz veri yok.</li>';
            }
            return $html . '</ul></section>';
        }
        // latest
        $latest = Post::latest(5);
        $html = '<section class="widget widget-latest">' . $heading('Son Yazılar') . '<ul class="widget-list widget-posts">';
        foreach ($latest as $item) {
            $date = (string) ($item['published_at'] ?? $item['created_at'] ?? '');
            $html .= '<li><a href="' . e(url('/' . $item['slug'])) . '">' . e((string) $item['title']) . '</a>'
                . '<time datetime="' . e(iso_date($date)) . '">' . e(format_date($date)) . '</time></li>';
        }
        if ($latest === []) {
            $html .= '<li class="muted">Henüz yazı yok.</li>';
        }
        return $html . '</ul></section>';
    }

    /** @param array{id:string, type:string, title:string, text:string} $widget */
    private static function renderNewsletter(array $widget, string $area, callable $heading): string
    {
        $consent = Newsletter::consentText();
        $inputId = 'newsletter-email-' . ($widget['id'] !== '' ? $widget['id'] : 'w');
        $title = trim($widget['title']);
        $html = '<section class="widget widget-newsletter"' . ($area === 'footer' ? ' aria-label="' . e($title !== '' ? $title : 'Bülten') . '"' : '') . '>'
            . $heading('Bülten')
            . '<form method="post" action="' . e(url('/bulten')) . '" class="newsletter-form">'
            . csrf_field()
            . '<input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">'
            . '<label class="field-label" for="' . e($inputId) . '">E-posta</label>'
            . '<input id="' . e($inputId) . '" type="email" name="email" required maxlength="190" placeholder="ornek@site.com" autocomplete="email">'
            . '<label class="newsletter-consent"><input type="checkbox" name="consent" value="1" required> <span>' . e($consent) . '</span></label>'
            . '<button type="submit" class="btn btn-primary">Abone ol</button>'
            . '<p class="hint"><a href="' . e(url('/bulten')) . '">Bülten</a> · <a href="' . e(url('/kvkk')) . '">KVKK</a></p>'
            . '</form></section>';
        return $html;
    }

    private static function renderText(string $text): string
    {
        $text = trim($text);
        if ($text === '') {
            return '';
        }
        if (str_contains($text, '<')) {
            return Security::sanitizeHtml($text);
        }
        return nl2br(e($text));
    }

    /** @return array<string, string> */
    private static function socialLinks(): array
    {
        $map = [
            'social_x' => 'X',
            'social_github' => 'GitHub',
            'social_linkedin' => 'LinkedIn',
            'social_youtube' => 'YouTube',
            'social_instagram' => 'Instagram',
        ];
        $links = [];
        foreach ($map as $key => $label) {
            $url = trim(setting($key, ''));
            if ($url !== '' && Security::isSafeUrl($url, ['http', 'https'])) {
                $links[$label] = $url;
            }
        }
        return $links;
    }

    private static function key(string $area): string
    {
        return 'widgets_' . $area;
    }
}
