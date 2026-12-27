<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Services\LinkCheckService;

final class LinkCheckAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        Auth::requireRole('editor');
    }

    public function index(): void
    {
        LinkCheckService::enqueueFromContent();
        $this->render('admin/links/index', [
            'pageTitle' => 'Bağlantı Denetimi',
            'results' => LinkCheckService::results(),
        ]);
    }

    public function process(): void
    {
        verify_csrf();
        LinkCheckService::process(25);
        redirect('/admin/baglantilar');
    }
}
