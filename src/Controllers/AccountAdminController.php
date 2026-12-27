<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Totp;
use App\Models\User;

final class AccountAdminController extends AdminController
{
    public function index(): void
    {
        $this->render('admin/account/index', [
            'pageTitle' => 'Hesabım',
            'user' => Auth::user(),
        ]);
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
        session_regenerate_id(true);
        flash('success', 'Hesap bilgileriniz güncellendi.');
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
        flash('success', '2FA kurulumu başlatıldı. Secret: ' . $secret);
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
        User::updateTotp((int) $user['id'], $secret, true);
        unset($_SESSION['_2fa_setup_secret']);
        flash('success', 'İki faktörlü doğrulama etkinleştirildi.');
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
        flash('success', 'İki faktörlü doğrulama devre dışı bırakıldı.');
        redirect('/admin/hesap');
    }
}
