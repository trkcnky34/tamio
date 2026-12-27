<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Category;
use App\Models\Author;
use App\Models\Source;

final class SourceAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        \App\Core\Auth::requireRole('admin');
    }

    public function index(): void
    {
        $this->render('admin/sources/index', [
            'pageTitle' => 'Bot Kaynakları',
            'sources' => Source::all(),
            'categories' => Category::all(),
            'authors' => Author::all(),
        ]);
    }

    public function create(): void
    {
        verify_csrf();
        $name = trim((string) ($_POST['name'] ?? ''));
        $kind = 'rss';
        $url = trim((string) ($_POST['url'] ?? ''));
        $categoryId = ($_POST['category_id'] ?? '') !== '' ? (int) $_POST['category_id'] : null;
        $authorId = ($_POST['author_id'] ?? '') !== '' ? (int) $_POST['author_id'] : null;
        $enabled = isset($_POST['enabled']);
        if ($name === '' || $url === '' || !filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url)) {
            flash('error', 'Kaynak adı ve geçerli bir HTTP/HTTPS adres zorunludur.');
            redirect('/admin/bot/kaynaklar');
        }
        Source::create($name, $kind, $url, $categoryId, $authorId, $enabled);
        flash('success', 'Kaynak oluşturuldu.');
        redirect('/admin/bot/kaynaklar');
    }

    public function edit(string $id): void
    {
        $source = Source::find((int) $id);
        if ($source === null) {
            flash('error', 'Kaynak bulunamadı.');
            redirect('/admin/bot/kaynaklar');
        }
        $this->render('admin/sources/edit', [
            'pageTitle' => 'Kaynak Düzenle',
            'source' => $source,
            'categories' => Category::all(),
            'authors' => Author::all(),
        ]);
    }

    public function update(string $id): void
    {
        verify_csrf();
        $sourceId = (int) $id;
        $source = Source::find($sourceId);
        if ($source === null) {
            flash('error', 'Kaynak bulunamadı.');
            redirect('/admin/bot/kaynaklar');
        }
        $name = trim((string) ($_POST['name'] ?? ''));
        $kind = 'rss';
        $url = trim((string) ($_POST['url'] ?? ''));
        $categoryId = ($_POST['category_id'] ?? '') !== '' ? (int) $_POST['category_id'] : null;
        $authorId = ($_POST['author_id'] ?? '') !== '' ? (int) $_POST['author_id'] : null;
        $enabled = isset($_POST['enabled']);
        if ($name === '' || $url === '' || !filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url)) {
            flash('error', 'Kaynak adı ve geçerli bir HTTP/HTTPS adres zorunludur.');
            redirect('/admin/bot/kaynaklar/' . $sourceId . '/duzenle');
        }
        Source::update($sourceId, $name, $kind, $url, $categoryId, $authorId, $enabled);
        flash('success', 'Kaynak güncellendi.');
        redirect('/admin/bot/kaynaklar');
    }

    public function destroy(string $id): void
    {
        verify_csrf();
        $source = Source::find((int) $id);
        if ($source === null) {
            flash('error', 'Kaynak bulunamadı.');
            redirect('/admin/bot/kaynaklar');
        }
        Source::delete((int) $id);
        flash('success', 'Kaynak silindi.');
        redirect('/admin/bot/kaynaklar');
    }
}
