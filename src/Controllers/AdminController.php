<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;

abstract class AdminController
{
    public function __construct()
    {
        Auth::requireLogin();
    }

    protected function render(string $template, array $data = []): void
    {
        view($template, $data, 'layouts/admin');
    }
}
