<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuditLog;
use App\Core\Auth;

final class AuditAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        Auth::requireRole('admin');
    }

    public function index(): void
    {
        $this->render('admin/audit/index', [
            'pageTitle' => 'Denetim Günlüğü',
            'entries' => AuditLog::recent(200),
        ]);
    }
}
