<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Klasör tabanlı temalar (WordPress tarzı) ve eski tip tek dosya CSS temaları.
 *
 * Klasör teması yapısı (public/themes/<slug>/):
 *   style.css           zorunlu: WordPress tarzı tema başlığı + stiller
 *   theme.json          isteğe bağlı: tema bilgileri (name, description, version, author)
 *   layout.php          isteğe bağlı: views/layouts/public.php yerine geçer
 *   templates/*.php     isteğe bağlı: views/site/*.php dosyaları yerine geçer
 *   assets/             isteğe bağlı: tema görselleri, yazı tipleri vb.
 *
 * Eski tip tema: public/themes/<slug>.css (yalnızca CSS, çekirdek şablonlarla çalışır).
 */
final class Theme
{
    public const DEFAULT_SLUG = 'default';
    public const MAX_FILE_BYTES = 300000;
    public const HISTORY_LIMIT = 10;

    /** Tema özelleştirmede düzenlenebilen renk alanları: form alanı => CSS değişkeni. */
    public const CUSTOMIZE_COLORS = [
        'brand' => '--brand',
        'brand_dark' => '--brand-dark',
        'brand_soft' => '--brand-soft',
        'bg' => '--bg',
        'surface' => '--surface',
        'ink' => '--ink',
        'muted' => '--muted',
        'line' => '--line',
    ];

    /** Eski sürümdeki renk ayarlarının alan adları. */
    private const LEGACY_COLOR_FIELDS = ['brand', 'brand_dark', 'bg', 'surface', 'ink', 'muted'];

    /** Yazı tipi seçenekleri => CSS yığını. */
    public const FONT_STACKS = [
        'serif' => 'Georgia, "Times New Roman", serif',
        'sans' => 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
    ];

    /** Eski sürümdeki tüm temalara ortak özelleştirme ayarları; ilk kayıtta temaya taşınır. */
    public const LEGACY_CUSTOMIZE_KEYS = [
        'theme_brand', 'theme_brand_dark', 'theme_bg', 'theme_surface', 'theme_ink', 'theme_muted',
        'theme_font', 'theme_radius', 'theme_custom_css',
    ];

    private const CUSTOMIZE_SETTING_PREFIX = 'theme_customize_';

    /** Çekirdek görünüm adı => tema klasöründeki karşılığı. */
    public const TEMPLATE_MAP = [
        'site/home' => 'templates/home.php',
        'site/post' => 'templates/post.php',
        'site/page' => 'templates/page.php',
        'site/category' => 'templates/category.php',
        'site/tag' => 'templates/tag.php',
        'site/search' => 'templates/search.php',
        'site/404' => 'templates/404.php',
        'layouts/public' => 'layout.php',
    ];

    /** Panelden düzenlenebilen metin dosyası uzantıları. */
    public const TEXT_EXTENSIONS = ['php', 'css', 'js', 'json', 'txt', 'md', 'html', 'htm', 'xml', 'svg', 'csv', 'map', 'webmanifest'];

    /** Zip yüklemede kabul edilen uzantılar (metin + statik varlıklar). */
    public const ZIP_EXTENSIONS = [
        'php', 'css', 'js', 'json', 'txt', 'md', 'xml', 'csv', 'map', 'webmanifest',
        'png', 'jpg', 'jpeg', 'gif', 'webp', 'ico', 'woff', 'woff2', 'ttf', 'otf', 'eot',
    ];

    public static function root(): string
    {
        return ROOT_PATH . '/public/themes';
    }

    public static function validSlug(string $slug): bool
    {
        return $slug !== '' && strlen($slug) <= 60 && preg_match('/^[a-z0-9-]+$/', $slug) === 1;
    }

    public static function dir(string $slug): string
    {
        return self::root() . '/' . $slug;
    }

    /** Klasör tabanlı tema mı? (style.css zorunlu) */
    public static function isFolder(string $slug): bool
    {
        return self::validSlug($slug) && is_dir(self::dir($slug)) && is_file(self::dir($slug) . '/style.css');
    }

    /** Eski tip CSS temasının dosya yolu. */
    public static function cssFile(string $slug): ?string
    {
        if (!self::validSlug($slug)) {
            return null;
        }
        $file = self::root() . '/' . $slug . '.css';
        return is_file($file) ? $file : null;
    }

    public static function exists(string $slug): bool
    {
        return self::isFolder($slug) || self::cssFile($slug) !== null;
    }

    public static function isActive(string $slug): bool
    {
        return $slug === setting('active_theme', self::DEFAULT_SLUG);
    }

    /** Giriş yapmış yöneticinin ?theme_preview=slug önizlemesi. */
    public static function previewSlug(): string
    {
        $preview = isset($_GET['theme_preview']) ? trim((string) $_GET['theme_preview']) : '';
        if ($preview !== '' && self::exists($preview) && Auth::hasRole('admin')) {
            return $preview;
        }
        return '';
    }

    /** Ayarlardaki etkin tema (önizleme hariç). */
    public static function selected(): string
    {
        $slug = trim((string) setting('active_theme', self::DEFAULT_SLUG));
        return self::exists($slug) ? $slug : self::DEFAULT_SLUG;
    }

    /** Görünümlerde kullanılacak etkin tema (önizleme varsa o). */
    public static function active(): string
    {
        $preview = self::previewSlug();
        return $preview !== '' ? $preview : self::selected();
    }

    /** Etkin temanın stil dosyası adresi (yoksa boş). */
    public static function stylesheetUrl(string $slug): string
    {
        if (self::isFolder($slug)) {
            $file = self::dir($slug) . '/style.css';
            return url('/themes/' . $slug . '/style.css') . '?v=' . (string) (filemtime($file) ?: 1);
        }
        $css = self::cssFile($slug);
        if ($css !== null) {
            return url('/themes/' . $slug . '.css') . '?v=' . (string) (filemtime($css) ?: 1);
        }
        return '';
    }

    /**
     * Temanın kendi renk, yarıçap ve yazı tipi değerleri.
     * site.css :root bloğu taban alınır, tema CSS'i üzerine eklenir.
     *
     * @return array<string, string>
     */
    public static function palette(string $slug): array
    {
        $vars = self::rootVars((string) @file_get_contents(ROOT_PATH . '/public/assets/css/site.css'));
        $themeCss = '';
        if (self::isFolder($slug)) {
            $themeCss = (string) @file_get_contents(self::dir($slug) . '/style.css');
        } elseif (self::cssFile($slug) !== null) {
            $themeCss = (string) @file_get_contents((string) self::cssFile($slug));
        }
        return array_merge($vars, self::rootVars($themeCss));
    }

    /** @return array<string, string> */
    private static function rootVars(string $css): array
    {
        $vars = [];
        if ($css === '' || preg_match_all('/:root\s*\{([^}]*)\}/i', $css, $blocks) < 1) {
            return $vars;
        }
        foreach ($blocks[1] as $block) {
            foreach (explode(';', $block) as $declaration) {
                $parts = explode(':', $declaration, 2);
                if (count($parts) !== 2) {
                    continue;
                }
                $name = trim($parts[0]);
                $value = trim($parts[1]);
                if (preg_match('/^--[a-z0-9-]+$/i', $name) === 1 && $value !== '') {
                    $vars[$name] = $value;
                }
            }
        }
        return $vars;
    }

    /**
     * Tema özelleştirme formunun varsayılanları; temanın kendi paletinden okunur.
     *
     * @return array{colors: array<string, string>, radius: string, font: string}
     */
    public static function customizeDefaults(string $slug): array
    {
        $palette = self::palette($slug);
        $colors = [];
        foreach (self::CUSTOMIZE_COLORS as $field => $var) {
            $value = strtolower(trim($palette[$var] ?? ''));
            $colors[$field] = preg_match('/^#[0-9a-f]{6}$/', $value) === 1 ? $value : '';
        }
        $radius = '';
        if (preg_match('/^(\d{1,2})(?:px)?$/', trim($palette['--radius'] ?? ''), $m) === 1) {
            $radius = (string) min(30, (int) $m[1]);
        }
        // "sans-serif" da "serif" içerdiği için önce ayırt edilir.
        $font = preg_match('/(?<!sans-)serif/i', $palette['--font-display'] ?? '') === 1 ? 'serif' : 'sans';
        return ['colors' => $colors, 'radius' => $radius, 'font' => $font];
    }

    /**
     * Temaya kaydedilmiş özelleştirme değerleri (yalnızca varsayılandan farklı olanlar).
     * Eski ortak ayarlar yalnızca etkin temaya bir kez uygulanır.
     *
     * @return array{colors: array<string, string>, radius: string, font: string, custom_css: string}
     */
    public static function customizeOverrides(string $slug): array
    {
        if (!self::validSlug($slug)) {
            return self::normalizeCustomize([]);
        }
        $raw = setting(self::CUSTOMIZE_SETTING_PREFIX . $slug, '');
        if ($raw !== '') {
            $data = json_decode($raw, true);
            return self::normalizeCustomize(is_array($data) ? $data : []);
        }
        if ($slug === self::selected()) {
            $legacyColors = [];
            foreach (self::LEGACY_COLOR_FIELDS as $field) {
                $legacyColors[$field] = (string) setting('theme_' . $field, '');
            }
            return self::normalizeCustomize([
                'colors' => $legacyColors,
                'radius' => setting('theme_radius', ''),
                'font' => setting('theme_font', ''),
                'custom_css' => setting('theme_custom_css', ''),
            ]);
        }
        return self::normalizeCustomize([]);
    }

    /**
     * @param array<string, mixed> $data
     * @return array{colors: array<string, string>, radius: string, font: string, custom_css: string}
     */
    private static function normalizeCustomize(array $data): array
    {
        $colors = [];
        $rawColors = is_array($data['colors'] ?? null) ? $data['colors'] : [];
        foreach (array_keys(self::CUSTOMIZE_COLORS) as $field) {
            $value = strtolower(trim((string) ($rawColors[$field] ?? '')));
            if (preg_match('/^#[0-9a-f]{6}$/', $value) === 1) {
                $colors[$field] = $value;
            }
        }
        $radius = trim((string) ($data['radius'] ?? ''));
        if (preg_match('/^\d{1,2}$/', $radius) !== 1 || (int) $radius > 30) {
            $radius = '';
        }
        $font = trim((string) ($data['font'] ?? ''));
        if (!in_array($font, ['serif', 'sans'], true)) {
            $font = '';
        }
        $customCss = str_replace("\r\n", "\n", trim((string) ($data['custom_css'] ?? '')));
        return ['colors' => $colors, 'radius' => $radius, 'font' => $font, 'custom_css' => $customCss];
    }

    /**
     * Temaya özelleştirmeyi kaydeder; eski ortak ayarları temizler.
     *
     * @param array<string, mixed> $data
     */
    public static function setCustomize(string $slug, array $data): bool
    {
        if (!self::validSlug($slug)) {
            return false;
        }
        $json = json_encode(self::normalizeCustomize($data), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return false;
        }
        Settings::setMany([self::CUSTOMIZE_SETTING_PREFIX . $slug => $json]);
        Settings::forget(self::LEGACY_CUSTOMIZE_KEYS);
        return true;
    }

    /** Ön yüz <head> içine basılacak CSS değişken tanımları (boş olabilir). */
    public static function customizeCss(string $slug): string
    {
        $overrides = self::customizeOverrides($slug);
        $parts = [];
        foreach (self::CUSTOMIZE_COLORS as $field => $var) {
            if (isset($overrides['colors'][$field])) {
                $parts[] = $var . ': ' . $overrides['colors'][$field];
            }
        }
        if ($overrides['radius'] !== '') {
            $parts[] = '--radius: ' . (int) $overrides['radius'] . 'px';
        }
        if (isset(self::FONT_STACKS[$overrides['font']])) {
            $stack = self::FONT_STACKS[$overrides['font']];
            $parts[] = '--font-display: ' . $stack;
            $parts[] = '--font-body: ' . $stack;
        }
        return implode(';', $parts);
    }

    /** Temaya kaydedilmiş ek CSS. */
    public static function customizeCustomCss(string $slug): string
    {
        return self::customizeOverrides($slug)['custom_css'];
    }

    /** Tema klasöründeki varlıklar için adres (assets/logo.png gibi). */
    public static function assetUrl(string $path): string
    {
        $slug = self::active();
        $relative = ltrim(str_replace('\\', '/', $path), '/');
        if (!self::isFolder($slug) || $relative === '' || str_contains($relative, '..')) {
            return '';
        }
        $file = self::dir($slug) . '/' . $relative;
        if (!is_file($file)) {
            return '';
        }
        return url('/themes/' . $slug . '/' . $relative) . '?v=' . (string) (filemtime($file) ?: 1);
    }

    /**
     * Etkin klasör temasındaki şablon dosyası (yoksa null; çekirdek görünüm kullanılır).
     */
    public static function templatePath(string $template): ?string
    {
        if (!isset(self::TEMPLATE_MAP[$template])) {
            return null;
        }
        $slug = self::active();
        if (!self::isFolder($slug)) {
            return null;
        }
        $file = self::dir($slug) . '/' . self::TEMPLATE_MAP[$template];
        return is_file($file) ? $file : null;
    }

    /**
     * style.css / eski CSS başlığındaki WordPress tarzı tema bilgilerini okur.
     *
     * @return array{name:string,description:string,version:string,author:string,tags:string}
     */
    public static function parseMeta(string $css, string $fallbackName = ''): array
    {
        $meta = [
            'name' => $fallbackName,
            'description' => '',
            'version' => '',
            'author' => '',
            'tags' => '',
        ];
        if (preg_match('/\/\*\s*(.*?)\*\//s', $css, $m) === 1) {
            foreach (preg_split('/\r\n|\r|\n/', $m[1]) ?: [] as $line) {
                if (preg_match('/^\s*([A-Za-z ]+):\s*(.*)$/', $line, $mm) !== 1) {
                    continue;
                }
                $key = strtolower(trim($mm[1]));
                $value = trim($mm[2]);
                if ($key === 'theme name') {
                    $meta['name'] = $value;
                } elseif ($key === 'description') {
                    $meta['description'] = $value;
                } elseif ($key === 'version') {
                    $meta['version'] = $value;
                } elseif ($key === 'author') {
                    $meta['author'] = $value;
                } elseif ($key === 'tags') {
                    $meta['tags'] = $value;
                }
            }
        }
        return $meta;
    }

    /**
     * @return array{name:string,description:string,version:string,author:string,tags:string,type:string}
     */
    public static function meta(string $slug): array
    {
        $fallback = ucwords(str_replace('-', ' ', $slug));
        $meta = self::parseMeta('', '');
        $type = 'css';
        if (self::isFolder($slug)) {
            $type = 'folder';
            $css = (string) @file_get_contents(self::dir($slug) . '/style.css');
            $meta = self::parseMeta($css, '');
            $jsonFile = self::dir($slug) . '/theme.json';
            if (is_file($jsonFile)) {
                $json = json_decode((string) @file_get_contents($jsonFile), true);
                if (is_array($json)) {
                    foreach (['name', 'description', 'version', 'author', 'tags'] as $key) {
                        if ($meta[$key] === '' && is_string($json[$key] ?? null)) {
                            $meta[$key] = trim($json[$key]);
                        }
                    }
                }
            }
        } elseif (($file = self::cssFile($slug)) !== null) {
            $meta = self::parseMeta((string) @file_get_contents($file), '');
        }
        if ($meta['name'] === '') {
            $meta['name'] = $fallback;
        }
        $meta['type'] = $type;
        return $meta;
    }

    /**
     * Tüm temalar (klasör + eski CSS). Etkin tema ilk sırada.
     *
     * @return list<array{slug:string,name:string,description:string,version:string,author:string,size:int,active:bool,type:string,files:int}>
     */
    public static function all(): array
    {
        $root = self::root();
        if (!is_dir($root)) {
            return [];
        }
        $active = (string) setting('active_theme', self::DEFAULT_SLUG);
        $themes = [];
        foreach (scandir($root) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $root . '/' . $entry;
            $slug = '';
            if (is_dir($path) && is_file($path . '/style.css')) {
                $slug = $entry;
            } elseif (is_file($path) && str_ends_with($entry, '.css')) {
                $slug = substr($entry, 0, -4);
            } else {
                continue;
            }
            if (!self::validSlug($slug) || !self::exists($slug)) {
                continue;
            }
            $meta = self::meta($slug);
            $isFolder = self::isFolder($slug);
            $size = 0;
            $fileCount = 0;
            if ($isFolder) {
                foreach (self::listFiles($slug) as $file) {
                    $size += (int) $file['size'];
                    $fileCount++;
                }
            } else {
                $css = self::cssFile($slug);
                $size = $css !== null ? (int) filesize($css) : 0;
                $fileCount = 1;
            }
            $themes[] = [
                'slug' => $slug,
                'name' => $meta['name'],
                'description' => $meta['description'],
                'version' => $meta['version'],
                'author' => $meta['author'],
                'size' => $size,
                'active' => $slug === $active,
                'type' => $meta['type'],
                'files' => $fileCount,
            ];
        }
        usort($themes, static function (array $a, array $b): int {
            if ($a['active'] !== $b['active']) {
                return $a['active'] ? -1 : 1;
            }
            if ($a['type'] !== $b['type']) {
                return $a['type'] === 'folder' ? -1 : 1;
            }
            return strcasecmp($a['name'], $b['name']);
        });
        return $themes;
    }

    /** Yeni tema için başlangıç CSS'i (WordPress tarzı başlıkla). */
    public static function starterCss(string $name, string $description = ''): string
    {
        $safeName = self::safeMeta($name);
        $safeDescription = self::safeMeta($description);
        return "/*\nTheme Name: {$safeName}\nDescription: {$safeDescription}\nVersion: 1.0.0\nAuthor: Site yöneticisi\n*/\n\n"
            . "/* Bu dosya site.css üzerine eklenir. Renkler, yazı tipi ve köşe ayarları\n"
            . "   \"Tema özelleştir\" sayfasından yönetilir. */\n"
            . ":root {\n    --theme-accent: #0f766e;\n}\n";
    }

    /** theme.json içeriği. */
    public static function starterJson(string $name, string $description = ''): string
    {
        $data = [
            'name' => $name,
            'description' => $description,
            'version' => '1.0.0',
            'author' => 'Site yöneticisi',
            'generator' => 'Tamio',
        ];
        return (string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    }

    /**
     * Çekirdek şablonların kopyası (başlangıç teması).
     *
     * @return array<string, string> göreli yol => içerik
     */
    public static function starterFiles(): array
    {
        $files = [];
        $layout = ROOT_PATH . '/views/layouts/public.php';
        if (is_file($layout)) {
            $files['layout.php'] = (string) file_get_contents($layout);
        }
        foreach (glob(ROOT_PATH . '/views/site/*.php') ?: [] as $file) {
            $files['templates/' . basename($file)] = (string) file_get_contents($file);
        }
        return $files;
    }

    /** Sıfırdan klasör teması oluşturur (çekirdek şablonların kopyası + style.css + theme.json). */
    public static function createStarter(string $slug, string $name, string $description = ''): bool
    {
        if (!self::validSlug($slug) || self::exists($slug)) {
            return false;
        }
        $dir = self::dir($slug);
        if (!mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }
        $ok = file_put_contents($dir . '/style.css', self::starterCss($name, $description)) !== false
            && file_put_contents($dir . '/theme.json', self::starterJson($name, $description)) !== false;
        foreach (self::starterFiles() as $relative => $content) {
            $target = $dir . '/' . $relative;
            if (!is_dir(dirname($target))) {
                @mkdir(dirname($target), 0775, true);
            }
            if (file_put_contents($target, $content) === false) {
                $ok = false;
                break;
            }
        }
        if (!$ok) {
            self::deleteDirectory($dir);
            return false;
        }
        return true;
    }

    /** Göreli yolu doğrular (path traversal, gizli dosya ve izinsiz uzantı reddi). */
    public static function safeRelativePath(string $path, array $allowedExtensions = self::TEXT_EXTENSIONS): ?string
    {
        $path = trim($path);
        if ($path === '' || strlen($path) > 200 || str_contains($path, '\\') || str_contains($path, "\0") || str_starts_with($path, '/')) {
            return null;
        }
        $segments = explode('/', $path);
        if (count($segments) > 6) {
            return null;
        }
        foreach ($segments as $segment) {
            if ($segment === '' || $segment[0] === '.' || preg_match('/^[A-Za-z0-9._-]+$/', $segment) !== 1) {
                return null;
            }
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return in_array($ext, $allowedExtensions, true) ? $path : null;
    }

    /** Klasör temasındaki bir dosyanın güvenli tam yolu (klasör dışına çıkamaz). */
    public static function filePath(string $slug, string $relative, bool $forCreate = false): ?string
    {
        if (!self::isFolder($slug)) {
            return null;
        }
        $relative = self::safeRelativePath($relative);
        if ($relative === null) {
            return null;
        }
        $base = realpath(self::dir($slug));
        if ($base === false) {
            return null;
        }
        $target = $base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (is_link($target)) {
            return null;
        }
        if (is_file($target)) {
            $real = realpath($target);
            return $real !== false && self::isInside($real, $base) ? $real : null;
        }
        if (!$forCreate) {
            return null;
        }
        $parent = dirname($target);
        if (!is_dir($parent) && !mkdir($parent, 0775, true) && !is_dir($parent)) {
            return null;
        }
        $realParent = realpath($parent);
        return $realParent !== false && self::isInside($realParent, $base) ? $target : null;
    }

    /**
     * Tema klasöründeki tüm dosyalar.
     *
     * @return list<array{path:string,size:int,editable:bool}>
     */
    public static function listFiles(string $slug): array
    {
        if (!self::isFolder($slug)) {
            return [];
        }
        $base = realpath(self::dir($slug));
        if ($base === false) {
            return [];
        }
        $files = [];
        try {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY
            );
            foreach ($iterator as $file) {
                if (!$file instanceof \SplFileInfo || !$file->isFile() || $file->isLink()) {
                    continue;
                }
                $full = $file->getPathname();
                $real = realpath($full);
                if ($real === false || !self::isInside($real, $base)) {
                    continue;
                }
                $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($real, strlen($base) + 1));
                if (self::safeRelativePath($relative, [...self::TEXT_EXTENSIONS, ...self::ZIP_EXTENSIONS]) === null) {
                    continue;
                }
                $files[] = [
                    'path' => $relative,
                    'size' => (int) filesize($real),
                    'editable' => in_array(strtolower(pathinfo($relative, PATHINFO_EXTENSION)), self::TEXT_EXTENSIONS, true),
                ];
            }
        } catch (\Throwable $e) {
            return [];
        }
        $order = ['style.css' => 0, 'theme.json' => 1, 'layout.php' => 2];
        usort($files, static function (array $a, array $b) use ($order): int {
            $pa = $order[$a['path']] ?? (str_starts_with($a['path'], 'templates/') ? 3 : 4);
            $pb = $order[$b['path']] ?? (str_starts_with($b['path'], 'templates/') ? 3 : 4);
            return $pa !== $pb ? $pa <=> $pb : strcmp($a['path'], $b['path']);
        });
        return $files;
    }

    /** Metin dosyasını kaydeder; önceki içeriği geçmişe alır. */
    public static function writeFile(string $slug, string $relative, string $content): bool
    {
        if (strlen($content) > self::MAX_FILE_BYTES) {
            return false;
        }
        $target = self::filePath($slug, $relative, false);
        if ($target === null) {
            return false;
        }
        $normalized = self::safeRelativePath($relative);
        if ($normalized === null) {
            return false;
        }
        $previous = is_file($target) ? (string) @file_get_contents($target) : '';
        if (is_file($target) && $previous !== '') {
            self::pushHistory($slug, $normalized, $previous);
        }
        if (file_put_contents($target, $content, LOCK_EX) === false) {
            return false;
        }
        @chmod($target, 0644);
        PageCache::clearAll();
        return true;
    }

    /** Yeni (henüz olmayan) metin dosyası oluşturur. */
    public static function createFile(string $slug, string $relative, string $content = ''): bool
    {
        if (strlen($content) > self::MAX_FILE_BYTES) {
            return false;
        }
        $normalized = self::safeRelativePath($relative);
        if ($normalized === null) {
            return false;
        }
        $target = self::filePath($slug, $normalized, true);
        if ($target === null || file_exists($target)) {
            return false;
        }
        if (file_put_contents($target, $content, LOCK_EX) === false) {
            return false;
        }
        @chmod($target, 0644);
        PageCache::clearAll();
        return true;
    }

    /**
     * Dosyanın kayıt geçmişi (en yeni ilk).
     *
     * @return list<array{id:string,time:int,size:int}>
     */
    public static function history(string $slug, string $relative): array
    {
        $dir = self::historyDir($slug, $relative);
        if ($dir === null || !is_dir($dir)) {
            return [];
        }
        $items = [];
        foreach (glob($dir . '/*.bak') ?: [] as $file) {
            $items[] = [
                'id' => basename($file),
                'time' => (int) filemtime($file),
                'size' => (int) filesize($file),
            ];
        }
        usort($items, static fn (array $a, array $b): int => $b['time'] <=> $a['time'] ?: strcmp($b['id'], $a['id']));
        return $items;
    }

    /** Geçmişteki bir sürümü dosyaya geri yükler. */
    public static function restore(string $slug, string $relative, string $revision): bool
    {
        $normalized = self::safeRelativePath($relative);
        if ($normalized === null || preg_match('/^[0-9]{9,}-[a-f0-9]{4,16}\.bak$/', $revision) !== 1) {
            return false;
        }
        $target = self::filePath($slug, $normalized, false);
        $dir = self::historyDir($slug, $normalized);
        if ($target === null || $dir === null || !is_file($dir . '/' . $revision)) {
            return false;
        }
        $content = (string) @file_get_contents($dir . '/' . $revision);
        if ($content === '' && filesize($dir . '/' . $revision) !== 0) {
            return false;
        }
        return self::writeFile($slug, $normalized, $content);
    }

    /** Temayı siler (etkin tema ve varsayılan korunur; kontrol denetleyicide). */
    public static function delete(string $slug): bool
    {
        if (!self::validSlug($slug) || $slug === self::DEFAULT_SLUG) {
            return false;
        }
        if (self::isFolder($slug)) {
            return self::deleteDirectory(self::dir($slug));
        }
        $css = self::cssFile($slug);
        if ($css !== null) {
            return @unlink($css);
        }
        return false;
    }

    /** Klasörü kopyalar (klasör tema kopyalama). */
    public static function copyDirectory(string $source, string $target): bool
    {
        $sourceReal = realpath($source);
        if ($sourceReal === false || !is_dir($sourceReal)) {
            return false;
        }
        if (!mkdir($target, 0775, true) && !is_dir($target)) {
            return false;
        }
        try {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($sourceReal, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::SELF_FIRST
            );
            foreach ($iterator as $file) {
                if (!$file instanceof \SplFileInfo || $file->isLink()) {
                    continue;
                }
                $relative = substr($file->getPathname(), strlen($sourceReal) + 1);
                $dest = $target . '/' . $relative;
                if ($file->isDir()) {
                    if (!is_dir($dest)) {
                        @mkdir($dest, 0775, true);
                    }
                } elseif (is_file($file->getPathname())) {
                    if (!is_dir(dirname($dest))) {
                        @mkdir(dirname($dest), 0775, true);
                    }
                    @copy($file->getPathname(), $dest);
                }
            }
        } catch (\Throwable $e) {
            return false;
        }
        return true;
    }

    public static function deleteDirectory(string $dir): bool
    {
        $real = realpath($dir);
        if ($real === false || !is_dir($real)) {
            return false;
        }
        $root = realpath(self::root());
        if ($root === false || !self::isInside($real, $root)) {
            return false;
        }
        try {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($real, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($iterator as $file) {
                if (!$file instanceof \SplFileInfo || $file->isLink()) {
                    continue;
                }
                if ($file->isDir()) {
                    @rmdir($file->getPathname());
                } else {
                    @unlink($file->getPathname());
                }
            }
        } catch (\Throwable $e) {
            return false;
        }
        return @rmdir($real);
    }

    /** CSS yorum bloğundan çıkışı engeller. */
    public static function safeMeta(string $value): string
    {
        $value = str_replace(['*/', '/*', "\r", "\n"], ' ', $value);
        return trim(preg_replace('/[\x00-\x1F\x7F]/', '', $value) ?? $value);
    }

    private static function isInside(string $path, string $base): bool
    {
        $prefix = rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (DIRECTORY_SEPARATOR === '\\') {
            return stripos($path, $prefix) === 0;
        }
        return str_starts_with($path, $prefix);
    }

    private static function historyDir(string $slug, string $relative): ?string
    {
        $normalized = self::safeRelativePath($relative);
        if (!self::validSlug($slug) || $normalized === null) {
            return null;
        }
        $key = trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '_', $normalized), '_');
        return ROOT_PATH . '/storage/theme-history/' . $slug . '/' . $key;
    }

    private static function pushHistory(string $slug, string $relative, string $content): void
    {
        $dir = self::historyDir($slug, $relative);
        if ($dir === null) {
            return;
        }
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return;
        }
        $id = time() . '-' . bin2hex(random_bytes(3)) . '.bak';
        if (@file_put_contents($dir . '/' . $id, $content, LOCK_EX) === false) {
            return;
        }
        $files = glob($dir . '/*.bak') ?: [];
        usort($files, static fn (string $a, string $b): int => (int) @filemtime($b) <=> (int) @filemtime($a) ?: strcmp($b, $a));
        foreach (array_slice($files, self::HISTORY_LIMIT) as $old) {
            @unlink($old);
        }
    }
}
