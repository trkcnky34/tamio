<?php
/** @var array<string, mixed> $author */
?>
<form method="post" action="<?= e(url('/admin/bot/yazarlar/' . $author['id'])) ?>" class="panel narrow-panel">
    <?= csrf_field() ?>
    <label class="field-label" for="author-name">Ad</label>
    <input id="author-name" type="text" name="name" value="<?= e($author['name']) ?>" required>

    <label class="field-label" for="author-bio">Bio / Tema</label>
    <input id="author-bio" type="text" name="bio" value="<?= e($author['bio']) ?>">

    <label class="field-label" for="author-style">Ton</label>
    <input id="author-style" type="text" name="style" value="<?= e($author['style']) ?>">

    <div class="form-buttons">
        <button type="submit" class="btn btn-primary">Kaydet</button>
        <a class="btn btn-ghost" href="<?= e(url('/admin/bot/yazarlar')) ?>">Vazgeç</a>
    </div>
</form>
