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
            'parentCategories' => array_values(array_filter(Category::all(), static fn (array $item): bool => empty($item['parent_id']))),
        ]);
    }

    public function create(): void
    {
        verify_csrf();
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $parentId = $this->parentIdFromPost();
        if (($_POST['parent_id'] ?? '') !== '' && $parentId === null) {
            flash('error', 'Alt kategori için geçerli bir üst kategori seçin.');
            redirect('/admin/kategoriler');
        }
        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
            flash('error', 'Kategori adı zorunludur ve en fazla 100 karakter olabilir.');
            redirect('/admin/kategoriler');
        }
        if (mb_strlen($description, 'UTF-8') > 300) {
            flash('error', 'Açıklama en fazla 300 karakter olabilir.');
            redirect('/admin/kategoriler');
        }
        $slug = Category::uniqueSlug(slugify($name));
        Category::create($name, $slug, $description, $parentId);
        flash('success', 'Kategori oluşturuldu.');
        redirect('/admin/kategoriler');
    }

    public function edit(string $id): void
    {
        $category = Category::find((int) $id);
        if ($category === null) {
            flash('error', 'Kategori bulunamadı.');
            redirect('/admin/kategoriler');
        }
        $this->render('admin/categories/edit', [
            'pageTitle' => 'Kategori Düzenle',
            'category' => $category,
            'parentCategories' => array_values(array_filter(Category::all(), static fn (array $item): bool => empty($item['parent_id']) && (int) $item['id'] !== (int) $category['id'])),
        ]);
    }

    public function update(string $id): void
    {
        verify_csrf();
        $categoryId = (int) $id;
        $category = Category::find($categoryId);
        if ($category === null) {
            flash('error', 'Kategori bulunamadı.');
            redirect('/admin/kategoriler');
        }
        $name = trim((string) ($_POST['name'] ?? ''));
        $slugInput = trim((string) ($_POST['slug'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $parentId = $this->parentIdFromPost($categoryId);
        if (($_POST['parent_id'] ?? '') !== '' && $parentId === null) {
            flash('error', 'Alt kategori için geçerli bir üst kategori seçin.');
            redirect('/admin/kategoriler/' . $categoryId . '/edit');
        }

        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
            flash('error', 'Kategori adı zorunludur ve en fazla 100 karakter olabilir.');
            redirect('/admin/kategoriler/' . $categoryId . '/edit');
        }
        if (mb_strlen($description, 'UTF-8') > 300) {
            flash('error', 'Açıklama en fazla 300 karakter olabilir.');
            redirect('/admin/kategoriler/' . $categoryId . '/edit');
        }
        $slug = Category::uniqueSlug(slugify($slugInput !== '' ? $slugInput : $name), $categoryId);
        Category::update($categoryId, $name, $slug, $description, $parentId);
        flash('success', 'Kategori güncellendi.');
        redirect('/admin/kategoriler');
    }

    public function destroy(string $id): void
    {
        verify_csrf();
        $category = Category::find((int) $id);
        if ($category === null) {
            flash('error', 'Kategori bulunamadı.');
            redirect('/admin/kategoriler');
        }
        Category::delete((int) $id);
        flash('success', 'Kategori silindi. Yazılar kategorisiz kaldı.');
        redirect('/admin/kategoriler');
    }

    private function parentIdFromPost(?int $excludeId = null): ?int
    {
        $raw = trim((string) ($_POST['parent_id'] ?? ''));
        if ($raw === '') {
            return null;
        }
        $parentId = filter_var($raw, FILTER_VALIDATE_INT);
        if ($parentId === false || $parentId < 1 || $parentId === $excludeId) {
            return null;
        }
        foreach (Category::all() as $category) {
            if ((int) $category['id'] === $parentId && empty($category['parent_id'])) {
                return $parentId;
            }
        }
        return null;
    }
}
