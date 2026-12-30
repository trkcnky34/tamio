<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Security;
use App\Models\Media;
use App\Models\Post;
use App\Models\Category;
use App\Models\Tag;
use App\Models\User;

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
        echo json_encode(['format' => 'tamio-content', 'version' => 2, 'exported_at' => date(DATE_ATOM), 'posts' => $posts], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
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
        if (!is_file($tmp) || $size > $maxBytes || ($size === 0 && filesize($tmp) > $maxBytes)) {
            flash('error', 'İçe aktarılan dosya en fazla 2 MB olabilir.');
            redirect('/admin/icerik');
            return;
        }
        $raw = (string) file_get_contents($tmp);
        if (strtolower(pathinfo((string) ($_FILES['file']['name'] ?? ''), PATHINFO_EXTENSION)) === 'json') {
            $this->importJson($raw);
            return;
        }
        $content = Security::sanitizeHtml($raw);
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
            'is_headline' => 0,
            'seo_title' => '',
            'seo_description' => '',
            'published_at' => null,
        ]);
        flash('success', 'İçerik taslak olarak içe aktarıldı.');
        redirect('/admin/posts');
    }

    private function importJson(string $raw): void
    {
        $decoded = json_decode($raw, true);
        $items = is_array($decoded) ? ($decoded['posts'] ?? null) : null;
        if (!is_array($items) || $items === [] || count($items) > 100) {
            flash('error', 'JSON dosyası 1 ile 100 arasında yazı içeren posts listesi olmalı.');
            redirect('/admin/icerik');
            return;
        }

        $prepared = [];
        $usedSlugs = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                flash('error', 'JSON içindeki her kayıt bir nesne olmalı.');
                redirect('/admin/icerik');
                return;
            }
            if (isset($item['title']) && !is_string($item['title'])) {
                flash('error', 'JSON kaydındaki başlık metin olmalı.');
                redirect('/admin/icerik');
                return;
            }
            $title = trim((string) ($item['title'] ?? ''));
            $type = is_string($item['type'] ?? null) ? $item['type'] : 'post';
            $status = is_string($item['status'] ?? null) ? $item['status'] : 'draft';
            if ($title === '' || mb_strlen($title, 'UTF-8') > 200
                || !in_array($type, ['post', 'page'], true)
                || !in_array($status, ['draft', 'published'], true)) {
                flash('error', 'JSON kaydında başlık, tür veya yayın durumu geçersiz.');
                redirect('/admin/icerik');
                return;
            }

            $rawSlug = is_string($item['slug'] ?? null) ? trim($item['slug']) : '';
            $baseSlug = slugify($rawSlug !== '' ? $rawSlug : $title);
            $slug = Post::uniqueSlug($baseSlug);
            $suffix = 2;
            while (isset($usedSlugs[$slug])) {
                $slug = Post::uniqueSlug($baseSlug . '-' . $suffix++);
            }
            $usedSlugs[$slug] = true;

            $content = Security::sanitizeHtml(is_string($item['content'] ?? null) ? $item['content'] : '');
            $image = is_string($item['featured_image'] ?? null) ? trim($item['featured_image']) : '';
            if (str_starts_with($image, '/uploads/')) {
                $image = Media::isStoredPath($image) ? $image : '';
            } elseif ($image !== '' && !Security::isSafeUrl($image, ['http', 'https'], true)) {
                $image = '';
            }
            $publishedAt = null;
            if ($status === 'published') {
                $candidateDate = is_string($item['published_at'] ?? null) ? trim($item['published_at']) : '';
                $timestamp = $candidateDate !== '' ? strtotime($candidateDate) : false;
                $publishedAt = $timestamp !== false
                    ? date('Y-m-d H:i:s', $timestamp)
                    : date('Y-m-d H:i:s');
            }
            $prepared[] = [
                'type' => $type,
                'title' => $title,
                'slug' => $slug,
                'excerpt' => mb_substr(is_string($item['excerpt'] ?? null) ? trim($item['excerpt']) : excerpt_text($content, 180), 0, 1000, 'UTF-8'),
                'content' => $content,
                'category_name' => is_string($item['category_name'] ?? null) ? trim($item['category_name']) : '',
                'tag_names' => is_array($item['tags'] ?? null) ? array_values(array_filter($item['tags'], 'is_string')) : [],
                'author_username' => is_string($item['author_username'] ?? null) ? trim($item['author_username']) : '',
                'status' => $status,
                'featured_image' => $image,
                'is_headline' => ($type === 'post' && !empty($item['is_headline'])) ? 1 : 0,
                'seo_title' => mb_substr(is_string($item['seo_title'] ?? null) ? trim($item['seo_title']) : '', 0, 160, 'UTF-8'),
                'seo_description' => mb_substr(is_string($item['seo_description'] ?? null) ? trim($item['seo_description']) : '', 0, 320, 'UTF-8'),
                'focus_keyword' => mb_substr(is_string($item['focus_keyword'] ?? null) ? trim($item['focus_keyword']) : '', 0, 200, 'UTF-8'),
                'robots' => in_array(($item['robots'] ?? ''), ['noindex, nofollow', 'noindex, follow', 'index, nofollow'], true) ? (string) $item['robots'] : '',
                'published_at' => $publishedAt,
            ];
        }

        $_SESSION['content_import_preview'] = $prepared;
        $this->render('admin/content/preview', ['pageTitle' => 'İçerik aktarımını önizle', 'items' => $prepared]);
    }


    public function confirmImport(): void
    {
        verify_csrf();
        $prepared = $_SESSION['content_import_preview'] ?? null;
        unset($_SESSION['content_import_preview']);
        if (!is_array($prepared) || $prepared === [] || count($prepared) > 100) {
            flash('error', 'Önizleme bulunamadı; dosyayı yeniden seçin.');
            redirect('/admin/icerik');
            return;
        }
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $author = Auth::user();
            foreach ($prepared as $post) {
                $sourceAuthor = trim((string) ($post['author_username'] ?? ''));
                $mappedAuthor = $sourceAuthor !== '' ? User::findByUsername($sourceAuthor) : null;
                $categoryId = null;
                $categoryName = trim((string) ($post['category_name'] ?? ''));
                if ($categoryName !== '') {
                    $categorySlug = slugify($categoryName);
                    $category = Category::findBySlug($categorySlug);
                    $categoryId = $category !== null ? (int) $category['id'] : Category::create($categoryName, Category::uniqueSlug($categorySlug), '');
                }
                $id = Post::create(array_merge($post, [
                    'category_id' => $categoryId,
                    'author_id' => $mappedAuthor !== null ? (int) $mappedAuthor['id'] : ($author !== null ? (int) $author['id'] : null),
                ]));
                $tagIds = [];
                foreach (array_slice(array_unique($post['tag_names'] ?? []), 0, 30) as $tagName) {
                    $tagName = trim((string) $tagName);
                    if ($tagName === '' || mb_strlen($tagName, 'UTF-8') > 80) { continue; }
                    $tagSlug = slugify($tagName);
                    $tag = Tag::findBySlug($tagSlug);
                    $tagIds[] = $tag !== null ? (int) $tag['id'] : Tag::create($tagName, Tag::uniqueSlug($tagSlug));
                }
                Tag::syncPost($id, $tagIds);
            }
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            error_log('Content JSON import failed: ' . $error->getMessage());
            flash('error', 'JSON içeriği içe aktarılamadı. Hiçbir kayıt eklenmedi.');
            redirect('/admin/icerik');
            return;
        }
        flash('success', count($prepared) . ' içerik içe aktarıldı.');
        redirect('/admin/posts');
    }

    public function index(): void
    {
        $this->render('admin/content/index', [
            'pageTitle' => 'İçeri Aktar / Dışa Aktar',
            'wxrJobs' => \App\Services\WxrImporter::activeJobs(),
        ]);
    }
}
