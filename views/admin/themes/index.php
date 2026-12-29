<?php

declare(strict_types=1);

/** @var list<array{slug:string,name:string,description:string,version:string,author:string,size:int,active:bool,type:string,files:int,screenshot:string,parent:string}> $themes */
/** @var string $active */
?>
<?php $themes = $themes ?? []; $active = $active ?? 'default'; ?>
<div class="panel">
    <h2 class="panel-title">Temalar</h2>
    <p class="hint">
        Etkin tema: <strong><?= e($active) ?></strong>. Önizleme, tema etkinleştirilmeden giriş yapmış yöneticiye açılır.
        Klasör temaları WordPress düzenini izler: <code>style.css</code>, <code>functions.php</code>,
        <code>layout.php</code>, <code>templates/</code> (hiyerarşi: <code>front-page.php</code>, <code>single-{slug}.php</code>,
        <code>category-{slug}.php</code>, <code>archive.php</code>, <code>index.php</code> …) ve <code>parts/</code> parçaları.
        <code>theme.json</code> içindeki <code>template</code> alanı bir üst tema belirtir.
    </p>
    <?php if ($themes === []): ?>
        <p class="muted">Henüz tema yok.</p>
    <?php else: ?>
    <div class="table-wrap theme-table-wrap">
        <table class="table themes-table">
            <thead>
            <tr>
                <th>Tema</th>
                <th>Tür</th>
                <th>Bilgi</th>
                <th>Boyut</th>
                <th>Durum</th>
                <th><span class="sr-only">İşlemler</span></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($themes as $theme): ?>
                <tr>
                    <td>
                        <div class="theme-summary">
                            <?php if ($theme['screenshot'] !== ''): ?>
                                <img class="theme-shot" src="<?= e($theme['screenshot']) ?>" alt="" width="120" height="90" loading="lazy">
                            <?php endif; ?>
                            <div>
                                <strong><?= e($theme['name']) ?></strong>
                                <small class="slug"><?= e($theme['slug']) ?></small>
                                <?php if ($theme['description'] !== ''): ?>
                                    <small class="slug"><?= e($theme['description']) ?></small>
                                <?php endif; ?>
                                <?php if ($theme['parent'] !== ''): ?>
                                    <small class="slug">Üst tema: <?= e($theme['parent']) ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td>
                        <?php if ($theme['type'] === 'folder'): ?>
                            Şablon teması
                            <br><small class="slug"><?= (int) $theme['files'] ?> dosya</small>
                        <?php else: ?>
                            CSS teması
                            <br><small class="slug">eski tip</small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($theme['version'] !== ''): ?>v<?= e($theme['version']) ?><?php endif; ?>
                        <?php if ($theme['author'] !== ''): ?><br><small class="slug"><?= e($theme['author']) ?></small><?php endif; ?>
                    </td>
                    <td><?= number_format((int) $theme['size'] / 1024, 1, ',', '.') ?> KB</td>
                    <td>
                        <?php if ($theme['active']): ?>
                            <span class="status status-published">Etkin</span>
                        <?php else: ?>
                            <span class="status status-draft">Pasif</span>
                        <?php endif; ?>
                    </td>
                    <td class="table-actions">
                        <a class="table-action" href="<?= e(url('/admin/temalar/duzenle?tema=' . rawurlencode($theme['slug']))) ?>">Düzenle</a>
                        <a class="table-action" href="<?= e(url('/?theme_preview=' . rawurlencode($theme['slug']))) ?>" target="_blank" rel="noopener">Önizle</a>
                        <a class="table-action" href="<?= e(url('/admin/temalar/indir?tema=' . rawurlencode($theme['slug']))) ?>"><?= $theme['type'] === 'folder' ? 'Zip indir' : 'İndir' ?></a>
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
                                <form method="post" action="<?= e(url('/admin/temalar/sil')) ?>" class="inline-form" data-confirm="“<?= e($theme['name']) ?>” teması silinsin mi? Bu işlem geri alınamaz.">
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

<details class="panel panel-collapsible">
    <summary class="panel-title">Yeni tema oluştur</summary>
    <form method="post" action="<?= e(url('/admin/temalar/yeni')) ?>" class="form-row">
        <?= csrf_field() ?>
        <label class="field-label" for="theme_name">Tema adı</label>
        <input id="theme_name" type="text" name="name" maxlength="60" placeholder="Örn. Koyu Dergi" required>
        <button type="submit" class="btn btn-primary">Tema oluştur</button>
    </form>
    <p class="hint">
        Tema bir klasör olarak oluşturulur: <code>style.css</code>, <code>theme.json</code>,
        <code>layout.php</code> ve <code>templates/</code> altında çekirdek şablonların kopyaları.
        Şablonları ve CSS dosyasını panelden düzenleyebilirsiniz.
    </p>
</details>

<details class="panel panel-collapsible">
    <summary class="panel-title">Tema yükle (zip)</summary>
    <form method="post" action="<?= e(url('/admin/temalar/ice-aktar')) ?>" enctype="multipart/form-data" class="form-stack">
        <?= csrf_field() ?>
        <div class="field-row">
            <div class="field">
                <label class="field-label" for="import_name">Tema adı (isteğe bağlı)</label>
                <input id="import_name" type="text" name="name" maxlength="60" placeholder="Boşsa style.css içindeki Theme Name kullanılır">
            </div>
            <div class="field">
                <label class="field-label" for="import_zip">Tema zip dosyası</label>
                <input id="import_zip" type="file" name="theme_zip" accept=".zip,application/zip" required>
            </div>
        </div>
        <p class="hint">
            Zip içinde en fazla 400 dosya ve 8 MB açılmış içerik olabilir. <code>style.css</code> zorunludur.
            Zip dosyasının en üstünde tek bir tema klasörü olabilir. Yükleme sonrası tema otomatik etkinleşmez.
        </p>
        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">İçe aktar</button>
        </div>
    </form>
</details>
