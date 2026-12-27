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
        if ($username === '' || $email === '' || strlen($password) < 8) {
            flash('error', 'Kullanıcı adı, e-posta ve en az 8 karakterlik şifre zorunludur.');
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
        User::updateRole($id, $role);
        AuditLog::record('user.role', 'user', $id, (string) $user['username'] . ' -> ' . $role);
        flash('success', 'Rol güncellendi.');
        redirect('/admin/kullanicilar');
    }
}
