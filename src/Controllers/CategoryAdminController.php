<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Category;

final class CategoryAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        \App\Core\Auth::requireRole('editor');
    }

    public function index(): void
    {
        $this->render('admin/categories/index', [
            'pageTitle' => 'Kategoriler',
            'categories' => Category::all(),
        ]);
    }

    public function create(): void
    {
        verify_csrf();
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
            flash('error', 'Kategori adı zorunludur ve en fazla 100 karakter olabilir.');
            redirect('/admin/categories');
        }
        if (mb_strlen($description, 'UTF-8') > 300) {
            flash('error', 'Açıklama en fazla 300 karakter olabilir.');
            redirect('/admin/categories');
        }
        $slug = Category::uniqueSlug(slugify($name));
        Category::create($name, $slug, $description);
        flash('success', 'Kategori oluşturuldu.');
        redirect('/admin/categories');
    }

    public function edit(string $id): void
    {
        $category = Category::find((int) $id);
        if ($category === null) {
            flash('error', 'Kategori bulunamadı.');
            redirect('/admin/categories');
        }
        $this->render('admin/categories/edit', [
            'pageTitle' => 'Kategori Düzenle',
            'category' => $category,
        ]);
    }

    public function update(string $id): void
    {
        verify_csrf();
        $categoryId = (int) $id;
        $category = Category::find($categoryId);
        if ($category === null) {
            flash('error', 'Kategori bulunamadı.');
            redirect('/admin/categories');
        }
        $name = trim((string) ($_POST['name'] ?? ''));
        $slugInput = trim((string) ($_POST['slug'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));

        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
            flash('error', 'Kategori adı zorunludur ve en fazla 100 karakter olabilir.');
            redirect('/admin/categories/' . $categoryId . '/edit');
        }
        if (mb_strlen($description, 'UTF-8') > 300) {
            flash('error', 'Açıklama en fazla 300 karakter olabilir.');
            redirect('/admin/categories/' . $categoryId . '/edit');
        }
        $slug = Category::uniqueSlug(slugify($slugInput !== '' ? $slugInput : $name), $categoryId);
        Category::update($categoryId, $name, $slug, $description);
        flash('success', 'Kategori güncellendi.');
        redirect('/admin/categories');
    }

    public function destroy(string $id): void
    {
        verify_csrf();
        $category = Category::find((int) $id);
        if ($category === null) {
            flash('error', 'Kategori bulunamadı.');
            redirect('/admin/categories');
        }
        Category::delete((int) $id);
        flash('success', 'Kategori silindi. Yazılar kategorisiz kaldı.');
        redirect('/admin/categories');
    }
}
