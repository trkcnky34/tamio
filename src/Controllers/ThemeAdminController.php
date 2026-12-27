<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Settings;

final class ThemeAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        \App\Core\Auth::requireRole('admin');
    }

    private const MAX_CSS_BYTES = 100000;
    private const STARTER_CSS = "/*\nTheme Name: %s\nDescription: Tamio için oluşturulmuş tema.\nVersion: 1.0\nAuthor: Site yöneticisi\n*/\n\n:root {\n    --theme-accent: #0f766e;\n}\n";

    public function index(): void
    {
        $dir = $this->themeDir();
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $active = setting('active_theme', 'default');
        $themes = [];
        foreach (glob($dir . '/*.css') ?: [] as $file) {
            $slug = basename($file, '.css');
            if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
                continue;
            }
            $content = (string) file_get_contents($file);
            $meta = $this->readMeta($content, $slug);
            $themes[] = [
                'slug' => $slug,
                'name' => $meta['name'],
                'description' => $meta['description'],
                'version' => $meta['version'],
                'author' => $meta['author'],
                'size' => (int) filesize($file),
                'active' => $slug === $active,
            ];
        }
        usort($themes, static fn (array $a, array $b): int => strcmp($a['slug'], $b['slug']));

        $this->render('admin/themes/index', [
            'pageTitle' => 'Temalar',
            'themes' => $themes,
            'active' => $active,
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
        if ($slug === '' || !preg_match('/^[a-z0-9-]+$/', $slug)) {
            flash('error', 'Geçerli bir tema adı girin.');
            redirect('/admin/temalar');
        }

        $path = $this->themePath($slug);
        if (is_file($path)) {
            flash('error', 'Bu tema zaten var.');
            redirect('/admin/temalar');
        }
        $starter = sprintf(self::STARTER_CSS, self::safeMeta($name));
        if (file_put_contents($path, $starter) === false) {
            flash('error', 'Tema dosyası oluşturulamadı.');
            redirect('/admin/temalar');
        }
        flash('success', 'Tema oluşturuldu. Şimdi düzenleyebilirsiniz.');
        redirect('/admin/temalar/duzenle?tema=' . urlencode($slug));
    }

    public function edit(): void
    {
        $slug = trim((string) ($_GET['tema'] ?? ''));
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
            flash('error', 'Geçersiz tema.');
            redirect('/admin/temalar');
        }
        $path = $this->themePath($slug);
        if (!is_file($path)) {
            flash('error', 'Tema bulunamadı.');
            redirect('/admin/temalar');
        }
        $content = (string) file_get_contents($path);
        $meta = $this->readMeta($content, $slug);
        $this->render('admin/themes/edit', [
            'pageTitle' => 'Tema Düzenle: ' . $meta['name'],
            'slug' => $slug,
            'content' => $content,
            'meta' => $meta,
            'active' => setting('active_theme', 'default') === $slug,
        ]);
    }

    public function save(): void
    {
        verify_csrf();
        $slug = trim((string) ($_POST['slug'] ?? ''));
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
            flash('error', 'Geçersiz tema.');
            redirect('/admin/temalar');
        }
        $path = $this->themePath($slug);
        if (!is_file($path)) {
            flash('error', 'Tema bulunamadı.');
            redirect('/admin/temalar');
        }

        $content = (string) ($_POST['content'] ?? '');
        if (strlen($content) > self::MAX_CSS_BYTES) {
            flash('error', 'Tema dosyası çok büyük (en fazla 100 KB).');
            redirect('/admin/temalar/duzenle?tema=' . urlencode($slug));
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
            redirect('/admin/temalar/duzenle?tema=' . urlencode($slug));
        }
        if (file_put_contents($path, $content) === false) {
            flash('error', 'Tema kaydedilemedi.');
            redirect('/admin/temalar/duzenle?tema=' . urlencode($slug));
        }

        if (!empty($_POST['activate'])) {
            Settings::set('active_theme', $slug);
            flash('success', 'Tema kaydedildi ve etkinleştirildi.');
        } else {
            flash('success', 'Tema kaydedildi.');
        }
        redirect('/admin/temalar/duzenle?tema=' . urlencode($slug));
    }

    public function activate(): void
    {
        verify_csrf();
        $slug = trim((string) ($_POST['slug'] ?? ''));
        if (!preg_match('/^[a-z0-9-]+$/', $slug) || !is_file($this->themePath($slug))) {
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
        if (!preg_match('/^[a-z0-9-]+$/', $slug) || $slug === 'default') {
            flash('error', 'Bu tema silinemez.');
            redirect('/admin/temalar');
        }
        if (setting('active_theme', 'default') === $slug) {
            flash('error', 'Etkin tema silinemez. Önce başka bir tema etkinleştirin.');
            redirect('/admin/temalar');
        }
        $path = $this->themePath($slug);
        if (is_file($path)) {
            @unlink($path);
        }
        flash('success', 'Tema silindi.');
        redirect('/admin/temalar');
    }

    public function duplicate(): void
    {
        verify_csrf();
        $source = trim((string) ($_POST['source'] ?? ''));
        if (!preg_match('/^[a-z0-9-]+$/', $source) || !is_file($this->themePath($source))) {
            flash('error', 'Kaynak tema bulunamadı.');
            redirect('/admin/temalar');
        }
        $base = $source . '-kopya';
        $slug = $base;
        $i = 2;
        while (is_file($this->themePath($slug))) {
            $slug = $base . '-' . $i;
            $i++;
        }
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
            flash('error', 'Yeni tema adı oluşturulamadı.');
            redirect('/admin/temalar');
        }

        $content = (string) file_get_contents($this->themePath($source));
        $content = $this->applyMeta($content, [
            'name' => ucwords(str_replace('-', ' ', $slug)),
        ]);
        if (file_put_contents($this->themePath($slug), $content) === false) {
            flash('error', 'Tema kopyalanamadı.');
            redirect('/admin/temalar');
        }
        flash('success', 'Tema kopyalandı. Şimdi düzenleyebilirsiniz.');
        redirect('/admin/temalar/duzenle?tema=' . urlencode($slug));
    }

    public function export(): void
    {
        $slug = trim((string) ($_GET['tema'] ?? ''));
        if (!preg_match('/^[a-z0-9-]+$/', $slug) || !is_file($this->themePath($slug))) {
            flash('error', 'Tema bulunamadı.');
            redirect('/admin/temalar');
        }
        $filename = $slug . '.css';
        header('Content-Type: text/css; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('X-Content-Type-Options: nosniff');
        echo (string) file_get_contents($this->themePath($slug));
        exit;
    }

    public function import(): void
    {
        verify_csrf();
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '' || mb_strlen($name, 'UTF-8') > 60) {
            flash('error', 'Tema adı zorunludur ve en fazla 60 karakter olabilir.');
            redirect('/admin/temalar');
        }
        $slug = slugify($name);
        if ($slug === '' || !preg_match('/^[a-z0-9-]+$/', $slug)) {
            flash('error', 'Geçerli bir tema adı girin.');
            redirect('/admin/temalar');
        }
        if (is_file($this->themePath($slug))) {
            flash('error', 'Bu tema zaten var.');
            redirect('/admin/temalar');
        }

        $content = '';
        if (isset($_FILES['theme_file']) && is_array($_FILES['theme_file']) && ($_FILES['theme_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $tmp = (string) $_FILES['theme_file']['tmp_name'];
            $size = (int) ($_FILES['theme_file']['size'] ?? 0);
            if ($size > self::MAX_CSS_BYTES) {
                flash('error', 'Tema dosyası çok büyük (en fazla 100 KB).');
                redirect('/admin/temalar');
            }
            $content = (string) file_get_contents($tmp);
        } else {
            $content = (string) ($_POST['content'] ?? '');
        }

        if (trim($content) === '') {
            flash('error', 'İçe aktarılacak CSS içeriği boş.');
            redirect('/admin/temalar');
        }
        if (strlen($content) > self::MAX_CSS_BYTES) {
            flash('error', 'Tema dosyası çok büyük (en fazla 100 KB).');
            redirect('/admin/temalar');
        }

        $content = $this->applyMeta($content, ['name' => $name]);
        if (file_put_contents($this->themePath($slug), $content) === false) {
            flash('error', 'Tema içe aktarılamadı.');
            redirect('/admin/temalar');
        }
        flash('success', 'Tema içe aktarıldı. Şimdi düzenleyebilirsiniz.');
        redirect('/admin/temalar/duzenle?tema=' . urlencode($slug));
    }

    public function reset(): void
    {
        verify_csrf();
        $slug = trim((string) ($_POST['slug'] ?? ''));
        if (!preg_match('/^[a-z0-9-]+$/', $slug) || $slug === 'default' || !is_file($this->themePath($slug))) {
            flash('error', 'Bu tema sıfırlanamaz.');
            redirect('/admin/temalar');
        }
        $meta = $this->readMeta((string) file_get_contents($this->themePath($slug)), $slug);
        $starter = sprintf(self::STARTER_CSS, $meta['name'] !== '' ? $meta['name'] : ucwords(str_replace('-', ' ', $slug)));
        if (file_put_contents($this->themePath($slug), $starter) === false) {
            flash('error', 'Tema sıfırlanamadı.');
            redirect('/admin/temalar/duzenle?tema=' . urlencode($slug));
        }
        flash('success', 'Tema başlangıç CSS içeriğine sıfırlandı.');
        redirect('/admin/temalar/duzenle?tema=' . urlencode($slug));
    }

    public function customize(): void
    {
        $this->render('admin/themes/customize', [
            'pageTitle' => 'Tema Özelleştir',
        ]);
    }

    public function saveCustomize(): void
    {
        verify_csrf();
        $colorKeys = ['theme_brand', 'theme_brand_dark', 'theme_bg', 'theme_surface', 'theme_ink', 'theme_muted'];
        $values = [];
        foreach ($colorKeys as $key) {
            $value = trim((string) ($_POST[$key] ?? ''));
            if ($value !== '' && !preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
                flash('error', 'Renk değerleri #RRGGBB biçiminde olmalıdır.');
                redirect('/admin/tema-ozellestir');
                return;
            }
            $values[$key] = $value;
        }
        $font = trim((string) ($_POST['theme_font'] ?? 'serif'));
        if (!in_array($font, ['serif', 'sans'], true)) {
            $font = 'serif';
        }
        $values['theme_font'] = $font;
        $radius = trim((string) ($_POST['theme_radius'] ?? '14'));
        if (!preg_match('/^\d{1,2}$/', $radius)) {
            $radius = '14';
        }
        $values['theme_radius'] = $radius;
        Settings::setMany($values);
        flash('success', 'Tema ayarları kaydedildi.');
        redirect('/admin/tema-ozellestir');
    }

    private function themeDir(): string
    {
        return ROOT_PATH . '/public/themes';
    }

    private function themePath(string $slug): string
    {
        return $this->themeDir() . '/' . $slug . '.css';
    }

    /**
     * @return array{name:string,description:string,version:string,author:string,tags:string}
     */
    private function readMeta(string $content, string $slug): array
    {
        $meta = [
            'name' => ucwords(str_replace('-', ' ', $slug)),
            'description' => '',
            'version' => '',
            'author' => '',
            'tags' => '',
        ];
        if (preg_match('/\/\*\s*(.*?)\*\//s', $content, $m) === 1) {
            foreach (preg_split('/\r\n|\r|\n/', $m[1]) ?: [] as $line) {
                if (preg_match('/^\s*([A-Za-z ]+):\s*(.*)$/', $line, $mm) !== 1) {
                    continue;
                }
                $key = strtolower(trim($mm[1]));
                $value = trim($mm[2]);
                if ($key === 'theme name') {
                    $meta['name'] = $value !== '' ? $value : $meta['name'];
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
            $lines[] = 'Theme Name: ' . self::safeMeta((string) $meta['name']);
        }
        if (trim((string) ($meta['description'] ?? '')) !== '') {
            $lines[] = 'Description: ' . self::safeMeta((string) $meta['description']);
        }
        if (trim((string) ($meta['version'] ?? '')) !== '') {
            $lines[] = 'Version: ' . self::safeMeta((string) $meta['version']);
        }
        if (trim((string) ($meta['author'] ?? '')) !== '') {
            $lines[] = 'Author: ' . self::safeMeta((string) $meta['author']);
        }
        $lines[] = '*/';
        $header = implode("\n", $lines) . "\n\n";

        return $header . $css;
    }

    /** CSS yorum bloğundan çıkışı engeller. */
    private static function safeMeta(string $value): string
    {
        $value = str_replace(['*/', '/*', "\r", "\n"], ' ', $value);
        return trim(preg_replace('/[\x00-\x1F\x7F]/', '', $value) ?? $value);
    }
}
