<?php
declare(strict_types=1);

/** @var list<array{slug:string,name:string,description:string,version:string,author:string,size:int,active:bool}> $themes */
/** @var string $active */
?>
<?php $themes = $themes ?? []; $active = $active ?? 'default'; ?>
<div class="panel">
    <h2 class="panel-title">Yeni tema</h2>
    <form method="post" action="<?= e(url('/admin/temalar/yeni')) ?>" class="form-row">
        <?= csrf_field() ?>
        <label class="field-label" for="theme_name">Tema adı</label>
        <input id="theme_name" type="text" name="name" maxlength="60" placeholder="Örn. Koyu Tema" required>
        <button type="submit" class="btn btn-primary">Tema oluştur</button>
    </form>
    <p class="hint">Yeni tema bir CSS dosyası olarak oluşturulur. CSS başlığına WordPress tarzı tema bilgileri eklenebilir.</p>
</div>

<div class="panel">
    <h2 class="panel-title">Tema içe aktar</h2>
    <form method="post" action="<?= e(url('/admin/temalar/ice-aktar')) ?>" enctype="multipart/form-data" class="form-stack">
        <?= csrf_field() ?>
        <div class="field-row">
            <div class="field">
                <label class="field-label" for="import_name">Tema adı</label>
                <input id="import_name" type="text" name="name" maxlength="60" placeholder="Örn. İçe Aktarılan Tema" required>
            </div>
            <div class="field">
                <label class="field-label" for="import_file">CSS dosyası</label>
                <input id="import_file" type="file" name="theme_file" accept=".css,text/css">
            </div>
        </div>
        <label class="field-label" for="import_content">Veya CSS içeriğini yapıştırın</label>
        <textarea id="import_content" name="content" rows="8" class="code-area" placeholder="/* Theme Name: ... */"></textarea>
        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">İçe aktar</button>
        </div>
    </form>
</div>

<div class="panel">
    <h2 class="panel-title">Temalar</h2>
    <p class="hint">Etkin tema: <strong><?= e($active) ?></strong>. Önizleme için tema etkinleştirilmeden de açılabilir.</p>
    <?php if ($themes === []): ?>
        <p class="muted">Henüz tema yok.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>Tema</th>
                <th>Bilgi</th>
                <th>Boyut</th>
                <th>Durum</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($themes as $theme): ?>
                <tr>
                    <td>
                        <strong><?= e($theme['name']) ?></strong>
                        <small class="slug"><?= e($theme['slug']) ?></small>
                        <?php if ($theme['description'] !== ''): ?>
                            <small class="slug"><?= e($theme['description']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($theme['version'] !== ''): ?>v<?= e($theme['version']) ?><?php endif; ?>
                        <?php if ($theme['author'] !== ''): ?><br><small class="slug"><?= e($theme['author']) ?></small><?php endif; ?>
                    </td>
                    <td><?= (int) $theme['size'] ?> bayt</td>
                    <td>
                        <?php if ($theme['active']): ?>
                            <span class="status status-published">Etkin</span>
                        <?php else: ?>
                            <span class="status status-draft">Pasif</span>
                        <?php endif; ?>
                    </td>
                    <td class="table-actions">
                        <a class="table-action" href="<?= e(url('/admin/temalar/duzenle?tema=' . $theme['slug'])) ?>">Düzenle</a>
                        <a class="table-action" href="<?= e(url('/?theme_preview=' . $theme['slug'])) ?>" target="_blank" rel="noopener">Önizle</a>
                        <a class="table-action" href="<?= e(url('/admin/temalar/indir?tema=' . $theme['slug'])) ?>">İndir</a>
                        <form method="post" action="<?= e(url('/admin/temalar/kopyala')) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="source" value="<?= e($theme['slug']) ?>">
                            <button type="submit" class="table-action">Kopyala</button>
                        </form>
                        <?php if (!$theme['active']): ?>
                            <form method="post" action="<?= e(url('/admin/temalar/aktif')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="slug" value="<?= e($theme['slug']) ?>">
                                <button type="submit" class="table-action">Etkinleştir</button>
                            </form>
                            <?php if ($theme['slug'] !== 'default'): ?>
                                <form method="post" action="<?= e(url('/admin/temalar/sil')) ?>" class="inline-form" onsubmit="return confirm('Temayı silmek istiyor musunuz?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="slug" value="<?= e($theme['slug']) ?>">
                                    <button type="submit" class="table-action danger">Sil</button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>