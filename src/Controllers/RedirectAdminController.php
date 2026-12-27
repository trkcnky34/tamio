<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Redirect;

final class RedirectAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        \App\Core\Auth::requireRole('admin');
    }

    public function index(): void
    {
        $this->render('admin/redirects/index', [
            'pageTitle' => 'Yönlendirmeler',
            'redirects' => Redirect::all(),
        ]);
    }

    public function store(): void
    {
        verify_csrf();
        $old = trim((string) ($_POST['old_path'] ?? ''));
        $new = trim((string) ($_POST['new_path'] ?? ''));
        if ($old === '' || $new === '') {
            flash('error', 'Eski ve yeni adres zorunludur.');
            redirect('/admin/yonlendirmeler');
        }
        if (!str_starts_with($old, '/')) {
            $old = '/' . $old;
        }
        Redirect::create($old, $new);
        flash('success', 'Yönlendirme kaydedildi.');
        redirect('/admin/yonlendirmeler');
    }

    public function destroy(string $id): void
    {
        verify_csrf();
        Redirect::delete((int) $id);
        flash('success', 'Yönlendirme silindi.');
        redirect('/admin/yonlendirmeler');
    }
}
