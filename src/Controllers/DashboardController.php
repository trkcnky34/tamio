<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Comment;
use App\Models\PageView;
use App\Models\Post;

final class DashboardController extends AdminController
{
    public function index(): void
    {
        $authorId = \App\Core\Auth::hasRole('editor') ? null : (\App\Core\Auth::user() !== null ? (int) \App\Core\Auth::user()['id'] : null);
        $latest = Post::paginate('post', 1, 5, null, null, null, $authorId)['items'];
        $scheduled = Post::scheduled('post', $authorId);
        $warnings = [];
        if (Post::counts()['drafts'] > 0) {
            $warnings[] = 'Taslak yazılar var.';
        }
        if (\App\Models\Comment::countPending() > 0) {
            $warnings[] = 'Onay bekleyen yorumlar var.';
        }
        $this->render('admin/dashboard', [
            'pageTitle' => 'Panel',
            'counts' => Post::counts(),
            'latest' => $latest,
            'analytics' => PageView::summary(5),
            'scheduledCount' => count($scheduled),
            'pendingComments' => \App\Models\Comment::countPending(),
            'warnings' => $warnings,
        ]);
    }
}
