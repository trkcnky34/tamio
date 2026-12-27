<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Seo;
use App\Models\Post;
use App\Services\SeoAnalyzer;

final class SeoAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        \App\Core\Auth::requireRole('editor');
    }

    public function analyze(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Yalnızca POST istekleri desteklenir.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        if (!\App\Core\Csrf::verify(is_string($_POST['_token'] ?? null) ? $_POST['_token'] : null)) {
            http_response_code(419);
            echo json_encode(['error' => 'Oturum doğrulaması başarısız.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $source = $_POST;
        $data = [
            'title' => trim((string) ($source['title'] ?? '')),
            'slug' => trim((string) ($source['slug'] ?? '')),
            'content' => (string) ($source['content'] ?? ''),
            'seo_title' => trim((string) ($source['seo_title'] ?? '')),
            'seo_description' => trim((string) ($source['seo_description'] ?? '')),
            'focus_keyword' => trim((string) ($source['focus_keyword'] ?? '')),
            'featured_image' => trim((string) ($source['featured_image'] ?? '')),
            'site_title' => setting('site_title', 'Tamio'),
        ];
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(SeoAnalyzer::analyze($data), JSON_UNESCAPED_UNICODE);
    }

    public function audit(): void
    {
        $posts = Post::paginate('post', 1, 100)['items'];
        $pages = Post::paginate('page', 1, 100)['items'];
        $items = array_merge($posts, $pages);
        $rows = [];
        foreach ($items as $item) {
            $analysis = SeoAnalyzer::analyze([
                'title' => $item['title'],
                'slug' => $item['slug'],
                'content' => $item['content'],
                'seo_title' => $item['seo_title'],
                'seo_description' => $item['seo_description'],
                'focus_keyword' => $item['focus_keyword'] ?? '',
                'featured_image' => $item['featured_image'],
                'site_title' => setting('site_title', 'Tamio'),
            ]);
            $rows[] = [
                'id' => $item['id'],
                'type' => $item['type'],
                'title' => $item['title'],
                'slug' => $item['slug'],
                'status' => $item['status'],
                'score' => $analysis['score'],
                'checks' => $analysis['checks'],
            ];
        }
        usort($rows, static fn (array $a, array $b): int => $a['score'] <=> $b['score']);
        $this->render('admin/seo/audit', [
            'pageTitle' => 'SEO Denetimi',
            'rows' => $rows,
        ]);
    }
}
