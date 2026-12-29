<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Security;
use App\Models\Menu;

final class MenuAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        Auth::requireRole('admin');
    }

    public function index(): void
    {
        $this->render('admin/menus/index', [
            'pageTitle' => 'Menü yönetimi',
            'items' => Menu::items('primary'),
        ]);
    }

    public function store(): void
    {
        verify_csrf();
        $label = trim((string) ($_POST['label'] ?? ''));
        $url = trim((string) ($_POST['url'] ?? ''));
        if ($label === '' || $url === '') {
            flash('error', 'Etiket ve adres zorunludur.');
            redirect('/admin/menuler');
        }
        if (!Security::isSafeUrl($url, ['http', 'https'], true)) {
            flash('error', 'Geçersiz menü adresi.');
            redirect('/admin/menuler');
        }
        Menu::create('primary', $label, $url);
        flash('success', 'Menü öğesi eklendi.');
        redirect('/admin/menuler');
    }

    public function delete(string $id): void
    {
        verify_csrf();
        Menu::delete((int) $id);
        flash('success', 'Menü öğesi silindi.');
        redirect('/admin/menuler');
    }
}
