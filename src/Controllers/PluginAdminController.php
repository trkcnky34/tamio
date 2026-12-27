<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\PluginManager;

final class PluginAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        \App\Core\Auth::requireRole('admin');
    }

    public function index(): void
    {
        $this->render('admin/plugins/index', [
            'pageTitle' => 'Eklentiler',
            'plugins' => PluginManager::all(),
        ]);
    }

    public function activate(): void
    {
        verify_csrf();
        $slug = trim((string) ($_POST['slug'] ?? ''));
        if ($slug === '' || !is_dir(PluginManager::baseDir() . '/' . $slug)) {
            flash('error', 'Eklenti bulunamadı.');
            redirect('/admin/eklentiler');
        }
        PluginManager::activate($slug);
        flash('success', 'Eklenti etkinleştirildi.');
        redirect('/admin/eklentiler');
    }

    public function deactivate(): void
    {
        verify_csrf();
        $slug = trim((string) ($_POST['slug'] ?? ''));
        PluginManager::deactivate($slug);
        flash('success', 'Eklenti devre dışı bırakıldı.');
        redirect('/admin/eklentiler');
    }
}