<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Models\Media;
use App\Models\Post;

final class AdminSearchController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        Auth::requireRole('editor');
    }

    public function index(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $posts = [];
        $pages = [];
        $media = [];
        if (mb_strlen($q, 'UTF-8') >= 2) {
            $posts = Post::paginate('post', 1, 20, null, null, $q)['items'];
            $pages = Post::paginate('page', 1, 20, null, null, $q)['items'];
            $media = Media::search($q, 50);
        }
        $this->render('admin/search/index', [
            'pageTitle' => 'Arama',
            'q' => $q,
            'posts' => $posts,
            'pages' => $pages,
            'media' => $media,
        ]);
    }
}
