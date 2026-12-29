<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Mailer;
use App\Core\Security;
use App\Core\Settings;

final class SettingsAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        \App\Core\Auth::requireRole('admin');
    }

    public function index(): void
    {
        $user = Auth::user();
        $this->render('admin/settings/index', [
            'pageTitle' => 'Ayarlar',
            'settings' => Settings::all(),
            'smtpErrors' => Mailer::recentErrors(5),
            'testRecipient' => trim(setting('contact_email', '')) !== '' ? setting('contact_email', '') : (string) ($user['email'] ?? ''),
        ]);
    }

    public function sendTestMail(): void
    {
        verify_csrf();
        $to = trim((string) ($_POST['test_email'] ?? ''));
        if ($to === '') {
            $to = trim(setting('contact_email', ''));
        }
        if ($to === '') {
            $user = Auth::user();
            $to = (string) ($user['email'] ?? '');
        }
        $result = Mailer::sendTest($to);
        if ($result['ok']) {
            flash('success', 'Test e-postası gönderildi: ' . $to);
        } else {
            flash('error', 'Test e-postası gönderilemedi: ' . $result['error']);
        }
        redirect('/admin/ayarlar#eposta');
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
            'smtp_host' => trim((string) ($_POST['smtp_host'] ?? '')),
            'smtp_port' => trim((string) ($_POST['smtp_port'] ?? '587')),
            'smtp_encryption' => trim((string) ($_POST['smtp_encryption'] ?? 'tls')),
            'smtp_user' => trim((string) ($_POST['smtp_user'] ?? '')),
            'smtp_from_email' => trim((string) ($_POST['smtp_from_email'] ?? '')),
            'smtp_from_name' => trim((string) ($_POST['smtp_from_name'] ?? '')),
        ];
        $smtpPassword = (string) ($_POST['smtp_password'] ?? '');
        if ($smtpPassword !== '') {
            $values['smtp_password'] = $smtpPassword;
        } elseif (!empty($_POST['smtp_password_clear'])) {
            $values['smtp_password'] = '';
        }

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
        if ($values['smtp_host'] !== '' && strlen($values['smtp_host']) > 190) {
            $errors[] = 'SMTP sunucusu en fazla 190 karakter olabilir.';
        }
        if ($values['smtp_host'] !== '' && preg_match('/^[A-Za-z0-9._:-]+$/', $values['smtp_host']) !== 1 && filter_var(trim($values['smtp_host'], '[]'), FILTER_VALIDATE_IP) === false) {
            $errors[] = 'SMTP sunucusu geçerli bir alan adı veya IP adresi olmalı.';
        }
        if (preg_match('/^\d{1,5}$/', $values['smtp_port']) !== 1 || (int) $values['smtp_port'] < 1 || (int) $values['smtp_port'] > 65535) {
            $errors[] = 'SMTP portu 1 ile 65535 arasında olmalı.';
        }
        if (!in_array($values['smtp_encryption'], ['tls', 'ssl', 'none'], true)) {
            $errors[] = 'SMTP şifreleme türü geçersiz.';
        }
        if (mb_strlen($values['smtp_user'], 'UTF-8') > 190 || preg_match('/[\r\n\0]/', $values['smtp_user']) === 1) {
            $errors[] = 'SMTP kullanıcı adı geçersiz.';
        }
        if ($smtpPassword !== '' && (strlen($smtpPassword) > 500 || preg_match('/[\r\n\0]/', $smtpPassword) === 1)) {
            $errors[] = 'SMTP şifresi geçersiz.';
        }
        if ($values['smtp_from_email'] !== '' && filter_var($values['smtp_from_email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Gönderen e-posta adresi geçersiz.';
        }
        if (mb_strlen($values['smtp_from_name'], 'UTF-8') > 100 || preg_match('/[\r\n\0]/', $values['smtp_from_name']) === 1) {
            $errors[] = 'Gönderen adı en fazla 100 karakter olabilir.';
        }

        if ($errors !== []) {
            foreach ($errors as $error) {
                flash('error', $error);
            }
            redirect('/admin/ayarlar');
        }

        Settings::setMany($values);
        flash('success', 'Ayarlar kaydedildi.');
        redirect('/admin/ayarlar');
    }
}
