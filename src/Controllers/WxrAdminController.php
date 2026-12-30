<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Services\WxrImporter;

final class WxrAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        Auth::requireRole('admin');
    }

    public function preview(): void
    {
        verify_csrf();
        $file = $_FILES['wxr_file'] ?? null;
        if (!is_array($file) || !isset($file['tmp_name'], $file['error'], $file['size'], $file['name'])) {
            flash('error', 'WXR dosyası seçilmedi.');
            redirect('/admin/icerik');
        }
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            flash('error', 'WXR dosyası yüklenemedi (kod ' . (int) $file['error'] . ').');
            redirect('/admin/icerik');
        }
        if ((int) $file['size'] <= 0 || (int) $file['size'] > WxrImporter::MAX_BYTES) {
            flash('error', 'WXR dosyası boş veya 10 MB sınırından büyük.');
            redirect('/admin/icerik');
        }
        $tmp = (string) $file['tmp_name'];
        if (!is_uploaded_file($tmp)) {
            flash('error', 'Geçersiz dosya yüklemesi.');
            redirect('/admin/icerik');
        }
        $result = WxrImporter::createFromFile($tmp, (string) $file['name']);
        if (empty($result['ok']) || !isset($result['state']['id'])) {
            flash('error', (string) ($result['error'] ?? 'WXR dosyası hazırlanamadı.'));
            redirect('/admin/icerik');
        }
        $token = (string) $result['state']['id'];
        $_SESSION['wxr_job'] = $token;
        flash('success', 'WXR dosyası incelendi. Aşağıdaki önizlemeyi onaylayınca parça parça içe aktarılır.');
        redirect('/admin/icerik/wxr?job=' . $token);
    }

    public function status(): void
    {
        $token = trim((string) ($_GET['job'] ?? ($_SESSION['wxr_job'] ?? '')));
        $state = $token !== '' ? WxrImporter::loadState($token) : null;
        if ($state === null) {
            flash('error', 'Aktarım işi bulunamadı veya süresi doldu.');
            redirect('/admin/icerik');
        }
        $_SESSION['wxr_job'] = $token;
        $this->render('admin/content/wxr', [
            'pageTitle' => 'WordPress (WXR) aktarımı',
            'job' => $state,
        ]);
    }

    public function process(): void
    {
        verify_csrf();
        $wantsJson = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
            || (string) ($_POST['format'] ?? '') === 'json';
        $token = trim((string) ($_POST['job'] ?? ''));
        $state = $token !== '' ? WxrImporter::loadState($token) : null;
        if ($state === null) {
            if ($wantsJson) {
                $this->json(['ok' => false, 'error' => 'Aktarım işi bulunamadı.'], 404);
                return;
            }
            flash('error', 'Aktarım işi bulunamadı.');
            redirect('/admin/icerik');
        }
        $result = WxrImporter::processChunk($token);
        if (empty($result['ok']) || !isset($result['state'])) {
            $error = (string) ($result['error'] ?? 'Aktarım parçası işlenemedi.');
            if ($wantsJson) {
                $this->json(['ok' => false, 'error' => $error, 'state' => WxrImporter::loadState($token)], 200);
                return;
            }
            flash('error', $error);
            redirect('/admin/icerik/wxr?job=' . $token);
        }
        $updated = $result['state'];
        if ($wantsJson) {
            $this->json(['ok' => true, 'state' => $updated]);
            return;
        }
        if (($updated['stage'] ?? '') === 'done') {
            flash('success', 'WXR aktarımı tamamlandı: ' . (int) ($updated['created'] ?? 0) . ' içerik oluşturuldu, '
                . (int) ($updated['skipped'] ?? 0) . ' mevcut kayıt atlandı.');
        } else {
            flash('success', 'Parça işlendi: ' . (int) ($updated['processed'] ?? 0) . ' / ' . (int) ($updated['total'] ?? 0) . '.');
        }
        redirect('/admin/icerik/wxr?job=' . $token);
    }

    /** @param array<string, mixed> $data */
    private function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    }

    public function cancel(): void
    {
        verify_csrf();
        $token = trim((string) ($_POST['job'] ?? ''));
        if ($token !== '' && WxrImporter::cancelJob($token)) {
            unset($_SESSION['wxr_job']);
            flash('success', 'WXR aktarım işi iptal edildi; içe aktarılmış kayıtlar korunur.');
        } else {
            flash('error', 'Aktarım işi bulunamadı.');
        }
        redirect('/admin/icerik');
    }
}
