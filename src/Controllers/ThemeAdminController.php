<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\PageCache;
use App\Core\Settings;
use App\Core\Theme;

/**
 * Tema yönetimi: klasör tabanlı şablon temaları (WordPress tarzı) ve eski tip CSS temaları.
 * Yeni oluşturma, zip yükleme, kopyalama, dosya düzenleme (geçmiş/geri alma), etkinleştirme, silme,
 * zip/CSS indirme ve tema özelleştirme işlemlerini yönetir.
 */
final class ThemeAdminController extends AdminController
{
    private const MAX_CSS_BYTES = 100000;
    private const MAX_ZIP_BYTES = 2 * 1024 * 1024;
    private const MAX_ZIP_TOTAL_BYTES = 8 * 1024 * 1024;
    private const MAX_ZIP_FILES = 400;

    public function __construct()
    {
        parent::__construct();
        \App\Core\Auth::requireRole('admin');
    }

    public function index(): void
    {
        $this->render('admin/themes/index', [
            'pageTitle' => 'Temalar',
            'themes' => Theme::all(),
            'active' => (string) setting('active_theme', Theme::DEFAULT_SLUG),
        ]);
    }

    public function create(): void
    {
        verify_csrf();
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '' || mb_strlen($name, 'UTF-8') > 60) {
            flash('error', 'Tema adı zorunludur ve en fazla 60 karakter olabilir.');
            redirect('/admin/temalar');
        }
        $slug = slugify($name);
        if (!Theme::validSlug($slug)) {
            flash('error', 'Geçerli bir tema adı girin.');
            redirect('/admin/temalar');
        }
        if (Theme::exists($slug)) {
            flash('error', 'Bu tema zaten var.');
            redirect('/admin/temalar');
        }
        if (!Theme::createStarter($slug, $name)) {
            flash('error', 'Tema oluşturulamadı. public/themes klasörünün yazılabilir olduğundan emin olun.');
            redirect('/admin/temalar');
        }
        flash('success', 'Tema oluşturuldu. Şablonları ve CSS dosyasını düzenleyebilirsiniz.');
        redirect('/admin/temalar/duzenle?tema=' . rawurlencode($slug));
    }

    public function edit(): void
    {
        $slug = trim((string) ($_GET['tema'] ?? ''));
        if (!Theme::exists($slug)) {
            flash('error', 'Tema bulunamadı.');
            redirect('/admin/temalar');
        }
        $meta = Theme::meta($slug);
        $data = [
            'pageTitle' => 'Tema Düzenle: ' . $meta['name'],
            'slug' => $slug,
            'meta' => $meta,
            'active' => Theme::isActive($slug),
            'type' => $meta['type'],
            'files' => [],
            'file' => '',
            'content' => '',
            'history' => [],
            'legacy' => $meta['type'] !== 'folder',
            'hierarchy' => Theme::templateCandidates('site/post'),
        ];

        if ($meta['type'] === 'folder') {
            $files = Theme::listFiles($slug);
            $selected = trim((string) ($_GET['dosya'] ?? 'style.css'));
            $chosen = null;
            foreach ($files as $item) {
                if ($item['path'] === $selected && $item['editable']) {
                    $chosen = $item;
                    break;
                }
            }
            if ($chosen === null) {
                foreach ($files as $item) {
                    if ($item['editable']) {
                        $chosen = $item;
                        break;
                    }
                }
            }
            if ($chosen === null) {
                flash('error', 'Bu temada düzenlenebilir dosya bulunamadı.');
                redirect('/admin/temalar');
            }
            $path = Theme::filePath($slug, $chosen['path']);
            $data['files'] = $files;
            $data['file'] = $chosen['path'];
            $data['content'] = $path !== null ? (string) file_get_contents($path) : '';
            $data['history'] = Theme::history($slug, $chosen['path']);
        } else {
            $css = Theme::cssFile($slug);
            $data['content'] = $css !== null ? (string) file_get_contents($css) : '';
        }

        $this->render('admin/themes/edit', $data);
    }

    public function save(): void
    {
        verify_csrf();
        $slug = trim((string) ($_POST['slug'] ?? ''));
        if (!Theme::exists($slug)) {
            flash('error', 'Tema bulunamadı.');
            redirect('/admin/temalar');
        }

        if (Theme::isFolder($slug)) {
            $file = trim((string) ($_POST['file'] ?? ''));
            $back = '/admin/temalar/duzenle?tema=' . rawurlencode($slug);
            if (Theme::safeRelativePath($file) === null || Theme::filePath($slug, $file) === null) {
                flash('error', 'Geçersiz dosya.');
                redirect($back);
            }
            $back .= '&dosya=' . rawurlencode($file);
            $content = (string) ($_POST['content'] ?? '');
            if (strlen($content) > Theme::MAX_FILE_BYTES) {
                flash('error', 'Dosya çok büyük (en fazla 300 KB).');
                redirect($back);
            }
            if (!Theme::writeFile($slug, $file, $content)) {
                flash('error', 'Dosya kaydedilemedi.');
                redirect($back);
            }
            flash('success', 'Dosya kaydedildi: ' . $file);
            redirect($back);
        }

        // Eski tip tek dosya CSS teması.
        $path = Theme::cssFile($slug);
        if ($path === null) {
            flash('error', 'Tema bulunamadı.');
            redirect('/admin/temalar');
        }
        $back = '/admin/temalar/duzenle?tema=' . rawurlencode($slug);
        $content = (string) ($_POST['content'] ?? '');
        if (strlen($content) > self::MAX_CSS_BYTES) {
            flash('error', 'Tema dosyası çok büyük (en fazla 100 KB).');
            redirect($back);
        }
        $meta = [
            'name' => trim((string) ($_POST['theme_name'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'version' => trim((string) ($_POST['version'] ?? '')),
            'author' => trim((string) ($_POST['author'] ?? '')),
        ];
        $content = $this->applyMeta($content, $meta);
        if (strlen($content) > self::MAX_CSS_BYTES) {
            flash('error', 'Tema dosyası çok büyük (en fazla 100 KB).');
            redirect($back);
        }
        if (file_put_contents($path, $content) === false) {
            flash('error', 'Tema kaydedilemedi.');
            redirect($back);
        }
        PageCache::clearAll();
        if (!empty($_POST['activate'])) {
            Settings::set('active_theme', $slug);
            flash('success', 'Tema kaydedildi ve etkinleştirildi.');
        } else {
            flash('success', 'Tema kaydedildi.');
        }
        redirect($back);
    }

    public function restore(): void
    {
        verify_csrf();
        $slug = trim((string) ($_POST['slug'] ?? ''));
        $file = trim((string) ($_POST['file'] ?? ''));
        $revision = trim((string) ($_POST['revision'] ?? ''));
        if (!Theme::isFolder($slug)) {
            flash('error', 'Tema bulunamadı.');
            redirect('/admin/temalar');
        }
        $back = '/admin/temalar/duzenle?tema=' . rawurlencode($slug) . '&dosya=' . rawurlencode($file);
        if (!Theme::restore($slug, $file, $revision)) {
            flash('error', 'Sürüm geri yüklenemedi.');
            redirect($back);
        }
        flash('success', 'Önceki sürüm geri yüklendi: ' . $file);
        redirect($back);
    }

    public function addFile(): void
    {
        verify_csrf();
        $slug = trim((string) ($_POST['slug'] ?? ''));
        $file = trim((string) ($_POST['new_file'] ?? ''));
        if (!Theme::isFolder($slug)) {
            flash('error', 'Tema bulunamadı.');
            redirect('/admin/temalar');
        }
        $back = '/admin/temalar/duzenle?tema=' . rawurlencode($slug);
        $relative = Theme::safeRelativePath($file);
        if ($relative === null) {
            flash('error', 'Geçersiz dosya adı. Örn. templates/ozel.php veya assets/ozel.css');
            redirect($back);
        }
        $content = str_ends_with(strtolower($relative), '.php') ? "<?php\n\n" : '';
        if (!Theme::createFile($slug, $relative, $content)) {
            flash('error', 'Dosya oluşturulamadı. Dosya zaten olabilir veya uzantı desteklenmiyor.');
            redirect($back);
        }
        flash('success', 'Yeni dosya oluşturuldu: ' . $relative);
        redirect($back . '&dosya=' . rawurlencode($relative));
    }

    public function activate(): void
    {
        verify_csrf();
        $slug = trim((string) ($_POST['slug'] ?? ''));
        if (!Theme::exists($slug)) {
            flash('error', 'Tema bulunamadı.');
            redirect('/admin/temalar');
        }
        Settings::set('active_theme', $slug);
        flash('success', 'Etkin tema güncellendi.');
        redirect('/admin/temalar');
    }

    public function delete(): void
    {
        verify_csrf();
        $slug = trim((string) ($_POST['slug'] ?? ''));
        if (!Theme::validSlug($slug) || $slug === Theme::DEFAULT_SLUG || !Theme::exists($slug)) {
            flash('error', 'Bu tema silinemez.');
            redirect('/admin/temalar');
        }
        if (Theme::isActive($slug)) {
            flash('error', 'Etkin tema silinemez. Önce başka bir tema etkinleştirin.');
            redirect('/admin/temalar');
        }
        if (!Theme::delete($slug)) {
            flash('error', 'Tema silinemedi.');
            redirect('/admin/temalar');
        }
        flash('success', 'Tema silindi.');
        redirect('/admin/temalar');
    }

    public function duplicate(): void
    {
        verify_csrf();
        $source = trim((string) ($_POST['source'] ?? ''));
        if (!Theme::exists($source)) {
            flash('error', 'Kaynak tema bulunamadı.');
            redirect('/admin/temalar');
        }
        $base = $source . '-kopya';
        $slug = $base;
        $i = 2;
        while (Theme::exists($slug)) {
            $slug = $base . '-' . $i;
            $i++;
        }
        if (!Theme::validSlug($slug)) {
            flash('error', 'Yeni tema adı oluşturulamadı.');
            redirect('/admin/temalar');
        }
        $sourceMeta = Theme::meta($source);
        $newName = ucwords(str_replace('-', ' ', $slug));

        if (Theme::isFolder($source)) {
            if (!Theme::copyDirectory(Theme::dir($source), Theme::dir($slug))) {
                flash('error', 'Tema kopyalanamadı.');
                redirect('/admin/temalar');
            }
            $stylePath = Theme::dir($slug) . '/style.css';
            $css = (string) @file_get_contents($stylePath);
            @file_put_contents($stylePath, $this->applyMeta($css, ['name' => $newName, 'description' => $sourceMeta['description'], 'version' => $sourceMeta['version'], 'author' => $sourceMeta['author']]));
            $json = json_decode((string) @file_get_contents(Theme::dir($slug) . '/theme.json'), true);
            if (is_array($json)) {
                $json['name'] = $newName;
                @file_put_contents(Theme::dir($slug) . '/theme.json', (string) json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
            }
            PageCache::clearAll();
            flash('success', 'Tema kopyalandı. Şimdi düzenleyebilirsiniz.');
            redirect('/admin/temalar/duzenle?tema=' . rawurlencode($slug));
        }

        $css = (string) file_get_contents((string) Theme::cssFile($source));
        $css = $this->applyMeta($css, ['name' => $newName]);
        if (file_put_contents(Theme::root() . '/' . $slug . '.css', $css) === false) {
            flash('error', 'Tema kopyalanamadı.');
            redirect('/admin/temalar');
        }
        flash('success', 'Tema kopyalandı. Şimdi düzenleyebilirsiniz.');
        redirect('/admin/temalar/duzenle?tema=' . rawurlencode($slug));
    }

    public function export(): void
    {
        $slug = trim((string) ($_GET['tema'] ?? ''));
        if (!Theme::exists($slug)) {
            flash('error', 'Tema bulunamadı.');
            redirect('/admin/temalar');
        }

        if (Theme::isFolder($slug)) {
            if (!class_exists(\ZipArchive::class)) {
                flash('error', 'Sunucuda zip eklentisi yok.');
                redirect('/admin/temalar');
            }
            $tmpFile = tempnam(sys_get_temp_dir(), 'tamio-theme-');
            if ($tmpFile === false) {
                flash('error', 'Tema indirilemedi.');
                redirect('/admin/temalar');
            }
            $zip = new \ZipArchive();
            if ($zip->open($tmpFile, \ZipArchive::OVERWRITE) !== true) {
                @unlink($tmpFile);
                flash('error', 'Tema indirilemedi.');
                redirect('/admin/temalar');
            }
            foreach (Theme::listFiles($slug) as $file) {
                $full = Theme::filePath($slug, $file['path']);
                if ($full !== null) {
                    $zip->addFile($full, $slug . '/' . $file['path']);
                }
            }
            $zip->close();
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $slug . '.zip"');
            header('Content-Length: ' . (string) filesize($tmpFile));
            header('X-Content-Type-Options: nosniff');
            readfile($tmpFile);
            @unlink($tmpFile);
            exit;
        }

        $css = Theme::cssFile($slug);
        if ($css === null) {
            flash('error', 'Tema bulunamadı.');
            redirect('/admin/temalar');
        }
        header('Content-Type: text/css; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $slug . '.css"');
        header('X-Content-Type-Options: nosniff');
        echo (string) file_get_contents($css);
        exit;
    }

    public function import(): void
    {
        verify_csrf();
        $file = $_FILES['theme_zip'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            flash('error', 'Zip dosyası seçin.');
            redirect('/admin/temalar');
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            flash('error', 'Zip dosyası yüklenemedi.');
            redirect('/admin/temalar');
        }
        if ((int) ($file['size'] ?? 0) > self::MAX_ZIP_BYTES) {
            flash('error', 'Zip dosyası çok büyük (en fazla 2 MB).');
            redirect('/admin/temalar');
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            flash('error', 'Geçersiz dosya yüklemesi.');
            redirect('/admin/temalar');
        }
        if (!class_exists(\ZipArchive::class)) {
            flash('error', 'Sunucuda zip eklentisi yok.');
            redirect('/admin/temalar');
        }
        $zip = new \ZipArchive();
        if ($zip->open($tmp) !== true) {
            flash('error', 'Zip dosyası açılamadı.');
            redirect('/admin/temalar');
        }

        try {
            $result = $this->extractThemeZip($zip, trim((string) ($_POST['name'] ?? '')));
        } catch (\RuntimeException $e) {
            $zip->close();
            flash('error', $e->getMessage());
            redirect('/admin/temalar');
        }
        $zip->close();

        flash('success', 'Tema içe aktarıldı: ' . $result['name'] . '. Şimdi düzenleyebilirsiniz.');
        redirect('/admin/temalar/duzenle?tema=' . rawurlencode($result['slug']));
    }

    /**
     * @return array{slug:string,name:string}
     * @throws \RuntimeException Hatalı zip içeriğinde
     */
    private function extractThemeZip(\ZipArchive $zip, string $requestedName): array
    {
        $count = $zip->numFiles;
        if ($count < 1 || $count > self::MAX_ZIP_FILES) {
            throw new \RuntimeException('Zip içinde çok fazla dosya var.');
        }
        $rawNames = [];
        $total = 0;
        for ($i = 0; $i < $count; $i++) {
            $stat = $zip->statIndex($i);
            $name = (string) ($stat['name'] ?? '');
            if ($name === '') {
                continue;
            }
            if (str_ends_with($name, '/')) {
                continue;
            }
            $opsys = 0;
            $attr = 0;
            if ($zip->getExternalAttributesIndex($i, $opsys, $attr) && $opsys === \ZipArchive::OPSYS_UNIX) {
                if ((($attr >> 16) & 0xF000) === 0xA000) {
                    throw new \RuntimeException('Zip içinde sembolik bağlantı kullanılamaz.');
                }
            }
            $total += (int) ($stat['size'] ?? 0);
            if ($total > self::MAX_ZIP_TOTAL_BYTES) {
                throw new \RuntimeException('Zip içeriği açıldığında çok büyük (en fazla 8 MB).');
            }
            $rawNames[$i] = $name;
        }
        if ($rawNames === []) {
            throw new \RuntimeException('Zip içinde dosya yok.');
        }

        // Tek bir üst klasör varsa (WordPress zip'lerindeki gibi) onu kırp.
        $roots = [];
        foreach ($rawNames as $name) {
            $normalized = str_replace('\\', '/', $name);
            if (str_starts_with($normalized, '/') || preg_match('#^[A-Za-z]:#', $normalized) === 1) {
                throw new \RuntimeException('Zip içinde geçersiz dosya yolu var.');
            }
            $first = explode('/', $normalized, 2)[0];
            if (str_contains($normalized, '/')) {
                $roots[$first] = true;
            } else {
                $roots[''] = true;
            }
        }
        $prefix = '';
        if (!isset($roots['']) && count($roots) === 1) {
            $prefix = (string) array_key_first($roots);
        }

        $files = [];
        foreach ($rawNames as $index => $name) {
            $normalized = str_replace('\\', '/', $name);
            if ($prefix !== '' && str_starts_with($normalized, $prefix . '/')) {
                $normalized = substr($normalized, strlen($prefix) + 1);
            }
            $segments = explode('/', $normalized);
            if (in_array('..', $segments, true) || in_array('.', $segments, true)) {
                throw new \RuntimeException('Zip içinde geçersiz dosya yolu var.');
            }
            // macOS meta dosyalarını ve gizli dosyaları atla.
            if ($segments[0] === '__MACOSX') {
                continue;
            }
            $skip = false;
            foreach ($segments as $segment) {
                if ($segment === '' || $segment[0] === '.') {
                    $skip = true;
                    break;
                }
            }
            if ($skip) {
                continue;
            }
            $relative = Theme::safeRelativePath($normalized, Theme::ZIP_EXTENSIONS);
            if ($relative === null) {
                throw new \RuntimeException('Zip içinde izin verilmeyen dosya var: ' . mb_substr($normalized, 0, 80, 'UTF-8'));
            }
            $files[$relative] = $index;
        }
        if ($files === []) {
            throw new \RuntimeException('Zip içinde geçerli tema dosyası yok.');
        }

        $name = $requestedName;
        if ($name === '') {
            $styleKey = isset($files['style.css']) ? 'style.css' : null;
            if ($styleKey === null) {
                foreach (array_keys($files) as $path) {
                    if (str_ends_with($path, '/style.css')) {
                        $styleKey = $path;
                        break;
                    }
                }
            }
            if ($styleKey !== null) {
                $meta = Theme::parseMeta((string) $zip->getFromIndex($files[$styleKey]), '');
                $name = trim($meta['name']);
            }
        }
        if ($name === '') {
            $name = $prefix !== '' ? ucwords(str_replace(['-', '_'], ' ', $prefix)) : 'Ice Aktarilan Tema';
        }
        if (mb_strlen($name, 'UTF-8') > 60) {
            $name = mb_substr($name, 0, 60, 'UTF-8');
        }
        $slug = slugify($name);
        if (!Theme::validSlug($slug)) {
            throw new \RuntimeException('Geçerli bir tema adı bulunamadı.');
        }
        if (Theme::exists($slug)) {
            throw new \RuntimeException('Bu tema zaten var: ' . $slug . '. Farklı bir ad deneyin.');
        }

        $dir = Theme::dir($slug);
        if (!mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Tema klasörü oluşturulamadı.');
        }
        $ok = true;
        $actualTotal = 0;
        try {
            foreach ($files as $relative => $index) {
                $target = $dir . '/' . $relative;
                $parent = dirname($target);
                if (!is_dir($parent) && !mkdir($parent, 0775, true) && !is_dir($parent)) {
                    $ok = false;
                    break;
                }
                $content = $zip->getFromIndex($index);
                if (!is_string($content) || strlen($content) > Theme::MAX_FILE_BYTES) {
                    $ok = false;
                    break;
                }
                $actualTotal += strlen($content);
                if ($actualTotal > self::MAX_ZIP_TOTAL_BYTES || file_put_contents($target, $content) === false) {
                    $ok = false;
                    break;
                }
                @chmod($target, 0644);
            }
            if ($ok && !is_file($dir . '/style.css')) {
                $ok = file_put_contents($dir . '/style.css', Theme::starterCss($name)) !== false;
            }
        } catch (\Throwable $e) {
            $ok = false;
        }
        if (!$ok) {
            Theme::deleteDirectory($dir);
            throw new \RuntimeException('Tema dosyaları yazılamadı.');
        }
        PageCache::clearAll();
        $meta = Theme::meta($slug);
        return ['slug' => $slug, 'name' => $meta['name']];
    }

    public function reset(): void
    {
        verify_csrf();
        $slug = trim((string) ($_POST['slug'] ?? ''));
        if (!Theme::validSlug($slug) || $slug === Theme::DEFAULT_SLUG || !Theme::exists($slug)) {
            flash('error', 'Bu tema sıfırlanamaz.');
            redirect('/admin/temalar');
        }
        $back = '/admin/temalar/duzenle?tema=' . rawurlencode($slug);

        if (Theme::isFolder($slug)) {
            $ok = true;
            foreach (Theme::starterFiles() as $relative => $content) {
                if ($relative === 'functions.php') {
                    continue; // Tema işlevleri sıfırlamada korunur.
                }
                $existing = Theme::filePath($slug, $relative);
                if ($existing !== null) {
                    $ok = Theme::writeFile($slug, $relative, $content) && $ok;
                } else {
                    $ok = Theme::createFile($slug, $relative, $content) && $ok;
                }
            }
            if (!$ok) {
                flash('error', 'Şablonlar sıfırlanamadı.');
                redirect($back);
            }
            flash('success', 'Şablonlar başlangıç haline sıfırlandı (style.css ve diğer dosyalar korundu).');
            redirect($back);
        }

        $meta = Theme::meta($slug);
        $starter = Theme::starterCss($meta['name'] !== '' ? $meta['name'] : ucwords(str_replace('-', ' ', $slug)), $meta['description']);
        $css = Theme::cssFile($slug);
        if ($css === null || file_put_contents($css, $starter) === false) {
            flash('error', 'Tema sıfırlanamadı.');
            redirect($back);
        }
        PageCache::clearAll();
        flash('success', 'Tema başlangıç CSS içeriğine sıfırlandı.');
        redirect($back);
    }

    public function customize(): void
    {
        $slug = Theme::selected();
        $meta = Theme::meta($slug);
        $defaults = Theme::customizeDefaults($slug);
        $saved = Theme::customizeOverrides($slug);
        $colors = [];
        foreach (array_keys(Theme::CUSTOMIZE_COLORS) as $field) {
            $default = $defaults['colors'][$field] ?? '';
            $override = $saved['colors'][$field] ?? '';
            $colors[$field] = [
                'value' => $override !== '' ? $override : $default,
                'default' => $default,
                'overridden' => $override !== '',
            ];
        }
        $this->render('admin/themes/customize', [
            'pageTitle' => 'Tema Özelleştir',
            'themeName' => $meta['name'] !== '' ? $meta['name'] : $slug,
            'fields' => [
                'colors' => $colors,
                'radius' => $saved['radius'] !== '' ? $saved['radius'] : $defaults['radius'],
                'radiusDefault' => $defaults['radius'],
                'font' => $saved['font'],
                'fontDefault' => $defaults['font'],
                'customCss' => $saved['custom_css'],
            ],
        ]);
    }

    public function saveCustomize(): void
    {
        verify_csrf();
        $slug = Theme::selected();
        $defaults = Theme::customizeDefaults($slug);
        $colors = [];
        foreach (array_keys(Theme::CUSTOMIZE_COLORS) as $field) {
            $reset = isset($_POST['reset_' . $field]);
            $value = $reset ? '' : strtolower(trim((string) ($_POST['theme_' . $field] ?? '')));
            if ($value !== '' && preg_match('/^#[0-9a-f]{6}$/', $value) !== 1) {
                flash('error', 'Renk değerleri #RRGGBB biçiminde olmalıdır.');
                redirect('/admin/tema-ozellestir');
                return;
            }
            // Tema paletindeki varsayılanla aynı değer saklanmaz; tema güncellenince değişiklik kendiliğinden izlenir.
            if ($value !== '' && $value !== ($defaults['colors'][$field] ?? '')) {
                $colors[$field] = $value;
            }
        }
        $radius = isset($_POST['reset_radius']) ? '' : trim((string) ($_POST['theme_radius'] ?? ''));
        if ($radius !== '' && (preg_match('/^\d{1,2}$/', $radius) !== 1 || (int) $radius > 30)) {
            flash('error', 'Köşe yuvarlaklığı 0 ile 30 arasında bir sayı olmalıdır.');
            redirect('/admin/tema-ozellestir');
            return;
        }
        if ($radius === $defaults['radius']) {
            $radius = '';
        }
        $font = trim((string) ($_POST['theme_font'] ?? ''));
        if (!in_array($font, ['', 'serif', 'sans'], true) || $font === $defaults['font']) {
            $font = '';
        }
        $customCss = (string) ($_POST['theme_custom_css'] ?? '');
        $customCss = str_replace("\r\n", "\n", trim($customCss));
        if (strlen($customCss) > 20000) {
            flash('error', 'Ek CSS en fazla 20 KB olabilir.');
            redirect('/admin/tema-ozellestir');
            return;
        }
        if (stripos($customCss, '</style') !== false || str_contains($customCss, "\0")) {
            flash('error', 'Ek CSS içinde </style ifadesi kullanılamaz.');
            redirect('/admin/tema-ozellestir');
            return;
        }
        Theme::setCustomize($slug, [
            'colors' => $colors,
            'radius' => $radius,
            'font' => $font,
            'custom_css' => $customCss,
        ]);
        flash('success', 'Tema ayarları kaydedildi.');
        redirect('/admin/tema-ozellestir');
    }

    /**
     * @param array{name?:string,description?:string,version?:string,author?:string} $meta
     */
    private function applyMeta(string $css, array $meta): string
    {
        $hasMeta = false;
        foreach (['name', 'description', 'version', 'author'] as $key) {
            if (trim((string) ($meta[$key] ?? '')) !== '') {
                $hasMeta = true;
                break;
            }
        }
        if (!$hasMeta) {
            return $css;
        }

        // Remove an existing metadata header block at the very start.
        $css = preg_replace('/^\/\*\s*(?:.*?Theme Name:.*?)\*\/\s*/s', '', $css, 1) ?? $css;
        $css = ltrim($css);

        $lines = ['/*'];
        if (trim((string) ($meta['name'] ?? '')) !== '') {
            $lines[] = 'Theme Name: ' . Theme::safeMeta((string) $meta['name']);
        }
        if (trim((string) ($meta['description'] ?? '')) !== '') {
            $lines[] = 'Description: ' . Theme::safeMeta((string) $meta['description']);
        }
        if (trim((string) ($meta['version'] ?? '')) !== '') {
            $lines[] = 'Version: ' . Theme::safeMeta((string) $meta['version']);
        }
        if (trim((string) ($meta['author'] ?? '')) !== '') {
            $lines[] = 'Author: ' . Theme::safeMeta((string) $meta['author']);
        }
        $lines[] = '*/';
        $header = implode("\n", $lines) . "\n\n";

        return $header . $css;
    }
}
