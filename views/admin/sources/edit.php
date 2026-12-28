<?php
/** @var array<string, mixed> $source */
/** @var list<array<string, mixed>> $categories */
/** @var list<array<string, mixed>> $authors */
?>
<?php $categories = $categories ?? []; $authors = $authors ?? []; ?>
<form method="post" action="<?= e(url('/admin/bot/kaynaklar/' . $source['id'])) ?>" class="panel narrow-panel">
    <?= csrf_field() ?>
    <label class="field-label" for="src-name">Ad</label>
    <input id="src-name" type="text" name="name" value="<?= e($source['name']) ?>" required>

    <input type="hidden" name="kind" value="rss">

    <label class="field-label" for="src-url">Adres</label>
    <input id="src-url" type="url" name="url" value="<?= e($source['url']) ?>" required>

    <label class="field-label" for="src-cat">Kategori</label>
    <select id="src-cat" name="category_id">
        <option value="">—</option>
        <?php foreach ($categories as $category): ?>
            <option value="<?= (int) $category['id'] ?>" <?= (int) $source['category_id'] === (int) $category['id'] ? 'selected' : '' ?>><?= !empty($category['parent_id']) ? '↳ ' : '' ?><?= e($category['name']) ?></option>
        <?php endforeach; ?>
    </select>

    <label class="field-label" for="src-author">Yazar</label>
    <select id="src-author" name="author_id">
        <option value="">—</option>
        <?php foreach ($authors as $author): ?>
            <option value="<?= (int) $author['id'] ?>" <?= (int) $source['author_id'] === (int) $author['id'] ? 'selected' : '' ?>><?= e($author['name']) ?></option>
        <?php endforeach; ?>
    </select>

    <label class="field-label"><input type="checkbox" name="enabled" <?= (int) $source['enabled'] === 1 ? 'checked' : '' ?>> Aktif</label>

    <div class="form-buttons">
        <button type="submit" class="btn btn-primary">Kaydet</button>
        <a class="btn btn-ghost" href="<?= e(url('/admin/bot/kaynaklar')) ?>">Vazgeç</a>
    </div>
</form>
