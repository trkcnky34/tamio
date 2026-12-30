<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Security;
use App\Core\Totp;
use App\Models\User;

final class AccountAdminController extends AdminController
{
    public function index(): void
    {
        $backupCodes = $_SESSION['_2fa_backup_codes'] ?? [];
        $this->render('admin/account/index', [
            'pageTitle' => 'Hesabım',
            'user' => Auth::user(),
            'backupCodes' => is_array($backupCodes) ? $backupCodes : [],
        ]);
        unset($_SESSION['_2fa_backup_codes']);
    }

    public function update(): void
    {
        verify_csrf();
        $user = Auth::user();
        if ($user === null) {
            redirect('/admin/login');
        }

        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $email = trim((string) ($_POST['email'] ?? ''));

        if (!password_verify($current, (string) $user['password_hash'])) {
            flash('error', 'Mevcut şifre hatalı.');
            redirect('/admin/hesap');
        }
        if (strlen($new) < 8 || strlen($new) > 200) {
            flash('error', 'Yeni şifre en az 8 karakter olmalı.');
            redirect('/admin/hesap');
        }
        if ($new !== $confirm) {
            flash('error', 'Yeni şifreler eşleşmiyor.');
            redirect('/admin/hesap');
        }

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            flash('error', 'E-posta adresi geçersiz.');
            redirect('/admin/hesap');
        }
        if ($email !== '' && $email !== (string) $user['email']) {
            User::updateEmail((int) $user['id'], $email);
        }
        User::updatePassword((int) $user['id'], password_hash($new, PASSWORD_DEFAULT));
        User::clearResetToken((int) $user['id']);
        $fresh = User::find((int) $user['id']);
        $_SESSION['auth_version'] = (int) ($fresh['session_version'] ?? 0);
        $_SESSION['_last_activity'] = time();
        session_regenerate_id(true);
        flash('success', 'Hesap bilgileriniz güncellendi.');
        redirect('/admin/hesap');
    }

    public function updateProfile(): void
    {
        verify_csrf();
        $user = Auth::user();
        if ($user === null) {
            redirect('/admin/login');
        }
        $displayName = trim(strip_tags((string) ($_POST['display_name'] ?? '')));
        if (mb_strlen($displayName, 'UTF-8') > 100) {
            $displayName = mb_substr($displayName, 0, 100, 'UTF-8');
        }
        $bio = trim(strip_tags((string) ($_POST['bio'] ?? '')));
        if (mb_strlen($bio, 'UTF-8') > 500) {
            $bio = mb_substr($bio, 0, 500, 'UTF-8');
        }
        $avatar = trim((string) ($_POST['avatar'] ?? ''));
        if ($avatar !== '' && strlen($avatar) <= 500) {
            $decodedAvatar = rawurldecode($avatar);
            $isLocal = str_starts_with($avatar, '/uploads/') && !str_starts_with($avatar, '//') && !str_contains($decodedAvatar, '..') && !str_contains($decodedAvatar, '\\') && !str_contains($decodedAvatar, "\0");
            if (!$isLocal && !Security::isSafeUrl($avatar, ['http', 'https'])) {
                flash('error', 'Fotoğraf adresi geçersiz. /uploads/... veya https:// adresi kullanın.');
                redirect('/admin/hesap');
            }
        } else {
            $avatar = '';
        }
        $platforms = ['website', 'x', 'github', 'linkedin', 'instagram', 'youtube'];
        $links = [];
        foreach ($platforms as $platform) {
            $url = trim((string) ($_POST['social_' . $platform] ?? ''));
            if ($url === '') {
                continue;
            }
            if (strlen($url) > 300 || !Security::isSafeUrl($url, ['http', 'https'])) {
                flash('error', 'Sosyal bağlantı geçersiz: yalnızca http/https adresi girin.');
                redirect('/admin/hesap');
            }
            $links[$platform] = $url;
        }
        User::updateProfile((int) $user['id'], $displayName, $avatar, $bio, json_encode($links, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        flash('success', 'Profil bilgileri güncellendi.');
        redirect('/admin/hesap');
    }

    public function start2fa(): void
    {
        verify_csrf();
        $user = Auth::user();
        if ($user === null) {
            redirect('/admin/login');
        }
        $secret = Totp::generateSecret();
        $_SESSION['_2fa_setup_secret'] = $secret;
        flash('success', '2FA kurulumu başlatıldı. Secret ve yedek kodlar sayfada gösterilecek.');
        redirect('/admin/hesap');
    }

    public function enable2fa(): void
    {
        verify_csrf();
        $user = Auth::user();
        if ($user === null) {
            redirect('/admin/login');
        }
        $secret = (string) ($_SESSION['_2fa_setup_secret'] ?? '');
        $code = trim((string) ($_POST['code'] ?? ''));
        if ($secret === '' || !Totp::verify($secret, $code)) {
            flash('error', 'Doğrulama kodu hatalı.');
            redirect('/admin/hesap');
        }
        $backupCodes = [];
        for ($i = 0; $i < 8; $i++) {
            $backupCodes[] = strtoupper(bin2hex(random_bytes(4)));
        }
        $hashed = array_map(static fn (string $c): string => password_hash($c, PASSWORD_DEFAULT), $backupCodes);
        User::updateTotp((int) $user['id'], $secret, true, json_encode($hashed));
        unset($_SESSION['_2fa_setup_secret']);
        $_SESSION['_2fa_backup_codes'] = $backupCodes;
        flash('success', 'İki faktörlü doğrulama etkinleştirildi. Yedek kodları kaydedin.');
        redirect('/admin/hesap');
    }

    public function disable2fa(): void
    {
        verify_csrf();
        $user = Auth::user();
        if ($user === null) {
            redirect('/admin/login');
        }
        $current = (string) ($_POST['current_password'] ?? '');
        if (!password_verify($current, (string) $user['password_hash'])) {
            flash('error', 'Mevcut şifre hatalı.');
            redirect('/admin/hesap');
        }
        User::updateTotp((int) $user['id'], null, false);
        User::clearBackupCodes((int) $user['id']);
        flash('success', 'İki faktörlü doğrulama devre dışı bırakıldı.');
        redirect('/admin/hesap');
    }
}
