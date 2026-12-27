<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Models\Media;
use App\Models\Post;
use App\Services\SeoAnalyzer;

final class HealthAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        Auth::requireRole('editor');
    }

    public function content(): void
    {
        $rows = [];
        foreach (array_merge(Post::allPublished(), Post::publishedPages()) as $post) {
            $analysis = SeoAnalyzer::analyze($post);
            $rows[] = ['id' => (int) $post['id'], 'title' => (string) $post['title'], 'type' => (string) $post['type'], 'score' => (int) $analysis['score'], 'checks' => $analysis['checks']];
        }
        usort($rows, static fn (array $a, array $b): int => $a['score'] <=> $b['score']);
        $this->render('admin/health/content', ['pageTitle' => 'İçerik Sağlığı', 'rows' => $rows]);
    }

    public function media(): void
    {
        $items = Media::all();
        $missingAlt = array_values(array_filter($items, static fn (array $item): bool => trim((string) $item['alt']) === ''));
        $this->render('admin/health/media', ['pageTitle' => 'Medya Erişilebilirliği', 'items' => $missingAlt, 'total' => count($items)]);
    }
}
