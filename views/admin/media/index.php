<?php
declare(strict_types=1);

/** @var list<array<string, mixed>> $items */
/** @var list<array<string, mixed>> $contents */
/** @var string $filter */
?>
<?php $items = $items ?? []; $contents = $contents ?? []; $filter = $filter ?? ''; $hasContents = $contents !== []; ?>
<div class="panel">
    <h2 class="panel-title">Görsel yükle</h2>
    <form method="post" action="<?= e(url('/admin/medya/toplu-yukle')) ?>" enctype="multipart/form-data" class="inline-form">
        <?= csrf_field() ?>
        <div class="field field-grow">
            <label for="media-files">Görsel (bir veya birden fazla · JPEG, PNG, WebP, GIF · en fazla 5 MB)</label>
            <input id="media-files" type="file" name="files[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple required>
        </div>
        <button type="submit" class="btn btn-primary">Yükle</button>
    </form>
    <p class="hint">Yüklenen görseller GD ile yeniden kodlanır ve rastgele bir adla kaydedilir.</p>
</div>

<div class="page-actions">
    <div class="tabs">
        <a class="tab<?= $filter === '' ? ' active' : '' ?>" href="<?= e(url('/admin/medya')) ?>"<?= $filter === '' ? ' aria-current="page"' : '' ?>>Tümü</a>
        <a class="tab<?= $filter === 'alt-eksik' ? ' active' : '' ?>" href="<?= e(url('/admin/medya?filtre=alt-eksik')) ?>"<?= $filter === 'alt-eksik' ? ' aria-current="page"' : '' ?>>Alt metni eksik</a>
        <a class="tab<?= $filter === 'kullanilmayan' ? ' active' : '' ?>" href="<?= e(url('/admin/medya?filtre=kullanilmayan')) ?>"<?= $filter === 'kullanilmayan' ? ' aria-current="page"' : '' ?>>Kullanılmayanlar</a>
    </div>
</div>

<div class="panel">
    <h2 class="panel-title">Medya kütüphanesi</h2>
    <?php if ($items === []): ?>
        <p class="muted"><?= $filter === 'alt-eksik' ? 'Alt metni eksik görsel bulunmuyor.' : ($filter === 'kullanilmayan' ? 'Kullanılmayan görsel bulunmuyor.' : 'Henüz görsel yok. Yukarıdan yükleyin.') ?></p>
    <?php else: ?>
        <div class="media-grid">
            <?php foreach ($items as $item): ?>
                <?php $previewAlt = trim((string) ($item['alt'] ?? '')) !== '' ? (string) $item['alt'] : (string) $item['name']; ?>
                <article class="media-card">
                    <img src="<?= e(url((string) $item['path'])) ?>" alt="<?= e($previewAlt) ?>" loading="lazy">
                    <div class="media-meta">
                        <code><?= e((string) $item['name']) ?></code>
                        <small class="slug"><?= (int) $item['width'] ?>×<?= (int) $item['height'] ?> · <?= number_format((int) $item['size'] / 1024, 1) ?> KB</small>
                    </div>
                    <div class="media-usage">
                        <?php if ($item['used']): ?>
                            <span>Kullanılıyor: <?= e(implode(', ', array_map(static fn (array $u): string => $u['title'], $item['usedBy']))) ?></span>
                        <?php else: ?>
                            <span class="muted">Kullanılmıyor</span>
                        <?php endif; ?>
                    </div>
                    <form method="post" action="<?= e(url('/admin/medya/yaziya-ekle')) ?>" class="media-add-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="path" value="<?= e((string) $item['path']) ?>">
                        <?php if (!$hasContents): ?>
                            <p class="muted">Eklenecek yazı/sayfa yok.</p>
                        <?php else: ?>
                        <select name="post_id" aria-label="<?= e((string) $item['name']) ?> için yazı seçin" required>
                            <option value="">— Yazı seçin —</option>
                            <?php foreach ($contents as $content): ?>
                                <option value="<?= (int) $content['id'] ?>"><?= e(($content['type'] === 'page' ? '[Sayfa] ' : '') . $content['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="mode" aria-label="<?= e((string) $item['name']) ?> ekleme biçimi">
                            <option value="featured">Öne çıkan</option>
                            <option value="content">İçeriğe ekle</option>
                        </select>
                        <button type="submit" class="btn btn-primary btn-block">Yazıya ekle</button>
                        <?php endif; ?>
                    </form>
                    <form method="post" action="<?= e(url('/admin/medya/alt')) ?>" class="media-alt-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="path" value="<?= e((string) $item['path']) ?>">
                        <input type="text" name="alt" value="<?= e((string) ($item['alt'] ?? '')) ?>" placeholder="Alt metin" aria-label="<?= e((string) $item['name']) ?> alt metin">
                        <button type="submit" class="btn btn-primary btn-sm">Kaydet</button>
                    </form>
                    <form method="post" action="<?= e(url('/admin/medya/kaynak')) ?>" class="media-source-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="path" value="<?= e((string) $item['path']) ?>">
                        <input type="text" name="source" value="<?= e((string) ($item['source'] ?? '')) ?>" placeholder="Görsel kaynağı" aria-label="<?= e((string) $item['name']) ?> kaynağı">
                        <button type="submit" class="btn btn-primary btn-sm">Kaynak</button>
                    </form>
                    <button type="button" class="btn btn-ghost btn-sm" data-media-crop data-path="<?= e((string) $item['path']) ?>" data-src="<?= e(url((string) $item['path'])) ?>" data-name="<?= e((string) $item['name']) ?>">Kırp</button>
                    <form method="post" action="<?= e(url('/admin/medya/degistir')) ?>" enctype="multipart/form-data" class="media-replace-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="path" value="<?= e((string) $item['path']) ?>">
                        <input type="file" name="featured_image" accept="image/jpeg,image/png,image/webp,image/gif" aria-label="<?= e((string) $item['name']) ?> yerine yeni görsel" required>
                        <button type="submit" class="btn btn-ghost btn-sm">Değiştir</button>
                    </form>
                    <form method="post" action="<?= e(url('/admin/medya/sil')) ?>" data-confirm="“<?= e((string) $item['name']) ?>” silinsin mi?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="path" value="<?= e((string) $item['path']) ?>">
                        <button type="submit" class="table-action danger"<?= $item['used'] ? ' disabled' : '' ?>>Sil</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<dialog id="crop-dialog" class="dialog crop-dialog" aria-labelledby="crop-dialog-title">
    <form id="crop-form" method="post" action="<?= e(url('/admin/medya/kirp')) ?>">
        <?= csrf_field() ?>
        <h2 id="crop-dialog-title" class="dialog-title">Görseli kırp</h2>
        <p class="hint">Kırpmak istediğiniz alanı görsel üzerinde sürükleyerek seçin. Özgün görsel korunur; kırpılmış yeni bir kopya kaydedilir.</p>
        <input type="hidden" name="path" id="crop-path" value="">
        <input type="hidden" name="x" id="crop-x" value="">
        <input type="hidden" name="y" id="crop-y" value="">
        <input type="hidden" name="w" id="crop-w" value="">
        <input type="hidden" name="h" id="crop-h" value="">
        <div id="crop-stage" class="crop-stage">
            <img id="crop-image" alt="Kırpılacak görsel" draggable="false">
            <div id="crop-box" class="crop-box" hidden></div>
        </div>
        <p id="crop-info" class="hint" aria-live="polite"></p>
        <p id="crop-error" class="field-error" role="alert" hidden></p>
        <div class="dialog-actions">
            <button type="button" id="crop-cancel" class="btn btn-ghost">Vazgeç</button>
            <button type="submit" id="crop-submit" class="btn btn-primary">Kırp ve kaydet</button>
        </div>
    </form>
</dialog>
