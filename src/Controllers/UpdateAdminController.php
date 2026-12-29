<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\UpdateManager;

final class UpdateAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        Auth::requireRole('admin');
    }

    public function index(): void
    {
        $check = UpdateManager::cachedCheck();
        $this->render('admin/updates/index', [
            'pageTitle' => 'Güncelleme',
            'currentVersion' => UpdateManager::currentVersion(),
            'check' => $check,
            'maintenance' => UpdateManager::isMaintenance(),
        ]);
    }

    public function check(): void
    {
        verify_csrf();
        $result = UpdateManager::checkLatest(true);
        if (!empty($result['ok'])) {
            if (!empty($result['update_available'])) {
                flash('success', 'Yeni sürüm bulundu: ' . (string) $result['latest'] . '. Kurulumu siz başlatırsınız.');
            } else {
                flash('success', 'Tamio güncel: ' . (string) $result['current'] . '.');
            }
        } else {
            flash('error', 'Sürüm denetimi başarısız: ' . (string) ($result['error'] ?? 'bilinmeyen hata'));
        }
        redirect('/admin/guncelleme');
    }

    public function upload(): void
    {
        verify_csrf();
        $file = $_FILES['update_zip'] ?? null;
        if (!is_array($file) || !isset($file['tmp_name'], $file['error'], $file['size'])) {
            flash('error', 'Güncelleme zip dosyası seçilmedi.');
            redirect('/admin/guncelleme');
        }
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            flash('error', 'Zip dosyası yüklenemedi (kod ' . (int) $file['error'] . ').');
            redirect('/admin/guncelleme');
        }
        if ((int) $file['size'] < 22 || (int) $file['size'] > 30 * 1024 * 1024) {
            flash('error', 'Zip dosyası boş veya 30 MB sınırından büyük.');
            redirect('/admin/guncelleme');
        }
        $tmp = (string) $file['tmp_name'];
        if (!is_uploaded_file($tmp)) {
            flash('error', 'Geçersiz yükleme.');
            redirect('/admin/guncelleme');
        }
        $result = UpdateManager::installZip($tmp);
        if (!empty($result['ok'])) {
            flash('success', 'Güncelleme tamamlandı: ' . $result['from'] . ' → ' . $result['to'] . '. Değişen dosya: ' . (int) $result['changed']
                . '. Veritabanı yedeği: ' . $result['backup_db'] . '. Kod yedeği: ' . $result['backup_code'] . '.');
        } else {
            flash('error', 'Güncelleme yapılamadı: ' . (string) $result['error']);
        }
        redirect('/admin/guncelleme');
    }
}
