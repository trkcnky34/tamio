<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Category;
use App\Models\PageView;
use App\Models\Post;

final class DashboardController extends AdminController
{
    public function index(): void
    {
        $authorId = \App\Core\Auth::hasRole('editor') ? null : (\App\Core\Auth::user() !== null ? (int) \App\Core\Auth::user()['id'] : null);
        $latest = Post::paginate('post', 1, 5, null, null, null, $authorId)['items'];
        $this->render('admin/dashboard', [
            'pageTitle' => 'Panel',
            'counts' => Post::counts(),
            'latest' => $latest,
            'categoryCount' => count(Category::all()),
            'analytics' => PageView::summary(5),
        ]);
    }
}
