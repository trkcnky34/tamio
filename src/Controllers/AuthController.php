<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\RateLimiter;

final class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('/admin');
        }
        view('admin/login', [
            'pageTitle' => 'Giriş',
            'locked' => Auth::lockedSeconds(),
        ], 'layouts/auth');
    }

    public function login(): void
    {
        verify_csrf();

        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        if (!RateLimiter::attempt('login', $ip, 10, 600)) {
            flash('error', 'Çok fazla deneme. Lütfen birkaç dakika sonra tekrar deneyin.');
            redirect('/admin/login');
        }

        if (Auth::lockedSeconds() > 0) {
            flash('error', 'Çok fazla hatalı deneme. Lütfen birkaç dakika sonra tekrar deneyin.');
            redirect('/admin/login');
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '' || mb_strlen($username) > 60 || strlen($password) > 200) {
            flash('error', 'Kullanıcı adı ve şifre zorunludur.');
            redirect('/admin/login');
        }

        if (!Auth::attempt($username, $password)) {
            flash('error', 'Kullanıcı adı veya şifre hatalı.');
            redirect('/admin/login');
        }

        if (Auth::pending2fa()) {
            redirect('/admin/login/2fa');
        }

        flash('success', 'Hoş geldiniz.');
        redirect('/admin');
    }

    public function show2fa(): void
    {
        if (!Auth::pending2fa()) {
            redirect('/admin/login');
        }
        view('admin/login-2fa', ['pageTitle' => 'İki Faktörlü Doğrulama'], 'layouts/auth');
    }

    public function verify2fa(): void
    {
        verify_csrf();
        if (!Auth::pending2fa()) {
            redirect('/admin/login');
        }
        $code = trim((string) ($_POST['code'] ?? ''));
        if (!Auth::verify2fa($code)) {
            flash('error', 'Doğrulama kodu hatalı.');
            redirect('/admin/login/2fa');
        }
        flash('success', 'Hoş geldiniz.');
        redirect('/admin');
    }

    public function showForgot(): void
    {
        view('admin/forgot-password', ['pageTitle' => 'Şifre sıfırlama'], 'layouts/auth');
    }

    public function sendReset(): void
    {
        verify_csrf();
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        if (!RateLimiter::attempt('password_reset', $ip, 3, 600)) {
            flash('error', 'Çok fazla sıfırlama isteği. Lütfen birkaç dakika sonra tekrar deneyin.');
            redirect('/admin/sifre-sifirla');
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            flash('success', 'Eğer e-posta kayıtlıysa, sıfırlama bağlantısı gönderildi.');
            redirect('/admin/sifre-sifirla');
        }
        $user = null;
        // find by email
        $users = \App\Models\User::all();
        foreach ($users as $u) {
            $full = \App\Models\User::find((int) $u['id']);
            if ($full !== null && hash_equals((string) $full['email'], $email)) {
                $user = $full;
                break;
            }
        }
        if ($user !== null) {
            $token = bin2hex(random_bytes(32));
            \App\Models\User::setResetToken((int) $user['id'], $token, date('Y-m-d H:i:s', time() + 3600));
            $link = url('/admin/sifre-yeni?token=' . $token);
            $from = trim(setting('contact_email', 'noreply@example.com'));
            if (filter_var($from, FILTER_VALIDATE_EMAIL) === false) {
                $from = 'noreply@example.com';
            }
            @mail($email, 'Şifre sıfırlama', "Şifrenizi sıfırlamak için: {$link}", 'From: ' . $from);
        }
        flash('success', 'Eğer e-posta kayıtlıysa, sıfırlama bağlantısı gönderildi.');
        redirect('/admin/sifre-sifirla');
    }

    public function showReset(): void
    {
        $token = (string) ($_GET['token'] ?? '');
        view('admin/reset-password', ['pageTitle' => 'Yeni şifre', 'token' => $token], 'layouts/auth');
    }

    public function resetPassword(): void
    {
        verify_csrf();
        $token = (string) ($_POST['token'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $user = \App\Models\User::findByResetToken($token);
        if ($user === null || strlen($password) < 8) {
            flash('error', 'Geçersiz veya süresi dolmuş bağlantı.');
            redirect('/admin/sifre-sifirla');
        }
        \App\Models\User::updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        \App\Models\User::clearResetToken((int) $user['id']);
        flash('success', 'Şifreniz güncellendi. Giriş yapabilirsiniz.');
        redirect('/admin/login');
    }

    public function logout(): void
    {
        verify_csrf();
        Auth::logout();
        flash('success', 'Çıkış yapıldı.');
        redirect('/admin/login');
    }
}
