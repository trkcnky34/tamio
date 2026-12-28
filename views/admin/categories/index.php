<?php

declare(strict_types=1);

/** @var list<array<string, mixed>> $categories */
/** @var list<array<string, mixed>> $parentCategories */
?>
<?php $categories = $categories ?? []; ?>
<div class="panel">
    <h2 class="panel-title">Yeni kategori</h2>
    <form method="post" action="<?= e(url('/admin/kategoriler')) ?>" class="inline-form">
        <?= csrf_field() ?>
        <div class="field">
            <label for="cat-name">Ad</label>
            <input id="cat-name" type="text" name="name" maxlength="100" required placeholder="Örn. Rehberler">
        </div>
        <div class="field">
            <label for="cat-parent">Üst kategori</label>
            <select id="cat-parent" name="parent_id">
                <option value="">Ana kategori</option>
                <?php foreach (($parentCategories ?? []) as $parent): ?>
                    <option value="<?= (int) $parent['id'] ?>"><?= e($parent['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field field-grow">
            <label for="cat-desc">Açıklama</label>
            <input id="cat-desc" type="text" name="description" maxlength="300" placeholder="Kategori hakkında kısa açıklama (SEO için faydalı)">
        </div>
        <button type="submit" class="btn btn-primary">Ekle</button>
    </form>
</div>

<div class="panel">
    <h2 class="panel-title">Kategoriler</h2>
    <?php if ($categories === []): ?>
        <p class="muted">Henüz kategori yok.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Ad</th>
                    <th>Slug</th>
                    <th>Yazı</th>
                    <th class="table-actions-col">İşlemler</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td>
                            <a class="strong-link" href="<?= e(url('/admin/kategoriler/' . $category['id'] . '/edit')) ?>">
                                <?= !empty($category['parent_id']) ? '<span class="category-indent" aria-hidden="true">↳</span>' : '' ?><?= e($category['name']) ?>
                            </a>
                            <?php if (!empty($category['parent_name'])): ?><small class="slug">Üst kategori: <?= e($category['parent_name']) ?></small><?php endif; ?>
                            <?php if ($category['description'] !== ''): ?><small class="slug"><?= e($category['description']) ?></small><?php endif; ?>
                        </td>
                        <td><code><?= e($category['slug']) ?></code></td>
                        <td><a class="category-count-link" href="<?= e(url('/admin/posts?category_id=' . (int) $category['id'] . '&durum=published')) ?>" aria-label="<?= e($category['name']) ?> kategorisindeki <?= (int) $category['post_count'] ?> yazıyı göster"><?= (int) $category['post_count'] ?></a></td>
                        <td class="table-actions">
                            <a class="table-action" href="<?= e(url('/admin/kategoriler/' . $category['id'] . '/edit')) ?>">Düzenle</a>
                            <form method="post" action="<?= e(url('/admin/kategoriler/' . $category['id'] . '/delete')) ?>" data-confirm="“<?= e($category['name']) ?>” kategorisi silinsin mi? Yazılar kategorisiz kalır.">
                                <?= csrf_field() ?>
                                <button type="submit" class="table-action danger">Sil</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
