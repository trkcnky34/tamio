<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Media;
use App\Models\Post;

final class MediaAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        \App\Core\Auth::requireRole('editor');
    }

    public function index(): void
    {
        $posts = Post::paginate('post', 1, 1000, null, null)['items'];
        $pages = Post::paginate('page', 1, 1000, null, null)['items'];
        $contents = array_merge($posts, $pages);
        usort($contents, static fn (array $a, array $b): int => strcasecmp((string) $a['title'], (string) $b['title']));

        $filter = (string) ($_GET['filtre'] ?? '');
        $items = Media::all();
        if ($filter === 'alt-eksik') {
            $items = array_values(array_filter(
                $items,
                static fn (array $item): bool => trim((string) ($item['alt'] ?? '')) === ''
            ));
        } else {
            $filter = '';
        }

        $this->render('admin/media/index', [
            'pageTitle' => 'Medya Kütüphanesi',
            'items' => $items,
            'contents' => $contents,
            'filter' => $filter,
        ]);
    }

    public function uploadBulk(): void
    {
        verify_csrf();
        [$paths, $errors] = Media::handleUploads();
        if ($errors !== []) {
            flash('error', implode(' ', $errors));
        }
        if ($paths !== []) {
            flash('success', count($paths) . ' görsel yüklendi.');
        }
        redirect('/admin/medya');
    }

    public function setSource(): void
    {
        verify_csrf();
        $path = trim((string) ($_POST['path'] ?? ''));
        $source = trim((string) ($_POST['source'] ?? ''));
        if (!Media::isStoredPath($path)) {
            flash('error', 'Geçersiz görsel yolu.');
            redirect('/admin/medya');
        }
        Media::setSource($path, $source);
        flash('success', 'Görsel kaynağı güncellendi.');
        redirect('/admin/medya');
    }

    public function upload(): void
    {
        verify_csrf();
        [$path, $error] = Media::handleUpload();
        if ($error !== null) {
            flash('error', $error);
        } elseif ($path === null) {
            flash('error', 'Görsel seçilmedi.');
        } else {
            flash('success', 'Görsel yüklendi: ' . (string) $path);
        }
        redirect('/admin/medya');
    }

    public function uploadJson(): void
    {
        verify_csrf();
        header('Content-Type: application/json; charset=utf-8');
        [$path, $error] = Media::handleUpload();
        if ($error !== null) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => $error], JSON_UNESCAPED_UNICODE);
            return;
        }
        if ($path === null) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Görsel seçilmedi.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        echo json_encode([
            'ok' => true,
            'path' => (string) $path,
            'url' => image_url((string) $path),
        ], JSON_UNESCAPED_UNICODE);
    }

    public function listJson(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $items = array_values(array_filter(
            Media::all(),
            // Sorumlu varyantlar (-320w. gibi) seçiciye gösterilmez; yalnızca ana dosyalar listelenir.
            static fn (array $item): bool => preg_match('/-\d+w\./', basename((string) $item['path'])) === 0
        ));
        foreach ($items as &$item) {
            $url = image_url((string) $item['path']);
            $item['url'] = $url;
            if ((int) $item['width'] > 320) {
                $thumbPath = (string) preg_replace(
                    '/\.[^.]+$/',
                    '-320w.' . pathinfo((string) $item['path'], PATHINFO_EXTENSION),
                    (string) $item['path']
                );
                $item['thumb'] = image_url($thumbPath);
            } else {
                $item['thumb'] = $url;
            }
            unset($item['fullPath'], $item['size'], $item['modified'], $item['used'], $item['usedBy']);
        }
        unset($item);
        echo json_encode(['ok' => true, 'items' => $items], JSON_UNESCAPED_UNICODE);
    }

    public function delete(): void
    {
        verify_csrf();
        $path = trim((string) ($_POST['path'] ?? ''));
        [$ok, $error] = Media::delete($path);
        if ($ok) {
            flash('success', 'Görsel silindi.');
        } else {
            flash('error', $error ?? 'Görsel silinemedi.');
        }
        redirect('/admin/medya');
    }

    public function setAlt(): void
    {
        verify_csrf();
        $path = trim((string) ($_POST['path'] ?? ''));
        $alt = trim((string) ($_POST['alt'] ?? ''));
        if (!Media::isStoredPath($path)) {
            flash('error', 'Geçersiz görsel yolu.');
            redirect('/admin/medya');
        }
        Media::setAlt($path, $alt);
        flash('success', 'Alt metin güncellendi.');
        redirect('/admin/medya');
    }

    public function addToPost(): void
    {
        verify_csrf();
        $path = trim((string) ($_POST['path'] ?? ''));
        $postId = (int) ($_POST['post_id'] ?? 0);
        $mode = (string) ($_POST['mode'] ?? 'featured');
        if (!in_array($mode, ['featured', 'content'], true)) {
            $mode = 'featured';
        }
        $error = Media::addToPost($postId, $path, $mode);
        if ($error !== null) {
            flash('error', $error);
        } else {
            flash('success', $mode === 'featured'
                ? 'Görsel öne çıkan görsel olarak eklendi.'
                : 'Görsel yazı içeriğine eklendi.');
        }
        redirect('/admin/medya');
    }

    public function replace(): void
    {
        verify_csrf();
        $oldPath = trim((string) ($_POST['path'] ?? ''));
        if (!Media::isStoredPath($oldPath)) {
            flash('error', 'Eski görsel bulunamadı veya yolu geçersiz.');
            redirect('/admin/medya');
            return;
        }
        [$newPath, $error] = \App\Models\Media::handleUpload();
        if ($error !== null) {
            flash('error', $error);
            redirect('/admin/medya');
            return;
        }
        if ($newPath === null || $oldPath === '') {
            flash('error', 'Geçersiz istek.');
            redirect('/admin/medya');
            return;
        }
        [$ok, $replaceError] = Media::replace($oldPath, $newPath);
        if (!$ok) {
            Media::delete($newPath);
            flash('error', $replaceError ?? 'Görsel değiştirilemedi.');
            redirect('/admin/medya');
            return;
        }
        flash('success', $replaceError ?? 'Görsel değiştirildi.');
        redirect('/admin/medya');
    }

}
