<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Settings;
use App\Core\View;
use App\Models\AdSlot;

function config(?string $key = null, mixed $default = null): mixed
{
    $config = $GLOBALS['config'] ?? [];
    if ($key === null) {
        return $config;
    }
    return $config[$key] ?? $default;
}

/** HTML çıktısı için güvenli kaçış. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Uygulamanın kök yolundaki alt dizin (genelde boş). */
function base_path(): string
{
    $path = (string) parse_url((string) config('base_url', ''), PHP_URL_PATH);
    return rtrim($path, '/');
}

function url(string $path = ''): string
{
    return rtrim((string) config('base_url', ''), '/') . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = ROOT_PATH . '/public/' . ltrim($path, '/');
    $version = is_file($file) ? (string) filemtime($file) : '1';
    return url($path) . '?v=' . $version;
}

/** Yüklenen göreli görsel yolunu ya da dış URL'yi tam adrese çevirir. */
function image_srcset(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '' || preg_match('#^https?://#i', $path)) {
        return '';
    }
    $full = ROOT_PATH . '/public' . $path;
    $dir = dirname($full);
    $base = pathinfo($full, PATHINFO_FILENAME);
    $ext = pathinfo($full, PATHINFO_EXTENSION);
    $parts = [];
    foreach ([320, 640, 960] as $w) {
        $candidate = $dir . '/' . $base . '-' . $w . 'w.' . $ext;
        if (is_file($candidate)) {
            $parts[] = url(dirname($path) . '/' . basename($candidate)) . ' ' . $w . 'w';
        }
    }
    return implode(', ', $parts);
}

function cdn_url(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }
    $cdn = rtrim((string) config('cdn_url', ''), '/');
    if ($cdn !== '') {
        return $cdn . '/' . ltrim($path, '/');
    }
    return url($path);
}

function image_url(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $path) === 1) {
        return $path;
    }
    return url($path);
}

function setting(string $key, string $default = ''): string
{
    return Settings::get($key, $default);
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function verify_csrf(): void
{
    if (!Csrf::verify(is_string($_POST['_token'] ?? null) ? $_POST['_token'] : null)) {
        http_response_code(419);
        header('Content-Type: text/html; charset=utf-8');
        exit('Oturum doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.');
    }
}

function redirect(string $path, int $status = 302): never
{
    $target = preg_match('#^https?://#i', $path) === 1 ? $path : url($path);
    header('Location: ' . $target, true, $status);
    exit;
}

function view(string $template, array $data = [], string $layout = 'layouts/public'): void
{
    View::render($template, $data, $layout);
}

/** Etkin temanın slug'ı (önizleme varsa önizlenen tema). */
function theme_active_slug(): string
{
    return \App\Core\Theme::active();
}

/** Tema klasöründeki bir varlığın adresi (örn. theme_asset('assets/logo.png')). */
function theme_asset(string $path): string
{
    return \App\Core\Theme::assetUrl($path);
}

/** Etkin temanın ekran görüntüsü adresi (yoksa boş). */
function theme_screenshot(): string
{
    return \App\Core\Theme::screenshotUrl(theme_active_slug());
}

/**
 * Etkin temadan bir parça yükler (WordPress template part).
 * Örn. theme_part('kart', ['post' => $post]) → tema/parts/kart.php
 *
 * @param array<string, mixed> $vars Parçaya aktarılacak değişkenler
 */
function theme_part(string $name, array $vars = []): void
{
    $__themePartFile = \App\Core\Theme::partPath($name);
    if ($__themePartFile === null) {
        return;
    }
    extract($vars, EXTR_SKIP);
    require $__themePartFile;
}

/**
 * WordPress tarzı parça yükleyici: get_template_part('parts/kart', 'buyuk').
 *
 * @param array<string, mixed> $vars Parçaya aktarılacak değişkenler
 */
function get_template_part(string $slug, ?string $name = null, array $vars = []): void
{
    $part = $slug;
    if ($name !== null && $name !== '') {
        $part .= '-' . $name;
    }
    theme_part($part, $vars);
}

/**
 * Etkin temanın stil dosyasını ve "Tema özelleştir" değişkenlerini <head> içine basar.
 * Tema şablonları bu işlevi kendi layout.php dosyalarında çağırabilir.
 */
function theme_head(): void
{
    foreach (\App\Core\Theme::styleChain() as $themeSlug) {
        $href = \App\Core\Theme::stylesheetUrl($themeSlug);
        if ($href !== '') {
            echo '<link rel="stylesheet" href="' . e($href) . '">';
        }
    }
    $overrides = [];
    foreach (['theme_brand' => '--brand', 'theme_brand_dark' => '--brand-dark', 'theme_bg' => '--bg', 'theme_surface' => '--surface', 'theme_ink' => '--ink', 'theme_muted' => '--muted'] as $key => $var) {
        $value = (string) setting($key, '');
        if ($value !== '') {
            $overrides[] = $var . ': ' . $value;
        }
    }
    $radius = (string) setting('theme_radius', '');
    if ($radius !== '') {
        $overrides[] = '--radius: ' . (int) $radius . 'px';
    }
    if ((string) setting('theme_font', '') === 'sans') {
        $overrides[] = '--font-display: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif';
        $overrides[] = '--font-body: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif';
    }
    if ($overrides !== []) {
        echo '<style>:root{' . implode(';', $overrides) . ';}</style>';
    }
    $customCss = (string) setting('theme_custom_css', '');
    if (trim($customCss) !== '') {
        echo '<style id="theme-custom-css">' . str_ireplace('</style', '<\/style', $customCss) . '</style>';
    }
}

/**
 * @param string|null $type
 * @param string|null $message
 * @return list<array{type:string, message:string}>
 */
function flash(?string $type = null, ?string $message = null): array
{
    if ($type !== null && $message !== null) {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
        return [];
    }
    $items = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($items) ? array_values($items) : [];
}

function format_date(?string $date, bool $withTime = false): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return '';
    }
    $months = [
        1 => 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran',
        'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık',
    ];
    $text = date('j', $timestamp) . ' ' . $months[(int) date('n', $timestamp)] . ' ' . date('Y', $timestamp);
    if ($withTime) {
        $text .= ' ' . date('H:i', $timestamp);
    }
    return $text;
}

/** ISO 8601 tarih (JSON-LD ve <time> için). */
function iso_date(?string $date): string
{
    $timestamp = $date !== null ? strtotime($date) : false;
    return $timestamp !== false ? date('c', $timestamp) : '';
}

function slugify(string $text): string
{
    $map = [
        'ğ' => 'g', 'Ğ' => 'g', 'ü' => 'u', 'Ü' => 'u', 'ş' => 's', 'Ş' => 's',
        'ı' => 'i', 'İ' => 'i', 'ö' => 'o', 'Ö' => 'o', 'ç' => 'c', 'Ç' => 'c',
    ];
    $text = strtr($text, $map);
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[^a-z0-9]+/u', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'icerik';
}

function excerpt_text(string $html, int $length = 160): string
{
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim((string) preg_replace('/\s+/u', ' ', $text));
    if (mb_strlen($text, 'UTF-8') <= $length) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $length - 1, 'UTF-8')) . '…';
}

function reading_time(string $html): int
{
    $text = strip_tags($html);
    $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);
    $count = is_array($words) ? count($words) : 0;
    return max(1, (int) ceil($count / 180));
}

/** İçerikteki belirtilen paragraftan sonra reklam kodu ekler. */
function inject_after_paragraph(string $html, string $insert, int $after = 2): string
{
    if (trim($insert) === '') {
        return $html;
    }
    $parts = preg_split('/(<\/p>)/i', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($parts === false || count($parts) < 3) {
        return $html . $insert;
    }
    $output = '';
    $count = 0;
    $inserted = false;
    foreach ($parts as $part) {
        $output .= $part;
        if (strtolower($part) === '</p>') {
            $count++;
            if (!$inserted && $count === $after) {
                $output .= $insert;
                $inserted = true;
            }
        }
    }
    if (!$inserted) {
        $output .= $insert;
    }
    return $output;
}

/** İsimli reklam alanını HTML olarak döndürür. */
function ad_slot(string $name): string
{
    return AdSlot::render($name);
}

/** Sayfada AdSense betiği yüklenmeli mi? */
function adsense_active(): bool
{
    return AdSlot::adsenseActive();
}

/** Ziyaretçi çerez onayı verdi mi? */
function cookie_consent_accepted(): bool
{
    return isset($_COOKIE['cookie_consent']) && (string) $_COOKIE['cookie_consent'] === '1';
}

/** URL'yi tekrar eden kaynakları yakalamak için normalize eder. */
function normalize_url(string $url): string
{
    $url = trim($url);
    $parts = parse_url($url);
    if (!is_array($parts) || empty($parts['host'])) {
        return $url;
    }
    $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
    $host = strtolower((string) $parts['host']);
    $port = isset($parts['port']) ? ':' . $parts['port'] : '';
    $path = (string) ($parts['path'] ?? '/');
    $path = preg_replace('#/{2,}#', '/', $path) ?? $path;
    $path = rtrim($path, '/');
    if ($path === '') {
        $path = '/';
    }
    $query = '';
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $params);
        foreach (array_keys($params) as $key) {
            if (preg_match('/^(utm_|fbclid|gclid|ref$)/i', (string) $key) === 1) {
                unset($params[$key]);
            }
        }
        if ($params !== []) {
            $query = http_build_query($params);
        }
    }
    $result = $scheme . '://' . $host . $port . $path;
    if ($query !== '') {
        $result .= '?' . $query;
    }
    return $result;
}
