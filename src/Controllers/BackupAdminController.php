<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\BackupManager;

final class BackupAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        Auth::requireRole('admin');
    }

    public function index(): void
    {
        $this->render('admin/backups/index', [
            'pageTitle' => 'Yedekler',
            'backups' => BackupManager::all(),
        ]);
    }

    public function create(): void
    {
        verify_csrf();
        $backup = BackupManager::create('manual');
        if ($backup === null) {
            flash('error', 'Yedek oluşturulamadı veya doğrulamadan geçmedi.');
        } else {
            flash('success', 'Doğrulanmış yedek oluşturuldu: ' . $backup['file']);
        }
        redirect('/admin/yedekler');
    }

    public function restore(): void
    {
        verify_csrf();
        if (($_POST['confirm'] ?? '') !== '1') {
            flash('error', 'Geri yükleme için onay kutusunu işaretleyin.');
            redirect('/admin/yedekler');
            return;
        }
        $name = trim((string) ($_POST['file'] ?? ''));
        if (BackupManager::restore($name)) {
            flash('success', 'Veritabanı geri yüklendi. Oturum güvenliği için yeniden giriş yapın.');
            Auth::logout();
            redirect('/admin/login');
        }
        flash('error', 'Yedek geçersiz veya geri yükleme başarısız oldu. Mevcut veritabanı korunmaya çalışıldı.');
        redirect('/admin/yedekler');
    }

    public function download(): void
    {
        $name = (string) ($_GET['file'] ?? '');
        $path = BackupManager::path($name);
        if ($path === null || !BackupManager::verify($name)) {
            http_response_code(404);
            echo 'Backup not found or invalid.';
            return;
        }
        header('Content-Type: application/vnd.sqlite3');
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }
}
