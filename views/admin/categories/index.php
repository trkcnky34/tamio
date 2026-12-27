<?php

declare(strict_types=1);

/** @var list<array<string, mixed>> $categories */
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
                            <strong><?= e($category['name']) ?></strong>
                            <?php if ($category['description'] !== ''): ?><small class="slug"><?= e($category['description']) ?></small><?php endif; ?>
                        </td>
                        <td><code><?= e($category['slug']) ?></code></td>
                        <td><?= (int) $category['post_count'] ?></td>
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
