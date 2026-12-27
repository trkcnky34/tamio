<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Author;

final class AuthorAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        \App\Core\Auth::requireRole('admin');
    }

    public function index(): void
    {
        $this->render('admin/authors/index', [
            'pageTitle' => 'Bot Yazarları',
            'authors' => Author::all(),
        ]);
    }

    public function create(): void
    {
        verify_csrf();
        $name = trim((string) ($_POST['name'] ?? ''));
        $bio = trim((string) ($_POST['bio'] ?? ''));
        $style = trim((string) ($_POST['style'] ?? ''));
        if ($name === '' || mb_strlen($name, 'UTF-8') > 120) {
            flash('error', 'Yazar adı zorunludur.');
            redirect('/admin/bot/yazarlar');
        }
        $slug = Author::uniqueSlug(slugify($name));
        Author::create($name, $slug, $bio, $style);
        flash('success', 'Yazar oluşturuldu.');
        redirect('/admin/bot/yazarlar');
    }

    public function edit(string $id): void
    {
        $author = Author::find((int) $id);
        if ($author === null) {
            flash('error', 'Yazar bulunamadı.');
            redirect('/admin/bot/yazarlar');
        }
        $this->render('admin/authors/edit', [
            'pageTitle' => 'Yazar Düzenle',
            'author' => $author,
        ]);
    }

    public function update(string $id): void
    {
        verify_csrf();
        $authorId = (int) $id;
        $author = Author::find($authorId);
        if ($author === null) {
            flash('error', 'Yazar bulunamadı.');
            redirect('/admin/bot/yazarlar');
        }
        $name = trim((string) ($_POST['name'] ?? ''));
        $bio = trim((string) ($_POST['bio'] ?? ''));
        $style = trim((string) ($_POST['style'] ?? ''));
        if ($name === '') {
            flash('error', 'Yazar adı zorunludur.');
            redirect('/admin/bot/yazarlar/' . $authorId . '/duzenle');
        }
        $slug = Author::uniqueSlug(slugify($name), $authorId);
        Author::update($authorId, $name, $slug, $bio, $style);
        flash('success', 'Yazar güncellendi.');
        redirect('/admin/bot/yazarlar');
    }

    public function destroy(string $id): void
    {
        verify_csrf();
        $author = Author::find((int) $id);
        if ($author === null) {
            flash('error', 'Yazar bulunamadı.');
            redirect('/admin/bot/yazarlar');
        }
        Author::delete((int) $id);
        flash('success', 'Yazar silindi.');
        redirect('/admin/bot/yazarlar');
    }
}
