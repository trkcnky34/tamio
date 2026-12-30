<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Security;
use App\Models\ContentType;
use App\Models\Post;
use App\Models\Redirect;

final class ContentTypeAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        Auth::requireRole('admin');
    }

    public function index(): void
    {
        $this->render('admin/content-types/index', [
            'pageTitle' => 'İçerik türleri',
            'types' => ContentType::all(),
        ]);
    }

    public function store(): void
    {
        verify_csrf();
        $result = ContentType::add(
            (string) ($_POST['slug'] ?? ''),
            (string) ($_POST['name'] ?? ''),
            (string) ($_POST['singular'] ?? '')
        );
        if (!$result['ok']) {
            flash('error', (string) $result['error']);
        } else {
            flash('success', 'İçerik türü eklendi.');
        }
        redirect('/admin/icerik-turleri');
    }

    public function destroy(): void
    {
        verify_csrf();
        $result = ContentType::delete((string) ($_POST['slug'] ?? ''));
        if (!$result['ok']) {
            flash('error', (string) $result['error']);
        } else {
            flash('success', 'İçerik türü silindi.');
        }
        redirect('/admin/icerik-turleri');
    }

    public function fields(): void
    {
        $type = ContentType::find((string) ($_GET['tur'] ?? ''));
        if ($type === null) {
            flash('error', 'İçerik türü bulunamadı.');
            redirect('/admin/icerik-turleri');
        }
        $this->render('admin/content-types/fields', [
            'pageTitle' => 'Alanlar: ' . $type['name'],
            'type' => $type,
            'fields' => ContentType::fields($type['slug']),
        ]);
    }

    public function addField(): void
    {
        verify_csrf();
        $slug = (string) ($_POST['tur'] ?? '');
        $options = array_map('trim', explode(',', (string) ($_POST['options'] ?? '')));
        $result = ContentType::addField(
            $slug,
            (string) ($_POST['key'] ?? ''),
            (string) ($_POST['label'] ?? ''),
            (string) ($_POST['type'] ?? 'text'),
            $options,
            !empty($_POST['required'])
        );
        if (!$result['ok']) {
            flash('error', (string) $result['error']);
            redirect('/admin/icerik-turleri/alanlar?tur=' . rawurlencode($slug));
        }
        flash('success', 'Alan eklendi.');
        redirect('/admin/icerik-turleri/alanlar?tur=' . rawurlencode($slug));
    }

    public function deleteField(): void
    {
        verify_csrf();
        $slug = (string) ($_POST['tur'] ?? '');
        $result = ContentType::deleteField($slug, (string) ($_POST['key'] ?? ''));
        if (!$result['ok']) {
            flash('error', (string) $result['error']);
        } else {
            flash('success', 'Alan silindi.');
        }
        redirect('/admin/icerik-turleri/alanlar?tur=' . rawurlencode($slug));
    }

    public function entries(): void
    {
        $type = ContentType::find((string) ($_GET['tur'] ?? ''));
        if ($type === null) {
            flash('error', 'İçerik türü bulunamadı.');
            redirect('/admin/icerik-turleri');
        }
        $page = max(1, (int) ($_GET['sayfa'] ?? 1));
        $result = Post::paginate($type['slug'], $page, 20, null, null);
        $this->render('admin/content-types/entries', [
            'pageTitle' => $type['name'] . ' kayıtları',
            'type' => $type,
            'entries' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
        ]);
    }

    public function entry(): void
    {
        $type = ContentType::find((string) ($_GET['tur'] ?? ''));
        if ($type === null) {
            flash('error', 'İçerik türü bulunamadı.');
            redirect('/admin/icerik-turleri');
        }
        $id = (int) ($_GET['id'] ?? 0);
        $entry = null;
        if ($id > 0) {
            $entry = Post::find($id);
            if ($entry === null || $entry['type'] !== $type['slug']) {
                flash('error', 'Kayıt bulunamadı.');
                redirect('/admin/icerik-turleri/kayitlar?tur=' . rawurlencode($type['slug']));
            }
        }
        $fields = ContentType::fields($type['slug']);
        $values = $entry !== null ? ContentType::values((int) $entry['id']) : [];
        $this->render('admin/content-types/entry-form', [
            'pageTitle' => ($entry === null ? 'Yeni ' : 'Düzenle: ') . $type['singular'],
            'type' => $type,
            'fields' => $fields,
            'entry' => $entry,
            'values' => $values,
            'errors' => [],
        ]);
    }

    public function saveEntry(): void
    {
        verify_csrf();
        $slug = (string) ($_POST['tur'] ?? '');
        $type = ContentType::find($slug);
        if ($type === null) {
            flash('error', 'İçerik türü bulunamadı.');
            redirect('/admin/icerik-turleri');
        }
        $id = (int) ($_POST['id'] ?? 0);
        $existing = null;
        if ($id > 0) {
            $existing = Post::find($id);
            if ($existing === null || $existing['type'] !== $slug) {
                flash('error', 'Kayıt bulunamadı.');
                redirect('/admin/icerik-turleri/kayitlar?tur=' . rawurlencode($slug));
            }
        }
        $fields = ContentType::fields($slug);
        $title = trim((string) ($_POST['title'] ?? ''));
        $content = (string) ($_POST['content'] ?? '');
        $status = (string) ($_POST['status'] ?? 'draft');
        if (!in_array($status, ['draft', 'published'], true)) {
            $status = 'draft';
        }
        $slugInput = trim((string) ($_POST['slug'] ?? ''));
        $excerpt = trim((string) ($_POST['excerpt'] ?? ''));
        $seoTitle = trim((string) ($_POST['seo_title'] ?? ''));
        $seoDescription = trim((string) ($_POST['seo_description'] ?? ''));
        $errors = [];
        if ($title === '') {
            $errors['title'] = 'Başlık zorunludur.';
        } elseif (mb_strlen($title, 'UTF-8') > 200) {
            $errors['title'] = 'Başlık en fazla 200 karakter olabilir.';
        }
        if (trim($content) === '') {
            $errors['content'] = 'İçerik zorunludur.';
        }
        $fieldInput = [];
        foreach ($fields as $field) {
            $fieldInput[$field['key']] = (string) ($_POST['fields'][$field['key']] ?? '');
        }
        $validated = ['values' => $fieldInput, 'errors' => []];
        if ($errors === []) {
            $validated = ContentType::validate($fieldInput, $fields);
            $errors = $validated['errors'];
        }
        if ($errors !== []) {
            http_response_code(422);
            $this->render('admin/content-types/entry-form', [
                'pageTitle' => ($existing === null ? 'Yeni ' : 'Düzenle: ') . $type['singular'],
                'type' => $type,
                'fields' => $fields,
                'entry' => [
                    'id' => $existing['id'] ?? null,
                    'title' => $title,
                    'slug' => $slugInput,
                    'excerpt' => $excerpt,
                    'content' => $content,
                    'status' => $status,
                    'seo_title' => $seoTitle,
                    'seo_description' => $seoDescription,
                    'published_at' => $existing['published_at'] ?? null,
                ],
                'values' => $validated['values'],
                'errors' => $errors,
            ]);
            return;
        }
        $finalSlug = Post::uniqueSlug(slugify($slugInput !== '' ? $slugInput : $title), $id > 0 ? $id : null);
        if ($excerpt === '') {
            $excerpt = excerpt_text(Security::sanitizeHtml($content), 180);
        }
        $data = [
            'type' => $slug,
            'title' => mb_substr($title, 0, 200, 'UTF-8'),
            'slug' => $finalSlug,
            'excerpt' => mb_substr($excerpt, 0, 400, 'UTF-8'),
            'content' => Security::sanitizeHtml($content),
            'category_id' => null,
            'status' => $status,
            'featured_image' => '',
            'is_headline' => 0,
            'seo_title' => $seoTitle,
            'seo_description' => $seoDescription,
            'focus_keyword' => '',
            'robots' => '',
            'published_at' => $status === 'published' ? (string) ($existing['published_at'] ?? date('Y-m-d H:i:s')) : null,
            'author_id' => $existing['author_id'] ?? (Auth::user() !== null ? (int) Auth::user()['id'] : null),
        ];
        if ($existing === null) {
            $newId = Post::create($data);
        } else {
            $newId = (int) $existing['id'];
            $oldSlug = (string) ($existing['slug'] ?? '');
            if ($oldSlug !== '' && $oldSlug !== $finalSlug) {
                Redirect::create('/' . $oldSlug, '/' . $finalSlug);
            }
            Post::update($newId, $data);
        }
        ContentType::saveValues($newId, $validated['values']);
        flash('success', $type['singular'] . ($existing === null ? ' oluşturuldu.' : ' güncellendi.'));
        redirect('/admin/icerik-turleri/kayitlar?tur=' . rawurlencode($slug));
    }

    public function deleteEntry(): void
    {
        verify_csrf();
        $slug = (string) ($_POST['tur'] ?? '');
        $id = (int) ($_POST['id'] ?? 0);
        $entry = Post::find($id);
        if ($entry === null || $entry['type'] !== $slug) {
            flash('error', 'Kayıt bulunamadı.');
        } else {
            Post::delete($id);
            flash('success', 'Kayıt silindi.');
        }
        redirect('/admin/icerik-turleri/kayitlar?tur=' . rawurlencode($slug));
    }
}
