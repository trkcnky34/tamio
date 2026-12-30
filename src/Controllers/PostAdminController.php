<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuditLog;
use App\Core\Auth;
use App\Core\Security;
use App\Core\RateLimiter;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\PostLock;
use App\Models\Redirect;
use App\Models\Tag;

final class PostAdminController extends AdminController
{
    private const PER_PAGE = 15;

    public function posts(): void
    {
        $this->listing('post');
    }

    public function pages(): void
    {
        Auth::requireRole('editor');
        $this->listing('page');
    }

    private function listing(string $type): void
    {
        $page = max(1, (int) ($_GET['sayfa'] ?? 1));
        $status = isset($_GET['durum']) ? (string) $_GET['durum'] : null;
        if ($status !== null && !in_array($status, ['draft', 'pending', 'published', 'scheduled', 'trash'], true)) {
            $status = null;
        }
        $categoryId = filter_var($_GET['category_id'] ?? null, FILTER_VALIDATE_INT);
        $category = $categoryId !== false && $categoryId !== null && $type === 'post' ? Category::find((int) $categoryId) : null;
        if ($category === null) {
            $categoryId = null;
        } else {
            $categoryId = (int) $category['id'];
            if ($status === null) {
                $status = 'published';
            }
        }
        $authorId = Auth::hasRole('editor') ? null : (Auth::user() !== null ? (int) Auth::user()['id'] : null);
        if ($status === 'scheduled') {
            $items = Post::scheduled($type, $authorId);
            $result = ['items' => array_slice($items, ($page - 1) * self::PER_PAGE, self::PER_PAGE), 'total' => count($items)];
        } elseif ($status === 'trash') {
            $items = Post::trashed($type, $authorId);
            $result = ['items' => array_slice($items, ($page - 1) * self::PER_PAGE, self::PER_PAGE), 'total' => count($items)];
        } else {
            $result = Post::paginate($type, $page, self::PER_PAGE, $categoryId, $status, null, $authorId);
        }
        $this->render('admin/posts/index', [
            'pageTitle' => $type === 'page' ? 'Sayfalar' : ($category !== null ? 'Yazılar: ' . $category['name'] : 'Yazılar'),
            'type' => $type,
            'posts' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'perPage' => self::PER_PAGE,
            'categories' => Category::all(),
            'status' => $status,
            'categoryId' => $categoryId,
            'categoryName' => $category['name'] ?? null,
        ]);
    }

    public function createPost(): void
    {
        $this->showForm(null, 'post', [], [], '');
    }

    public function calendar(): void
    {
        Auth::requireRole('editor');
        $this->render('admin/posts/calendar', [
            'pageTitle' => 'Yayın takvimi',
            'items' => Post::scheduled('post'),
        ]);
    }

    public function approve(string $id): void
    {
        verify_csrf();
        Auth::requireRole('editor');
        $post = Post::find((int) $id);
        if ($post === null || $post['type'] !== 'post') {
            flash('error', 'Kayıt bulunamadı.');
            redirect('/admin/posts');
        }
        if ($post['status'] !== 'pending') {
            flash('error', 'Bu yazı onay beklemiyor.');
            redirect('/admin/posts/' . (int) $post['id'] . '/edit');
        }
        $data = $post;
        $data['status'] = 'published';
        if (empty($data['published_at'])) {
            $data['published_at'] = date('Y-m-d H:i:s');
        }
        $data['editor_note'] = (string) ($post['editor_note'] ?? '');
        Post::update((int) $post['id'], $data);
        AuditLog::record('post.approve', 'post', (int) $post['id'], (string) $post['title']);
        \App\Services\PublicationService::processPost((int) $post['id']);
        flash('success', 'Yazı onaylandı ve yayınlandı.');
        redirect('/admin/posts/' . (int) $post['id'] . '/edit?saved=' . time());
    }

    public function generateWithAi(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Yalnızca POST istekleri desteklenir.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        if (!\App\Core\Csrf::verify(is_string($_POST['_token'] ?? null) ? $_POST['_token'] : null)) {
            http_response_code(419);
            echo json_encode(['error' => 'Oturum doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $topic = trim((string) ($_POST['topic'] ?? ''));
        $brief = trim((string) ($_POST['brief'] ?? ''));
        $audience = trim((string) ($_POST['audience'] ?? ''));
        $tone = trim((string) ($_POST['tone'] ?? ''));
        $wordCount = max(400, min(2200, (int) ($_POST['word_count'] ?? 900)));
        if ($topic === '' || mb_strlen($topic, 'UTF-8') > 200 || $brief === '' || mb_strlen($brief, 'UTF-8') > 6000) {
            http_response_code(422);
            echo json_encode(['error' => 'Konu (en fazla 200 karakter) ve yazı briefi (en fazla 6000 karakter) zorunludur.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        $rateKey = (string) ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . (string) (\App\Core\Auth::user()['id'] ?? '');
        if (!RateLimiter::attempt('ai_article_writer', $rateKey, 8, 3600)) {
            http_response_code(429);
            echo json_encode(['error' => 'Saatlik yazı oluşturma sınırına ulaşıldı. Daha sonra tekrar deneyin.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        if (\App\Services\AiClient::resolveConfig() === null) {
            http_response_code(503);
            echo json_encode(['error' => 'AI ayarları bulunamadı. AI_API_KEY ortam değişkenini yapılandırın.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $article = \App\Services\ArticleWriter::generate($topic, $brief, $audience, $tone, $wordCount);
        if ($article === null) {
            http_response_code(503);
            echo json_encode(['error' => 'AI yazısı oluşturulamadı. Bağlantıyı ve model ayarlarını kontrol edip tekrar deneyin.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        echo json_encode(['article' => $article], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public function createPage(): void
    {
        Auth::requireRole('editor');
        $this->showForm(null, 'page', [], [], '');
    }

    public function editPost(string $id): void
    {
        $this->edit((int) $id, 'post');
    }

    public function editPage(string $id): void
    {
        Auth::requireRole('editor');
        $this->edit((int) $id, 'page');
    }

    private function canManagePost(array $post): bool
    {
        if (Auth::hasRole('editor')) {
            return true;
        }
        $user = Auth::user();
        if ($user === null) {
            return false;
        }
        return isset($post['author_id']) && (int) $post['author_id'] === (int) $user['id'];
    }

    private function denyForbidden(): void
    {
        http_response_code(403);
        flash('error', 'Bu işlem için yetkiniz yok.');
        echo 'Forbidden';
        exit;
    }

    private function edit(int $id, string $type): void
    {
        $post = Post::find($id);
        if ($post === null || $post['type'] !== $type) {
            flash('error', 'Kayıt bulunamadı.');
            redirect($type === 'page' ? '/admin/pages' : '/admin/posts');
        }
        if (!$this->canManagePost($post)) {
            $this->denyForbidden();
        }
        $tagNames = $type === 'post' ? implode(', ', array_column(Tag::forPost($id), 'name')) : '';
        $revisions = $type === 'post' ? \App\Models\Revision::forPost($id) : [];
        $savedAt = isset($_GET['saved']) && ctype_digit((string) $_GET['saved']) ? (int) $_GET['saved'] : 0;
        $this->showForm($post, $type, [], [], $tagNames, $revisions, $savedAt);
    }

    /**
     * @param array<string, mixed>|null $post
     * @param array<string, string> $errors
     * @param array<string, mixed> $old
     * @param list<array<string, mixed>> $revisions
     * @param int $savedAt Başarılı kayıttan sonra yerel taslağı temizlemek için unix zaman damgası
     */
    private function showForm(?array $post, string $type, array $errors, array $old, string $tagNames = '', array $revisions = [], int $savedAt = 0): void
    {
        if ($old === []) {
            $old = $post ?? [
                'id' => null, 'title' => '', 'slug' => '', 'excerpt' => '', 'content' => '',
                'category_id' => null, 'status' => 'draft', 'featured_image' => '', 'is_headline' => 0,
                'seo_title' => '', 'seo_description' => '', 'focus_keyword' => '', 'robots' => '', 'published_at' => null,
                'editor_note' => '',
            ];
        }
        $currentUser = Auth::user();
        $currentUserId = $currentUser !== null ? (int) $currentUser['id'] : 0;
        $otherEditors = [];
        if ($post !== null) {
            PostLock::touch((int) $post['id'], $currentUserId, (string) ($currentUser['username'] ?? ''));
            $otherEditors = PostLock::others((int) $post['id'], $currentUserId);
        }
        if (isset($old['tags'])) {
            $tagNames = (string) $old['tags'];
        }
        $seoAnalysis = \App\Services\SeoAnalyzer::analyze(array_merge($old, [
            'site_title' => setting('site_title', 'Tamio'),
        ]));
        $linkQuery = trim((string) ($old['focus_keyword'] ?? '')) !== '' ? (string) $old['focus_keyword'] : (string) ($old['title'] ?? '');
        $internalLinks = $linkQuery !== '' ? \App\Models\Post::paginate('post', 1, 5, null, 'published', $linkQuery)['items'] : [];
        $this->render('admin/posts/form', [
            'pageTitle' => ($post === null ? 'Yeni ' : 'Düzenle: ') . ($type === 'page' ? 'Sayfa' : 'Yazı'),
            'post' => $old,
            'editing' => $post !== null,
            'type' => $type,
            'categories' => Category::all(),
            'tagsValue' => $tagNames,
            'errors' => $errors,
            'seoAnalysis' => $seoAnalysis,
            'internalLinks' => $internalLinks,
            'revisions' => $revisions,
            'savedAt' => $savedAt,
            'otherEditors' => $otherEditors,
            'isEditor' => Auth::hasRole('editor'),
        ]);
    }

    public function storePost(): void
    {
        $this->save(null, 'post');
    }

    public function storePage(): void
    {
        Auth::requireRole('editor');
        $this->save(null, 'page');
    }

    public function updatePost(string $id): void
    {
        $this->save((int) $id, 'post');
    }

    public function updatePage(string $id): void
    {
        Auth::requireRole('editor');
        $this->save((int) $id, 'page');
    }

    private function save(?int $id, string $type): void
    {
        verify_csrf();

        $existing = null;
        if ($id !== null) {
            $existing = Post::find($id);
            if ($existing === null || $existing['type'] !== $type) {
                flash('error', 'Kayıt bulunamadı.');
                redirect($type === 'page' ? '/admin/pages' : '/admin/posts');
            }
            if (!$this->canManagePost($existing)) {
                $this->denyForbidden();
            }
        }

        $input = [
            'title' => trim((string) ($_POST['title'] ?? '')),
            'slug' => trim((string) ($_POST['slug'] ?? '')),
            'excerpt' => trim((string) ($_POST['excerpt'] ?? '')),
            'content' => (string) ($_POST['content'] ?? ''),
            'category_id' => ($type === 'post' && ($_POST['category_id'] ?? '') !== '') ? (int) $_POST['category_id'] : null,
            'status' => (string) ($_POST['status'] ?? 'draft'),
            'featured_image' => trim((string) ($_POST['featured_image_url'] ?? '')),
            'is_headline' => ($type === 'post' && !empty($_POST['is_headline'])) ? 1 : 0,
            'seo_title' => trim((string) ($_POST['seo_title'] ?? '')),
            'seo_description' => trim((string) ($_POST['seo_description'] ?? '')),
            'focus_keyword' => trim((string) ($_POST['focus_keyword'] ?? '')),
            'robots' => trim((string) ($_POST['robots'] ?? '')),
            'published_at' => ($existing['published_at'] ?? null),
            'type' => $type,
            'editor_note' => Auth::hasRole('editor') ? trim((string) ($_POST['editor_note'] ?? '')) : (string) ($existing['editor_note'] ?? ''),
        ];

        $errors = [];
        $publishedInput = trim((string) ($_POST['published_at'] ?? ''));
        if ($publishedInput !== '') {
            $timestamp = strtotime($publishedInput);
            if ($timestamp === false) {
                $errors['published_at'] = 'Geçersiz yayın tarihi.';
            } else {
                $input['published_at'] = date('Y-m-d H:i:s', $timestamp);
            }
        } elseif (isset($_POST['published_at_clear'])) {
            $input['published_at'] = null;
        }
        if ($input['title'] === '') {
            $errors['title'] = 'Başlık zorunludur.';
        } elseif (mb_strlen($input['title'], 'UTF-8') > 200) {
            $errors['title'] = 'Başlık en fazla 200 karakter olabilir.';
        }
        if (mb_strlen($input['slug'], 'UTF-8') > 200) {
            $errors['slug'] = 'Bağlantı adı en fazla 200 karakter olabilir.';
        }
        if (trim($input['content']) === '') {
            $errors['content'] = 'İçerik zorunludur.';
        }
        if (!in_array($input['status'], ['draft', 'pending', 'published'], true)) {
            $errors['status'] = 'Geçersiz durum.';
        }
        if (!Auth::hasRole('editor') && $input['status'] === 'published') {
            // Yazar doğrudan yayınlayamaz; yazı editör onayına gider.
            $input['status'] = 'pending';
            $input['published_at'] = null;
        }
        if (mb_strlen($input['editor_note'], 'UTF-8') > 1000) {
            $errors['editor_note'] = 'Editör notu en fazla 1000 karakter olabilir.';
        }
        if (mb_strlen($input['excerpt'], 'UTF-8') > 400) {
            $errors['excerpt'] = 'Özet en fazla 400 karakter olabilir.';
        }
        if (mb_strlen($input['seo_title'], 'UTF-8') > 120) {
            $errors['seo_title'] = 'SEO başlığı en fazla 120 karakter olabilir.';
        }
        if (mb_strlen($input['seo_description'], 'UTF-8') > 320) {
            $errors['seo_description'] = 'SEO açıklaması en fazla 320 karakter olabilir.';
        }
        if (mb_strlen($input['focus_keyword'], 'UTF-8') > 100) {
            $errors['focus_keyword'] = 'Odak anahtar kelime en fazla 100 karakter olabilir.';
        }
        $allowedRobots = ['', 'index,follow', 'noindex,follow', 'noindex,nofollow'];
        if (!in_array($input['robots'], $allowedRobots, true)) {
            $errors['robots'] = 'Geçersiz robots değeri.';
        }
        if ($input['category_id'] !== null && Category::find($input['category_id']) === null) {
            $input['category_id'] = null;
        }

        // Öne çıkan görsel: yükleme veya URL
        $removeImage = isset($_POST['remove_image']);
        $imagePath = $existing['featured_image'] ?? '';
        if ($removeImage) {
            $imagePath = '';
        }
        $urlInput = $input['featured_image'];
        if ($urlInput !== '' && $urlInput !== ($existing['featured_image'] ?? '')) {
            if (Security::isSafeUrl($urlInput, ['http', 'https'], true)) {
                $imagePath = $urlInput;
            } else {
                $errors['featured_image'] = 'Geçersiz görsel adresi. Tam URL veya /uploads/... yolu kullanın.';
            }
        } elseif ($urlInput === '' && isset($_POST['featured_image_clear'])) {
            $imagePath = '';
        }

        [$uploadedPath, $uploadError] = Media::handleUpload();
        if ($uploadError !== null) {
            $errors['featured_image'] = $uploadError;
        } elseif ($uploadedPath !== null) {
            $imagePath = $uploadedPath;
        }

        $input['featured_image'] = $imagePath;
        $input['content'] = Security::sanitizeHtml($input['content']);
        $tagNames = trim((string) ($_POST['tags'] ?? ''));

        if ($errors !== []) {
            http_response_code(422);
            $input['id'] = $id;
            $revisions = $existing !== null && $type === 'post' ? \App\Models\Revision::forPost((int) $existing['id']) : [];
            $this->showForm($existing, $type, $errors, array_merge($input, ['tags' => $tagNames]), $tagNames, $revisions);
            return;
        }

        $slugSource = $input['slug'] !== '' ? $input['slug'] : $input['title'];
        $oldSlug = $existing['slug'] ?? null;
        $input['slug'] = Post::uniqueSlug(slugify($slugSource), $id);
        if ($oldSlug !== null && $oldSlug !== '' && $oldSlug !== $input['slug']) {
            Redirect::create('/' . $oldSlug, '/' . $input['slug']);
        }

        if ($input['excerpt'] === '') {
            $input['excerpt'] = excerpt_text($input['content'], 180);
        }

        if ($input['status'] === 'published' && empty($input['published_at'])) {
            $input['published_at'] = date('Y-m-d H:i:s');
        }

        $tagIds = [];
        if ($type === 'post' && $tagNames !== '') {
            foreach (preg_split('/[,;]+/', $tagNames) ?: [] as $tagName) {
                $tagName = trim($tagName);
                if ($tagName === '') {
                    continue;
                }
                $slug = slugify($tagName);
                $existingTag = Tag::findBySlug($slug);
                if ($existingTag !== null) {
                    $tagIds[] = (int) $existingTag['id'];
                } else {
                    $tagIds[] = Tag::create($tagName, Tag::uniqueSlug($slug));
                }
            }
        }

        if ($id === null) {
            $input['author_id'] = Auth::user() !== null ? (int) Auth::user()['id'] : null;
            $newId = Post::create($input);
            if ($type === 'post') {
                Tag::syncPost($newId, $tagIds);
            }
            AuditLog::record('post.create', $type, $newId, $input['title']);
            \App\Services\PublicationService::processPost($newId);
            \App\Models\Webhook::dispatch('post.created', ['id' => $newId, 'title' => $input['title'], 'slug' => $input['slug']]);
            flash('success', ($type === 'page' ? 'Sayfa' : 'Yazı') . ' oluşturuldu.');
            redirect(($type === 'page' ? '/admin/pages/' : '/admin/posts/') . $newId . '/edit?saved=' . time());
        }

        if ($existing !== null) {
            \App\Models\Revision::create($id, (string) $existing['title'], (string) $existing['content'], (string) $existing['excerpt']);
        }
        Post::update($id, $input);
        if ($type === 'post') {
            Tag::syncPost($id, $tagIds);
        }
        if (Auth::user() !== null) {
            PostLock::clear($id, (int) Auth::user()['id']);
        }
        AuditLog::record('post.update', $type, $id, $input['title']);
        \App\Services\PublicationService::processPost($id);
        flash('success', ($type === 'page' ? 'Sayfa' : 'Yazı') . ' güncellendi.' . (!Auth::hasRole('editor') && $input['status'] === 'pending' ? ' Editör onayı bekliyor.' : ''));
        redirect(($type === 'page' ? '/admin/pages/' : '/admin/posts/') . $id . '/edit?saved=' . time());
    }

    public function destroyPost(string $id): void
    {
        $this->destroy((int) $id, 'post');
    }

    public function destroyPage(string $id): void
    {
        Auth::requireRole('editor');
        $this->destroy((int) $id, 'page');
    }

    public function restorePost(string $id): void
    {
        $this->restore((int) $id, 'post');
    }

    public function restorePage(string $id): void
    {
        Auth::requireRole('editor');
        $this->restore((int) $id, 'page');
    }

    public function purgePost(string $id): void
    {
        $this->purge((int) $id, 'post');
    }

    public function purgePage(string $id): void
    {
        Auth::requireRole('editor');
        $this->purge((int) $id, 'page');
    }

    private function restore(int $id, string $type): void
    {
        verify_csrf();
        $post = null;
        foreach (Post::trashed($type) as $p) {
            if ((int) $p['id'] === $id) { $post = $p; break; }
        }
        if ($post === null) {
            flash('error', 'Kayıt bulunamadı.');
            redirect($type === 'page' ? '/admin/pages' : '/admin/posts');
        }
        if (!$this->canManagePost($post)) {
            $this->denyForbidden();
        }
        Post::restore($id);
        flash('success', ($type === 'page' ? 'Sayfa' : 'Yazı') . ' geri yüklendi.');
        redirect($type === 'page' ? '/admin/pages?durum=trash' : '/admin/posts?durum=trash');
    }

    public function bulkPost(): void
    {
        $this->bulk('post');
    }

    public function bulkPage(): void
    {
        Auth::requireRole('editor');
        $this->bulk('page');
    }

    private function bulk(string $type): void
    {
        verify_csrf();
        $ids = array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])));
        $action = (string) ($_POST['bulk_action'] ?? '');
        if ($ids === [] || $action !== 'trash') {
            flash('error', 'Geçersiz toplu işlem.');
            redirect($type === 'page' ? '/admin/pages' : '/admin/posts');
        }
        if (!Auth::hasRole('editor')) {
            $allowed = [];
            $user = Auth::user();
            $uid = $user !== null ? (int) $user['id'] : 0;
            foreach ($ids as $id) {
                $p = Post::find($id);
                if ($p !== null && $p['type'] === $type && (int) ($p['author_id'] ?? 0) === $uid) {
                    $allowed[] = $id;
                }
            }
            $ids = $allowed;
            if ($ids === []) {
                flash('error', 'Yetkiniz olmayan kayıtlar seçildi.');
                redirect($type === 'page' ? '/admin/pages' : '/admin/posts');
            }
        }
        foreach ($ids as $id) {
            $p = Post::find($id);
            if ($p !== null && $p['type'] === $type) {
                Post::softDelete($id);
            }
        }
        flash('success', count($ids) . ' kayıt çöpe taşındı.');
        redirect($type === 'page' ? '/admin/pages' : '/admin/posts');
    }

    public function restoreRevision(string $id, string $rev): void
    {
        verify_csrf();
        $postId = (int) $id;
        $revId = (int) $rev;
        $post = Post::find($postId);
        $revision = \App\Models\Revision::find($revId);
        if ($post === null || $revision === null || (int) $revision['post_id'] !== $postId) {
            flash('error', 'Kayıt bulunamadı.');
            redirect('/admin/posts');
            return;
        }
        if (!$this->canManagePost($post)) {
            $this->denyForbidden();
        }
        Post::update($postId, array_merge($post, [
            'title' => $revision['title'],
            'content' => Security::sanitizeHtml((string) $revision['content']),
            'excerpt' => $revision['excerpt'],
            'type' => $post['type'],
            'slug' => $post['slug'],
            'category_id' => $post['category_id'],
            'status' => $post['status'],
            'featured_image' => $post['featured_image'],
            'is_headline' => (int) ($post['is_headline'] ?? 0),
            'seo_title' => $post['seo_title'],
            'seo_description' => $post['seo_description'],
            'focus_keyword' => $post['focus_keyword'],
            'robots' => $post['robots'],
            'published_at' => $post['published_at'],
        ]));
        flash('success', 'Sürüm geri yüklendi.');
        redirect('/admin/posts/' . $postId . '/edit?saved=' . time());
    }

    private function purge(int $id, string $type): void
    {
        verify_csrf();
        $post = null;
        foreach (Post::trashed($type) as $p) {
            if ((int) $p['id'] === $id) { $post = $p; break; }
        }
        if ($post === null) {
            flash('error', 'Kayıt bulunamadı.');
            redirect($type === 'page' ? '/admin/pages' : '/admin/posts');
        }
        if (!$this->canManagePost($post)) {
            $this->denyForbidden();
        }
        Post::delete($id);
        flash('success', ($type === 'page' ? 'Sayfa' : 'Yazı') . ' kalıcı olarak silindi.');
        redirect($type === 'page' ? '/admin/pages?durum=trash' : '/admin/posts?durum=trash');
    }

    private function destroy(int $id, string $type): void
    {
        verify_csrf();
        $post = Post::find($id);
        if ($post === null || $post['type'] !== $type) {
            flash('error', 'Kayıt bulunamadı.');
            redirect($type === 'page' ? '/admin/pages' : '/admin/posts');
        }
        if (!$this->canManagePost($post)) {
            $this->denyForbidden();
        }
        Post::softDelete($id);
        AuditLog::record('post.trash', $type, $id, '');
        flash('success', ($type === 'page' ? 'Sayfa' : 'Yazı') . ' çöpe taşındı. Geri almak için Çöp sekmesini kullanın.');
        redirect($type === 'page' ? '/admin/pages' : '/admin/posts');
    }



}
