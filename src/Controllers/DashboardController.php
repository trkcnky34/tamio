<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Models\Comment;
use App\Models\PageView;
use App\Models\Post;

final class DashboardController extends AdminController
{
    public function index(): void
    {
        $isEditor = Auth::hasRole('editor');
        $user = Auth::user();
        $authorId = $isEditor ? null : ($user !== null ? (int) $user['id'] : null);
        $latest = Post::paginate('post', 1, 5, null, null, null, $authorId)['items'];
        $scheduled = Post::scheduled('post', $authorId);
        $counts = Post::counts();
        $pendingComments = $isEditor ? Comment::countPending() : 0;

        $this->render('admin/dashboard', [
            'pageTitle' => 'Panel',
            'counts' => $counts,
            'latest' => $latest,
            'analytics' => PageView::summary(5),
            'scheduledCount' => count($scheduled),
            'pendingComments' => $pendingComments,
            'isEditor' => $isEditor,
        ]);
    }
}
