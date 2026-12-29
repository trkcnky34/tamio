<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Plugin;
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
            'warnings' => PluginManager::warnings(),
        ]);
    }

    public function activate(): void
    {
        verify_csrf();
        $slug = trim((string) ($_POST['slug'] ?? ''));
        if (preg_match('/^[a-z0-9][a-z0-9-]*$/', $slug) !== 1 || !is_dir(PluginManager::baseDir() . '/' . $slug)) {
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
        if (preg_match('/^[a-z0-9][a-z0-9-]*$/', $slug) !== 1) {
            redirect('/admin/eklentiler');
        }
        PluginManager::deactivate($slug);
        flash('success', 'Eklenti devre dışı bırakıldı.');
        redirect('/admin/eklentiler');
    }

    public function dismissWarning(): void
    {
        verify_csrf();
        $slug = trim((string) ($_POST['slug'] ?? ''));
        if (preg_match('/^[a-z0-9][a-z0-9-]*$/', $slug) === 1) {
            PluginManager::dismissWarning($slug);
            flash('success', 'Eklenti uyarısı kapatıldı.');
        }
        redirect('/admin/eklentiler');
    }

    public function settings(): void
    {
        $this->render('admin/plugins/settings', [
            'pageTitle' => 'Eklenti ayarları',
        ]);
    }

    public function saveSettings(): void
    {
        verify_csrf();
        Plugin::doAction('plugin_settings_save', $_POST);
        flash('success', 'Eklenti ayarları kaydedildi.');
        redirect('/admin/eklentiler/ayarlar');
    }
}
