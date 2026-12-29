<?php

declare(strict_types=1);

/** @var string $slug */
/** @var string $content */
/** @var bool $active */
/** @var bool $legacy */
/** @var array{name:string,description:string,version:string,author:string,tags:string,type:string} $meta */
/** @var list<array{path:string,size:int,editable:bool}> $files */
/** @var string $file */
/** @var list<array{id:string,time:int,size:int}> $history */
?>
<?php
$files = $files ?? [];
$history = $history ?? [];
$file = $file ?? '';
$legacy = $legacy ?? false;
$type = $meta['type'] ?? 'css';
$isPhp = str_ends_with(strtolower($file), '.php');
$editUrl = static fn (string $path): string => url('/admin/temalar/duzenle?tema=' . rawurlencode($slug) . '&dosya=' . rawurlencode($path));
?>
<div class="quick-actions">
    <a class="btn" href="<?= e(url('/admin/temalar')) ?>">← Temalar</a>
    <a class="btn" href="<?= e(url('/?theme_preview=' . rawurlencode($slug))) ?>" target="_blank" rel="noopener">Önizle</a>
    <a class="btn" href="<?= e(url('/admin/temalar/indir?tema=' . rawurlencode($slug))) ?>"><?= $legacy ? 'CSS indir' : 'Zip indir' ?></a>
    <?php if (!$active): ?>
        <form method="post" action="<?= e(url('/admin/temalar/aktif')) ?>" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="slug" value="<?= e($slug) ?>">
            <button type="submit" class="btn btn-primary">Etkinleştir</button>
        </form>
    <?php else: ?>
        <span class="status status-published">Etkin tema</span>
    <?php endif; ?>
</div>

<?php if ($legacy): ?>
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
        <h2 class="panel-title">Tema: <?= e($slug) ?> (eski tip CSS teması)</h2>
        <p class="hint">Bu tema yalnızca CSS dosyasıdır ve çekirdek şablonlarla çalışır. Şablonlarını da düzenlemek için <a href="<?= e(url('/admin/temalar')) ?>">Temalar</a> sayfasından yeni bir şablon teması oluşturup bu CSS'i içine kopyalayabilirsiniz.</p>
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
    </div>
</form>
<?php else: ?>
<div class="editor-grid">
    <div class="editor-main">
        <form method="post" action="<?= e(url('/admin/temalar/kaydet')) ?>" class="panel">
            <?= csrf_field() ?>
            <input type="hidden" name="slug" value="<?= e($slug) ?>">
            <input type="hidden" name="file" value="<?= e($file) ?>">
            <h2 class="panel-title">Dosya düzenle: <code><?= e($file) ?></code></h2>
            <?php if ($isPhp): ?>
                <p class="alert alert-warning" role="note">
                    Bu bir PHP şablonu veya tema dosyasıdır; sitede kod olarak çalışır.
                    Yalnızca güvendiğiniz kodu kaydedin. Hatalı kod siteyi geçici olarak bozabilir;
                    önceki sürüm “Dosya geçmişi” bölümünden geri yüklenebilir.
                </p>
            <?php endif; ?>
            <label class="field-label" for="theme_file_content">İçerik</label>
            <textarea id="theme_file_content" name="content" rows="28" class="code-area" spellcheck="false" style="width:100%;"><?= e($content) ?></textarea>
            <div class="form-buttons">
                <button type="submit" class="btn btn-primary">Kaydet</button>
                <span class="hint">En fazla 300 KB. Etkin temada kayıt sonrası sayfa önbelleği temizlenir.</span>
            </div>
        </form>
    </div>
    <aside class="editor-side">
        <div class="panel">
            <h2 class="panel-title">Tema bilgileri</h2>
            <p>
                <strong><?= e($meta['name']) ?></strong>
                <?php if ($active): ?><span class="status status-published">Etkin</span><?php endif; ?>
            </p>
            <p class="hint">
                Slug: <code><?= e($slug) ?></code><br>
                <?php if ($meta['version'] !== ''): ?>Sürüm: <?= e($meta['version']) ?><br><?php endif; ?>
                <?php if ($meta['author'] !== ''): ?>Yazar: <?= e($meta['author']) ?><br><?php endif; ?>
            </p>
            <p class="hint">Tema adı, açıklaması ve sürümü <code>style.css</code> başlığından veya <code>theme.json</code> dosyasından okunur.</p>
        </div>

        <div class="panel">
            <h2 class="panel-title">Dosyalar</h2>
            <?php if ($files === []): ?>
                <p class="muted">Dosya yok.</p>
            <?php else: ?>
                <ul class="theme-file-list">
                    <?php foreach ($files as $item): ?>
                        <li>
                            <?php if ($item['editable']): ?>
                                <a href="<?= e($editUrl($item['path'])) ?>"<?= $item['path'] === $file ? ' aria-current="page"' : '' ?>>
                                    <?= $item['path'] === $file ? '<strong>' . e($item['path']) . '</strong>' : e($item['path']) ?>
                                </a>
                            <?php else: ?>
                                <span class="muted"><?= e($item['path']) ?></span>
                                <small class="slug">(düzenlenemez)</small>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <form method="post" action="<?= e(url('/admin/temalar/dosya-ekle')) ?>" class="form-row">
                <?= csrf_field() ?>
                <input type="hidden" name="slug" value="<?= e($slug) ?>">
                <label class="field-label" for="new_file">Yeni dosya</label>
                <input id="new_file" type="text" name="new_file" maxlength="120" placeholder="templates/ozel.php" required>
                <button type="submit" class="btn">Oluştur</button>
            </form>
            <p class="hint">Örn. <code>templates/ozel.php</code>, <code>parts/kart.php</code>, <code>assets/tema.css</code>. PHP dosyaları <code>&lt;?php</code> ile başlatılarak oluşturulur.</p>
        </div>

        <div class="panel">
            <h2 class="panel-title">Dosya geçmişi</h2>
            <?php if ($history === []): ?>
                <p class="muted">Bu dosyanın eski sürümü yok. Her kayıtta önceki içerik burada saklanır (son 10 sürüm).</p>
            <?php else: ?>
                <ul class="theme-history-list">
                    <?php foreach ($history as $item): ?>
                        <li>
                            <span><?= e(date('d.m.Y H:i:s', (int) $item['time'])) ?></span>
                            <small class="slug"><?= number_format((int) $item['size'] / 1024, 1, ',', '.') ?> KB</small>
                            <form method="post" action="<?= e(url('/admin/temalar/geri-al')) ?>" class="inline-form" data-confirm="“<?= e($file) ?>” dosyası bu sürüme geri yüklensin mi? Mevcut içerik de geçmişe alınır.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="slug" value="<?= e($slug) ?>">
                                <input type="hidden" name="file" value="<?= e($file) ?>">
                                <input type="hidden" name="revision" value="<?= e($item['id']) ?>">
                                <button type="submit" class="table-action">Geri yükle</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="panel">
            <h2 class="panel-title">Tema işlemleri</h2>
            <div class="quick-actions">
                <form method="post" action="<?= e(url('/admin/temalar/sifirla')) ?>" class="inline-form" data-confirm="Tema şablonları (layout.php ve templates/) çekirdek şablonlarla değiştirilsin mi? style.css ve diğer dosyalar korunur.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="slug" value="<?= e($slug) ?>">
                    <button type="submit" class="btn">Şablonları çekirdeğe sıfırla</button>
                </form>
            </div>
            <?php if (!$active && $slug !== 'default'): ?>
                <form method="post" action="<?= e(url('/admin/temalar/sil')) ?>" class="inline-form" data-confirm="“<?= e($meta['name']) ?>” teması silinsin mi? Bu işlem geri alınamaz.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="slug" value="<?= e($slug) ?>">
                    <button type="submit" class="btn danger">Temayı sil</button>
                </form>
            <?php endif; ?>
            <p class="hint">Şablonlar: <code>layout.php</code> (header/footer), <code>templates/front-page.php</code>, <code>home.php</code>, <code>index.php</code>, <code>single.php</code>, <code>single-{slug}.php</code>, <code>page.php</code>, <code>page-{slug}.php</code>, <code>category.php</code>, <code>category-{slug}.php</code>, <code>tag.php</code>, <code>archive.php</code>, <code>search.php</code>, <code>404.php</code>, <code>contact.php</code>, <code>kvkk.php</code>. Tema dosyası olmayan görünümler bir sonraki adaya veya çekirdeğe düşer. <code>functions.php</code> ön yüzde otomatik yüklenir; parçalar <code>parts/</code> altında <code>theme_part()</code> / <code>get_template_part()</code> ile çağrılır. <code>theme.json</code> içindeki <code>template</code> alanı üst tema belirtir.</p>
        </div>
    </aside>
</div>
<?php endif; ?>
