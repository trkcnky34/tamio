<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\AuditLog;
use App\Models\User;

final class UserAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        Auth::requireRole('admin');
    }

    public function index(): void
    {
        $users = User::all();
        $this->render('admin/users/index', [
            'pageTitle' => 'Kullanıcılar ve Roller',
            'users' => $users,
        ]);
    }

    public function create(): void
    {
        verify_csrf();
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $role = (string) ($_POST['role'] ?? 'author');
        if (!in_array($role, ['author', 'editor', 'admin'], true)) {
            $role = 'author';
        }
        if ($username === '' || $email === '' || strlen($password) < 8 || mb_strlen($username, 'UTF-8') > 60 || strlen($email) > 190) {
            flash('error', 'Kullanıcı adı (en fazla 60), e-posta (en fazla 190) ve en az 8 karakterlik şifre zorunludur.');
            redirect('/admin/kullanicilar');
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            flash('error', 'E-posta adresi geçersiz.');
            redirect('/admin/kullanicilar');
        }
        if (User::findByUsername($username) !== null) {
            flash('error', 'Bu kullanıcı adı zaten kullanılıyor.');
            redirect('/admin/kullanicilar');
        }
        if (User::findByEmail($email) !== null) {
            flash('error', 'Bu e-posta adresi zaten kullanılıyor.');
            redirect('/admin/kullanicilar');
        }
        $id = User::create($username, $email, $password, $role);
        AuditLog::record('user.create', 'user', $id, $username . ' (' . $role . ')');
        flash('success', 'Kullanıcı oluşturuldu.');
        redirect('/admin/kullanicilar');
    }

    public function updateRole(): void
    {
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $role = (string) ($_POST['role'] ?? 'author');
        if (!in_array($role, ['author', 'editor', 'admin'], true)) {
            $role = 'author';
        }
        $user = User::find($id);
        if ($user === null) {
            flash('error', 'Kullanıcı bulunamadı.');
            redirect('/admin/kullanicilar');
        }
        $current = Auth::user();
        if ($current !== null && (int) $current['id'] === $id) {
            flash('error', 'Kendi rolünüzü değiştiremezsiniz.');
            redirect('/admin/kullanicilar');
        }
        if ((string) $user['role'] === 'admin' && $role !== 'admin' && User::countActiveAdmins() <= 1) {
            flash('error', 'Son yöneticinin rolü düşürülemez.');
            redirect('/admin/kullanicilar');
        }
        User::updateRole($id, $role);
        AuditLog::record('user.role', 'user', $id, (string) $user['username'] . ' -> ' . $role);
        flash('success', 'Rol güncellendi.');
        redirect('/admin/kullanicilar');
    }

    public function suspend(): void
    {
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $user = User::find($id);
        if ($user === null) {
            flash('error', 'Kullanıcı bulunamadı.');
            redirect('/admin/kullanicilar');
        }
        $current = Auth::user();
        if ($current !== null && (int) $current['id'] === $id) {
            flash('error', 'Kendi hesabınızı askıya alamazsınız.');
            redirect('/admin/kullanicilar');
        }
        if ((string) $user['role'] === 'admin' && User::countActiveAdmins() <= 1) {
            flash('error', 'Son yönetici askıya alınamaz.');
            redirect('/admin/kullanicilar');
        }
        User::suspend($id);
        AuditLog::record('user.suspend', 'user', $id, (string) $user['username']);
        flash('success', 'Kullanıcı askıya alındı ve oturumları kapatıldı.');
        redirect('/admin/kullanicilar');
    }

    public function activate(): void
    {
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $user = User::find($id);
        if ($user === null) {
            flash('error', 'Kullanıcı bulunamadı.');
            redirect('/admin/kullanicilar');
        }
        User::activate($id);
        AuditLog::record('user.activate', 'user', $id, (string) $user['username']);
        flash('success', 'Kullanıcının askısı kaldırıldı.');
        redirect('/admin/kullanicilar');
    }

    public function destroy(): void
    {
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $transferToId = (int) ($_POST['transfer_to'] ?? 0);
        $user = User::find($id);
        if ($user === null) {
            flash('error', 'Kullanıcı bulunamadı.');
            redirect('/admin/kullanicilar');
        }
        $current = Auth::user();
        if ($current !== null && (int) $current['id'] === $id) {
            flash('error', 'Kendi hesabınızı silemezsiniz.');
            redirect('/admin/kullanicilar');
        }
        if ((string) $user['role'] === 'admin' && User::countActiveAdmins() <= 1) {
            flash('error', 'Son yönetici silinemez.');
            redirect('/admin/kullanicilar');
        }
        $target = $transferToId > 0 && $transferToId !== $id ? User::find($transferToId) : null;
        if ($target === null || User::isSuspended($target)) {
            flash('error', 'Silmeden önce yazıların devredileceği başka ve askıda olmayan bir kullanıcı seçin.');
            redirect('/admin/kullanicilar');
        }
        $postCount = 0;
        try {
            $pdo = \App\Core\Database::pdo();
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM posts WHERE author_id = :id');
            $stmt->execute([':id' => $id]);
            $postCount = (int) $stmt->fetchColumn();
        } catch (\Throwable $ignore) {
            $postCount = 0;
        }
        User::deleteWithTransfer($id, $transferToId);
        \App\Core\PageCache::clearAll();
        AuditLog::record('user.delete', 'user', $id, (string) $user['username'] . '; ' . $postCount . ' içerik -> ' . (string) $target['username']);
        flash('success', 'Kullanıcı silindi; ' . $postCount . ' içerik ' . (string) $target['username'] . ' kullanıcısına devredildi.');
        redirect('/admin/kullanicilar');
    }

    public function sendReset(): void
    {
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $user = User::find($id);
        if ($user === null) {
            flash('error', 'Kullanıcı bulunamadı.');
            redirect('/admin/kullanicilar');
        }
        $email = trim((string) $user['email']);
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            flash('error', 'Kullanıcının e-posta adresi geçersiz.');
            redirect('/admin/kullanicilar');
        }
        $token = bin2hex(random_bytes(32));
        User::setResetToken($id, $token, gmdate('Y-m-d H:i:s', time() + 3600));
        $link = url('/admin/sifre-yeni?token=' . $token);
        $sent = \App\Core\Mailer::send($email, 'Şifre sıfırlama', "Şifrenizi sıfırlamak için: {$link}");
        AuditLog::record('user.reset_link', 'user', $id, (string) $user['username']);
        flash($sent ? 'success' : 'warning', $sent
            ? 'Sıfırlama bağlantısı ' . $email . ' adresine gönderildi.'
            : 'Sıfırlama bağlantısı oluşturuldu ama e-posta gönderilemedi. E-posta ayarlarını kontrol edin.');
        redirect('/admin/kullanicilar');
    }

    public function closeSessions(): void
    {
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $user = User::find($id);
        if ($user === null) {
            flash('error', 'Kullanıcı bulunamadı.');
            redirect('/admin/kullanicilar');
        }
        User::invalidateSessions($id);
        AuditLog::record('user.close_sessions', 'user', $id, (string) $user['username']);
        $current = Auth::user();
        if ($current !== null && (int) $current['id'] === $id) {
            Auth::logout();
            flash('success', 'Tüm oturumlar kapatıldı. Yeniden giriş yapın.');
            redirect('/admin/login');
        }
        flash('success', 'Kullanıcının tüm oturumları kapatıldı.');
        redirect('/admin/kullanicilar');
    }
}
