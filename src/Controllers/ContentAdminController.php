<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Security;
use App\Models\Post;

final class ContentAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        Auth::requireRole('admin');
    }

    public function export(): void
    {
        $posts = Post::allForExport();
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="tamio-export-' . date('Y-m-d') . '.json"');
        echo json_encode(['posts' => $posts], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    public function import(): void
    {
        verify_csrf();
        if (!isset($_FILES['file']) || ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            flash('error', 'Dosya yüklenemedi.');
            redirect('/admin/icerik');
        }
        $tmp = (string) $_FILES['file']['tmp_name'];
        $maxBytes = 2 * 1024 * 1024;
        $size = (int) ($_FILES['file']['size'] ?? 0);
        if ($size > $maxBytes || ($size === 0 && filesize($tmp) > $maxBytes)) {
            flash('error', 'İçe aktarılan dosya en fazla 2 MB olabilir.');
            redirect('/admin/icerik');
        }
        $content = Security::sanitizeHtml((string) file_get_contents($tmp));
        $title = 'İçe aktarılan içerik';
        if (preg_match('/^#\\s+(.+)$/m', $content, $m)) {
            $title = trim(strip_tags($m[1]));
        }
        $title = mb_substr($title, 0, 200, 'UTF-8');
        $slug = Post::uniqueSlug(slugify($title), null);
        Post::create([
            'type' => 'post',
            'title' => $title,
            'slug' => $slug,
            'excerpt' => excerpt_text($content, 180),
            'content' => $content,
            'category_id' => null,
            'status' => 'draft',
            'featured_image' => '',
            'seo_title' => '',
            'seo_description' => '',
            'published_at' => null,
        ]);
        flash('success', 'İçerik taslak olarak içe aktarıldı.');
        redirect('/admin/posts');
    }

    public function index(): void
    {
        $this->render('admin/content/index', ['pageTitle' => 'İçeri Aktar / Dışa Aktar']);
    }
}
