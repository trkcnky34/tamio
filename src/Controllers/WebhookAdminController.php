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
        ]);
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
