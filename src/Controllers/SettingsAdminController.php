<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Security;
use App\Core\Settings;

final class SettingsAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        \App\Core\Auth::requireRole('admin');
    }

    public function backup(): void
    {
        \App\Core\Auth::requireLogin();
        $dir = ROOT_PATH . '/storage/backups';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $file = $dir . '/tamio-' . date('Y-m-d-His') . '.sqlite';
        $src = (string) config('db_path');
        if (!copy($src, $file)) {
            flash('error', 'Yedek oluşturulamadı.');
            redirect('/admin/ayarlar');
            return;
        }
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($file) . '"');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }

    public function index(): void
    {
        $this->render('admin/settings/index', [
            'pageTitle' => 'Ayarlar',
            'settings' => Settings::all(),
        ]);
    }

    public function update(): void
    {
        verify_csrf();

        $values = [
            'site_title' => trim((string) ($_POST['site_title'] ?? '')),
            'tagline' => trim((string) ($_POST['tagline'] ?? '')),
            'site_description' => trim((string) ($_POST['site_description'] ?? '')),
            'home_seo_title' => trim((string) ($_POST['home_seo_title'] ?? '')),
            'organization_name' => trim((string) ($_POST['organization_name'] ?? '')),
            'contact_email' => trim((string) ($_POST['contact_email'] ?? '')),
            'posts_per_page' => (string) max(1, min(30, (int) ($_POST['posts_per_page'] ?? 9))),
            'footer_text' => trim((string) ($_POST['footer_text'] ?? '')),
            'default_og_image' => trim((string) ($_POST['default_og_image'] ?? '')),
            'social_x' => trim((string) ($_POST['social_x'] ?? '')),
            'social_github' => trim((string) ($_POST['social_github'] ?? '')),
            'social_linkedin' => trim((string) ($_POST['social_linkedin'] ?? '')),
            'social_youtube' => trim((string) ($_POST['social_youtube'] ?? '')),
            'social_instagram' => trim((string) ($_POST['social_instagram'] ?? '')),
            'google_site_verification' => trim((string) ($_POST['google_site_verification'] ?? '')),
            'bing_site_verification' => trim((string) ($_POST['bing_site_verification'] ?? '')),
            'seo_title_template' => trim((string) ($_POST['seo_title_template'] ?? '')),
            'seo_description_template' => trim((string) ($_POST['seo_description_template'] ?? '')),
            'indexnow_key' => trim((string) ($_POST['indexnow_key'] ?? '')),
        ];

        $errors = [];
        if ($values['site_title'] === '' || mb_strlen($values['site_title'], 'UTF-8') > 100) {
            $errors[] = 'Site adı zorunludur ve en fazla 100 karakter olabilir.';
        }
        if (mb_strlen($values['tagline'], 'UTF-8') > 160) {
            $errors[] = 'Slogan en fazla 160 karakter olabilir.';
        }
        if (mb_strlen($values['site_description'], 'UTF-8') > 320) {
            $errors[] = 'Site açıklaması en fazla 320 karakter olabilir.';
        }
        if (mb_strlen($values['home_seo_title'], 'UTF-8') > 120) {
            $errors[] = 'Ana sayfa SEO başlığı en fazla 120 karakter olabilir.';
        }
        if (mb_strlen($values['organization_name'], 'UTF-8') > 100) {
            $errors[] = 'Kurum adı en fazla 100 karakter olabilir.';
        }
        if ($values['contact_email'] !== '' && filter_var($values['contact_email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'İletişim e-postası geçersiz.';
        }
        if (mb_strlen($values['footer_text'], 'UTF-8') > 300) {
            $errors[] = 'Alt bilgi metni en fazla 300 karakter olabilir.';
        }
        if (mb_strlen($values['seo_title_template'], 'UTF-8') > 160) {
            $errors[] = 'SEO başlık şablonu en fazla 160 karakter olabilir.';
        }
        if (mb_strlen($values['seo_description_template'], 'UTF-8') > 320) {
            $errors[] = 'Meta açıklama şablonu en fazla 320 karakter olabilir.';
        }
        if ($values['indexnow_key'] !== '' && preg_match('/^[A-Za-z0-9-]{8,100}$/', $values['indexnow_key']) !== 1) {
            $errors[] = 'IndexNow anahtarı geçersiz.';
        }
        if ($values['default_og_image'] !== '' && !Security::isSafeUrl($values['default_og_image'], ['http', 'https'], true)) {
            $errors[] = 'Varsayılan paylaşım görseli geçersiz.';
        }
        foreach (['social_x', 'social_github', 'social_linkedin', 'social_youtube', 'social_instagram'] as $key) {
            if ($values[$key] !== '' && !Security::isSafeUrl($values[$key], ['http', 'https'])) {
                $errors[] = 'Sosyal medya adresleri http:// veya https:// ile başlamalı.';
                break;
            }
        }
        foreach (['google_site_verification', 'bing_site_verification'] as $key) {
            if ($values[$key] !== '' && preg_match('/^[A-Za-z0-9_-]{4,100}$/', $values[$key]) !== 1) {
                $errors[] = 'Site doğrulama kodları yalnızca harf, rakam, tire ve alt çizgi içerebilir.';
                break;
            }
        }

        if ($errors !== []) {
            foreach ($errors as $error) {
                flash('error', $error);
            }
            redirect('/admin/ayarlar');
        }

        foreach ($values as $key => $value) {
            Settings::set($key, $value);
        }
        flash('success', 'Ayarlar kaydedildi.');
        redirect('/admin/ayarlar');
    }
}
