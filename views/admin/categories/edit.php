<?php

declare(strict_types=1);

/** @var array<string, mixed> $category */
/** @var list<array<string, mixed>> $parentCategories */
?>
<form method="post" action="<?= e(url('/admin/kategoriler/' . $category['id'])) ?>" class="panel narrow-panel">
    <?= csrf_field() ?>
    <label class="field-label" for="cat-name">Ad</label>
    <input id="cat-name" type="text" name="name" value="<?= e($category['name']) ?>" maxlength="100" required>

    <label class="field-label" for="cat-parent">Üst kategori</label>
    <select id="cat-parent" name="parent_id">
        <option value="">Ana kategori</option>
        <?php foreach (($parentCategories ?? []) as $parent): ?>
            <option value="<?= (int) $parent['id'] ?>"<?= (int) ($category['parent_id'] ?? 0) === (int) $parent['id'] ? ' selected' : '' ?>><?= e($parent['name']) ?></option>
        <?php endforeach; ?>
    </select>

    <label class="field-label" for="cat-slug">Slug</label>
    <input id="cat-slug" type="text" name="slug" value="<?= e($category['slug']) ?>" maxlength="100" pattern="[a-z0-9-]+">

    <label class="field-label" for="cat-desc">Açıklama</label>
    <textarea id="cat-desc" name="description" rows="3" maxlength="300"><?= e($category['description']) ?></textarea>

    <div class="form-buttons">
        <button type="submit" class="btn btn-primary">Kaydet</button>
        <a class="btn btn-ghost" href="<?= e(url('/admin/kategoriler')) ?>">Vazgeç</a>
    </div>
</form>
