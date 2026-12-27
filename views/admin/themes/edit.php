<?php
declare(strict_types=1);

/** @var string $slug */
/** @var string $content */
/** @var bool $active */
/** @var array{name:string,description:string,version:string,author:string,tags:string} $meta */
?>
<form method="post" action="<?= e(url('/admin/temalar/kaydet')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="slug" value="<?= e($slug) ?>">

    <div class="panel">
        <h2 class="panel-title">Tema bilgileri</h2>
        <div class="field-row">
            <div class="field">
                <label class="field-label" for="theme_name">Tema adı</label>
                <input id="theme_name" type="text" name="theme_name" maxlength="80" value="<?= e($meta['name']) ?>">
            </div>
            <div class="field field-small">
                <label class="field-label" for="theme_version">Sürüm</label>
                <input id="theme_version" type="text" name="version" maxlength="20" value="<?= e($meta['version']) ?>">
            </div>
        </div>
        <label class="field-label" for="theme_description">Açıklama</label>
        <input id="theme_description" type="text" name="description" maxlength="160" value="<?= e($meta['description']) ?>">
        <label class="field-label" for="theme_author">Yazar</label>
        <input id="theme_author" type="text" name="author" maxlength="80" value="<?= e($meta['author']) ?>">
        <p class="hint">Bu bilgiler CSS dosyasının başındaki WordPress tarzı tema başlığına yazılır.</p>
    </div>

    <div class="panel">
        <h2 class="panel-title">Tema: <?= e($slug) ?><?= $active ? ' (etkin)' : '' ?></h2>
        <label class="field-label" for="theme_content">CSS</label>
        <textarea id="theme_content" name="content" rows="24" class="code-area" style="width:100%;"><?= e($content) ?></textarea>
        <p class="hint">Bu CSS, site.css üzerine eklenir. Tarayıcı önbelleğini temizleyerek değişiklikleri görün.</p>
        <div class="check-row">
            <input type="checkbox" id="activate_theme" name="activate" value="1">
            <label for="activate_theme">Kaydettikten sonra bu temayı etkinleştir</label>
        </div>
    </div>

    <div class="form-buttons">
        <button type="submit" class="btn btn-primary">Kaydet</button>
        <a class="btn" href="<?= e(url('/admin/temalar')) ?>">Geri</a>
        <a class="btn" href="<?= e(url('/?theme_preview=' . $slug)) ?>" target="_blank" rel="noopener">Önizle</a>
        <a class="btn" href="<?= e(url('/admin/temalar/indir?tema=' . $slug)) ?>">İndir</a>
    </div>
</form>

<div class="panel">
    <h2 class="panel-title">Tema işlemlerİ</h2>
    <div class="quick-actions">
        <form method="post" action="<?= e(url('/admin/temalar/sifirla')) ?>" class="inline-form" onsubmit="return confirm('Tema başlangıç CSS içeriğine sıfırlansın mı?');">
            <?= csrf_field() ?>
            <input type="hidden" name="slug" value="<?= e($slug) ?>">
            <button type="submit" class="btn">Başlangıç CSS içeriğine sıfırla</button>
        </form>
        <?php if (!$active && $slug !== 'default'): ?>
            <form method="post" action="<?= e(url('/admin/temalar/sil')) ?>" class="inline-form" onsubmit="return confirm('Temayı silmek istiyor musunuz?');">
                <?= csrf_field() ?>
                <input type="hidden" name="slug" value="<?= e($slug) ?>">
                <button type="submit" class="btn danger">Temayı sil</button>
            </form>
        <?php endif; ?>
    </div>
</div>