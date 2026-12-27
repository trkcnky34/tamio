<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Models\Webhook;

final class WebhookAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        Auth::requireRole('admin');
    }

    public function index(): void
    {
        $this->render('admin/webhooks/index', [
            'pageTitle' => 'Web Kancaları',
            'hooks' => Webhook::all(),
            'queue' => Webhook::queue(),
        ]);
    }

    public function process(): void
    {
        verify_csrf();
        $result = Webhook::processQueue();
        flash('success', 'Kuyruk işlendi: ' . $result['processed'] . ' deneme, ' . $result['sent'] . ' başarılı, ' . $result['failed'] . ' başarısız.');
        redirect('/admin/webhooks');
    }

    public function test(): void
    {
        verify_csrf();
        \App\Models\Webhook::dispatch('test.ping', ['message' => 'Tamio test']);
        $result = \App\Models\Webhook::processQueue();
        flash('success', 'Test gönderildi: ' . $result['sent'] . ' başarılı, ' . $result['failed'] . ' başarısız.');
        redirect('/admin/webhooks');
    }

    public function retry(): void
    {
        verify_csrf();
        $ok = Webhook::retry((int) ($_POST['id'] ?? 0));
        flash($ok ? 'success' : 'error', $ok ? 'Webhook yeniden denemek için kuyruğa alındı.' : 'Yeniden denenecek başarısız kayıt bulunamadı.');
        redirect('/admin/webhooks');
    }

    public function store(): void
    {
        verify_csrf();
        $url = trim((string) ($_POST['url'] ?? ''));
        $event = trim((string) ($_POST['event'] ?? ''));
        $secret = trim((string) ($_POST['secret'] ?? ''));
        if (\App\Core\Security::isSafeExternalUrl($url) && $event !== '') {
            Webhook::create($url, $event, $secret);
            flash('success', 'Webhook eklendi.');
        } else {
            flash('error', 'Geçersiz URL.');
        }
        redirect('/admin/webhooks');
    }

    public function delete(): void
    {
        verify_csrf();
        Webhook::delete((int) ($_POST['id'] ?? 0));
        flash('success', 'Webhook silindi.');
        redirect('/admin/webhooks');
    }
}
