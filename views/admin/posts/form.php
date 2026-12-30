<?php

declare(strict_types=1);

/** @var array<string, mixed> $post */
/** @var bool $editing */
/** @var string $type */
/** @var list<array<string, mixed>> $categories */
/** @var array<string, string> $errors */
/** @var string $tagsValue */
/** @var int $savedAt */

$isEditor = $isEditor ?? false;
$otherEditors = $otherEditors ?? [];
$basePath = $type === 'page' ? '/admin/pages' : '/admin/posts';
$action = $editing ? url($basePath . '/' . $post['id']) : url($basePath);
$featured = (string) ($post['featured_image'] ?? '');
$publishLabel = $editing ? 'Değişiklikleri kaydet' : ($type === 'page' ? 'Sayfayı oluştur' : 'Yazıyı oluştur');
$publishedAt = !empty($post['published_at']) ? strtotime((string) $post['published_at']) : null;
$publishState = $post['status'] === 'published'
    ? ($publishedAt === null || $publishedAt <= time() ? 'published' : 'scheduled')
    : 'draft';

$fieldAttrs = static function (string $id, string $errorKey, string $extraDescribedBy = '') use ($errors): string {
    if (!isset($errors[$errorKey])) {
        return $extraDescribedBy !== '' ? ' aria-describedby="' . e($extraDescribedBy) . '"' : '';
    }
    $ids = trim($extraDescribedBy . ' ' . $id . '-error');

    return ' aria-invalid="true" aria-describedby="' . e($ids) . '"';
};
$errorHtml = static function (string $id, string $errorKey) use ($errors): string {
    return isset($errors[$errorKey])
        ? '<p id="' . $id . '-error" class="field-error" role="alert">' . e($errors[$errorKey]) . '</p>'
        : '';
};
?>
<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="editor-form"
      data-analyze-url="<?= e(url('/admin/seo/analyze')) ?>"
      data-write-url="<?= e(url('/admin/posts/ai-generate')) ?>"
      data-upload-url="<?= e(url('/admin/medya/yukle/json')) ?>"
      data-media-list-url="<?= e(url('/admin/medya/liste/json')) ?>"
      data-editor-key="<?= e($type) ?>-<?= $editing ? (int) $post['id'] : 'new' ?>"
      data-saved-at="<?= (int) ($savedAt ?? 0) ?>"
      data-is-editor="<?= $isEditor ? '1' : '0' ?>"
      data-allowed-tags="<?= e(json_encode(\App\Core\Security::allowedTags(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"
      data-allowed-classes="<?= e(json_encode(\App\Core\Security::allowedClasses(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>">
    <?= csrf_field() ?>

    <?php if ($otherEditors !== []): ?>
        <div class="alert alert-warning" role="status">Bu yazıyı şu anda <strong><?= e(implode(', ', array_map(static fn (array $u): string => (string) $u['username'], $otherEditors))) ?></strong> da düzenliyor. Kaydederken son hali sizin gönderdiğiniz içerik olur.</div>
    <?php endif; ?>
    <?php if (!$isEditor && trim((string) ($post['editor_note'] ?? '')) !== ''): ?>
        <div class="alert alert-warning" role="status"><strong>Editör notu:</strong> <?= e((string) $post['editor_note']) ?></div>
    <?php endif; ?>

    <div class="editor-grid">
        <div class="editor-main">
            <div class="panel">
                <label class="field-label" for="title">Başlık <span class="req" aria-hidden="true">*</span></label>
                <input id="title" type="text" name="title" value="<?= e($post['title']) ?>" maxlength="200" required aria-required="true" class="input-lg" data-slug-source<?= $fieldAttrs('title', 'title') ?>>
                <?= $errorHtml('title', 'title') ?>

                <label class="field-label" for="slug">Bağlantı adı (slug)</label>
                <p id="slug-hint" class="hint">Sayfanın web adresinde görünen kısa ad. Boş bırakılırsa başlıktan otomatik üretilir.</p>
                <div class="slug-row">
                    <span class="slug-prefix"><?= e(url('/')) ?></span>
                    <input id="slug" type="text" name="slug" value="<?= e($post['slug']) ?>" maxlength="200" placeholder="Boş bırakılırsa başlıktan üretilir" data-slug-target<?= $fieldAttrs('slug', 'slug', 'slug-hint') ?>>
                </div>
                <?= $errorHtml('slug', 'slug') ?>

                <label class="field-label" for="excerpt">Özet</label>
                <p id="excerpt-hint" class="hint">Kartlarda ve arama sonuçlarında görünen kısa özet. Boş bırakılırsa içerikten üretilir.</p>
                <textarea id="excerpt" name="excerpt" rows="3" maxlength="400" placeholder="Kartlarda ve arama sonuçlarında görünen kısa özet. Boş bırakılırsa içerikten üretilir."<?= $fieldAttrs('excerpt', 'excerpt', 'excerpt-hint') ?>><?= e($post['excerpt']) ?></textarea>
                <?= $errorHtml('excerpt', 'excerpt') ?>

                <label class="field-label" for="content">İçerik <span class="req" aria-hidden="true">*</span></label>
                <div class="editor-mode-switch" role="tablist" aria-label="Düzenleme görünümü">
                    <button type="button" class="editor-mode active" role="tab" aria-selected="true" aria-controls="content-visual" data-editor-mode="visual">Görsel</button>
                    <button type="button" class="editor-mode" role="tab" aria-selected="false" aria-controls="content-edit" data-editor-mode="code">Kod</button>
                </div>
                <div class="editor-toolbar" role="toolbar" aria-label="Biçimlendirme">
                    <button type="button" tabindex="0" data-wrap="strong" title="Kalın (Ctrl+B)" aria-keyshortcuts="Control+B Meta+B"><strong>Kalın</strong></button>
                    <button type="button" tabindex="-1" data-wrap="em" title="İtalik (Ctrl+I)" aria-keyshortcuts="Control+I Meta+I"><em>İtalik</em></button>
                    <span class="tb-sep" aria-hidden="true"></span>
                    <button type="button" tabindex="-1" data-insert="h2" title="Bölüm başlığı">H2</button>
                    <button type="button" tabindex="-1" data-insert="h3" title="Alt başlık">H3</button>
                    <span class="tb-sep" aria-hidden="true"></span>
                    <button type="button" tabindex="-1" data-wrap="a" title="Bağlantı ekle (Ctrl+K)" aria-keyshortcuts="Control+K Meta+K">Bağlantı</button>
                    <button type="button" tabindex="-1" data-insert="ul" title="Madde işaretli liste">Liste</button>
                    <button type="button" tabindex="-1" data-insert="ol" title="Numaralı liste">Numaralı liste</button>
                    <button type="button" tabindex="-1" data-insert="blockquote" title="Alıntı">Alıntı</button>
                    <button type="button" tabindex="-1" data-insert="code" title="Satır içi kod">Kod</button>
                    <button type="button" tabindex="-1" data-media-picker title="Medya kütüphanesinden görsel ekle">Görsel</button>
                    <button type="button" tabindex="-1" data-block="video" title="Video gömme ekle">Video</button>
                    <button type="button" tabindex="-1" data-block="table" title="Tablo ekle">Tablo</button>
                    <span class="tb-sep" aria-hidden="true"></span>
                    <button type="button" tabindex="-1" data-block="gallery" title="Galeri bloğu ekle">Galeri</button>
                    <button type="button" tabindex="-1" data-block="button" title="Düğme bloğu ekle">Düğme</button>
                    <button type="button" tabindex="-1" data-block="info" title="Bilgi kutusu ekle">Bilgi kutusu</button>
                    <button type="button" tabindex="-1" data-block="columns" title="İki sütunlu düzen ekle">Sütun</button>
                    <span class="tb-sep" aria-hidden="true"></span>
                    <button type="button" tabindex="-1" data-cmd="undo" title="Geri al (Ctrl+Z)" aria-keyshortcuts="Control+Z Meta+Z">Geri al</button>
                    <button type="button" tabindex="-1" data-cmd="redo" title="Yinele (Ctrl+Shift+Z)" aria-keyshortcuts="Control+Shift+Z Meta+Shift+Z">Yinele</button>
                    <span class="toolbar-hint">Görseli içerik alanına sürükleyin veya dosya seçin</span>
                </div>
                <div id="content-edit" class="editor-edit-pane" role="tabpanel" hidden>
                    <textarea id="content" name="content" rows="20" aria-required="true" class="code-area content-drop" placeholder="İçeriğinizi buraya yazın; görselleri buraya sürükleyebilir ya da araç çubuğundaki Görsel düğmesini kullanabilirsiniz." data-content-drop<?= $fieldAttrs('content', 'content', 'content-hint') ?>><?= e($post['content']) ?></textarea>
                </div>
                <div id="content-visual" class="editor-preview prose content-visual content-drop" role="tabpanel" contenteditable="true" aria-multiline="true" aria-label="İçerik görsel düzenleyici" data-placeholder="İçeriğinizi buraya yazın…" data-content-drop tabindex="0"></div>
                <noscript><p class="hint">Görsel düzenleyici için JavaScript gerekir. İçeriği düzenlemek için lütfen tarayıcı betiklerini açın.</p></noscript>
                <div id="upload-progress" class="upload-progress" hidden>
                    <div id="upload-progress-bar" class="upload-progress-bar" role="progressbar" aria-label="Görsel yükleniyor" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"></div>
                    <span id="upload-progress-text" class="sr-only"></span>
                </div>
                <?= $errorHtml('content', 'content') ?>
                <p id="content-hint" class="hint">Görsel sekmede doğrudan yazın; başlık, tablo, video ve blokları araç çubuğundan ekleyin. İzin verilen etiketler: p, h2-h4, ul, ol, li, blockquote, pre, code, strong, em, a, img, iframe, figure, table ve galeri, düğme, bilgi kutusu, sütun blokları. Betik ve stiller kaydederken temizlenir. Kısayollar: Ctrl/Cmd+B, I, K, S ve Ctrl/Cmd+Enter ile kaydet. <span id="content-wordcount" class="char-count" aria-hidden="true"></span></p>
                <div id="editor-status" class="editor-status" role="status" aria-live="polite"></div>
                <div id="autosave-banner" class="autosave-banner" role="status" aria-live="polite" tabindex="-1" hidden>
                    <span id="autosave-message"></span>
                    <button type="button" id="autosave-restore" class="table-action">Geri yükle</button>
                    <button type="button" id="autosave-discard" class="table-action danger">Taslağı sil</button>
                </div>
            </div>

            <div class="panel">
                <h2 class="panel-title">SEO</h2>
                <label class="field-label" for="seo_title">SEO başlığı</label>
                <input id="seo_title" type="text" name="seo_title" value="<?= e($post['seo_title']) ?>" maxlength="120" placeholder="Boşsa: Başlık | Site adı"<?= $fieldAttrs('seo_title', 'seo_title', 'seo_title_hint') ?>>
                <p id="seo_title_hint" class="hint">İdeal aralık 50-60 karakter. Ana konu başta olsun. <span id="seo_title_count" class="char-count">0/120</span><span id="seo_title_state" class="sr-only"></span></p>
                <?= $errorHtml('seo_title', 'seo_title') ?>

                <label class="field-label" for="seo_description">Meta açıklaması</label>
                <textarea id="seo_description" name="seo_description" rows="3" maxlength="320" placeholder="Boşsa özet veya içerikten üretilir."<?= $fieldAttrs('seo_description', 'seo_description', 'seo_description_hint') ?>><?= e($post['seo_description']) ?></textarea>
                <p id="seo_description_hint" class="hint">İdeal aralık 120-160 karakter. Sayfanın ne anlattığını açıkça söyleyin. <span id="seo_description_count" class="char-count">0/320</span><span id="seo_description_state" class="sr-only"></span></p>
                <?= $errorHtml('seo_description', 'seo_description') ?>

                <label class="field-label" for="focus_keyword">Odak anahtar kelime</label>
                <input id="focus_keyword" type="text" name="focus_keyword" value="<?= e($post['focus_keyword'] ?? '') ?>" maxlength="100" placeholder="örn. php cms"<?= $fieldAttrs('focus_keyword', 'focus_keyword', 'focus_keyword_hint') ?>>
                <p id="focus_keyword_hint" class="hint">İçerikte ve meta etiketlerde vurgulamak istediğiniz ana konu.</p>
                <?= $errorHtml('focus_keyword', 'focus_keyword') ?>

                <label class="field-label" for="robots">Robots etiketi</label>
                <select id="robots" name="robots">
                    <option value=""<?= ($post['robots'] ?? '') === '' ? ' selected' : '' ?>>Varsayılan (index,follow)</option>
                    <option value="index,follow"<?= ($post['robots'] ?? '') === 'index,follow' ? ' selected' : '' ?>>index,follow</option>
                    <option value="noindex,follow"<?= ($post['robots'] ?? '') === 'noindex,follow' ? ' selected' : '' ?>>noindex,follow</option>
                    <option value="noindex,nofollow"<?= ($post['robots'] ?? '') === 'noindex,nofollow' ? ' selected' : '' ?>>noindex,nofollow</option>
                </select>
            </div>

            <div class="panel">
                <h2 class="panel-title">SEO analizi</h2>
                <p class="seo-score">Puan: <strong><?= (int) ($seoAnalysis['score'] ?? 0) ?></strong>/100 <span id="seo-analysis-state" class="seo-analysis-state" role="status" aria-live="polite"></span></p>
                <ul class="seo-checks">
                    <?php foreach (($seoAnalysis['checks'] ?? []) as $check): ?>
                        <li class="seo-check seo-check-<?= e($check['status']) ?>"><?= e($check['message']) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="panel">
                <h2 class="panel-title">Önizleme</h2>
                <div id="search-preview" class="seo-preview" role="group" aria-label="Arama sonucu önizlemesi"></div>
                <div id="social-preview" class="seo-preview" role="group" aria-label="Sosyal paylaşım önizlemesi"></div>
            </div>

            <?php if ($editing && !empty($revisions)): ?>
            <div class="panel">
                <h2 class="panel-title">Sürüm geçmişi</h2>
                <ul class="revision-list">
                    <?php foreach ($revisions as $rev): ?>
                        <li>
                            <time><?= e(format_date((string) $rev['created_at'], true)) ?></time>
                            <span><?= e(mb_substr((string) $rev['title'], 0, 60, 'UTF-8')) ?></span>
                            <button type="button" class="table-action" data-confirm="Bu sürüm geri yüklensin mi?"
                                    data-revision-restore="<?= e(url($basePath . '/' . $post['id'] . '/revision/' . $rev['id'] . '/geri-yukle')) ?>" aria-label="Sürümü geri yükle: <?= e(format_date((string) $rev['created_at'], true)) ?> - <?= e(mb_substr((string) $rev['title'], 0, 40, 'UTF-8')) ?>">Geri yükle</button>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <div class="panel">
                <h2 class="panel-title">İç bağlantı önerileri</h2>
                <?php $suggestions = array_values(array_filter(
                    $internalLinks ?? [],
                    static fn ($link): bool => is_array($link)
                        && isset($link['id'], $link['slug'], $link['title'])
                        && (int) $link['id'] !== (int) ($post['id'] ?? 0)
                )); ?>
                <?php if ($suggestions === []): ?>
                    <p class="muted">Önerilecek başka yazı yok.</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($suggestions as $link): ?>
                            <li><a href="<?= e(url('/' . $link['slug'])) ?>" target="_blank" rel="noopener"><?= e($link['title']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>


        <div class="editor-side">
            <div class="publish-bar" role="region" aria-label="Yayın" data-state="<?= $publishState ?>">
                <div class="publish-fields">
                    <div class="publish-field">
                        <label class="publish-field-label" for="status">Durum</label>
                        <select id="status" name="status"<?= $fieldAttrs('status', 'status') ?>>
                            <option value="draft"<?= $post['status'] === 'draft' ? ' selected' : '' ?>>Taslak</option>
                            <option value="pending"<?= $post['status'] === 'pending' ? ' selected' : '' ?>>Editör onayı bekliyor</option>
                            <option value="published"<?= $post['status'] === 'published' ? ' selected' : '' ?>><?= $isEditor ? 'Yayında' : 'Yayına gönder (editör onayı gerekir)' ?></option>
                        </select>
                        <?= $errorHtml('status', 'status') ?>
                    </div>
                    <div class="publish-field">
                        <label class="publish-field-label" for="published_at">Yayın tarihi</label>
                        <input id="published_at" type="datetime-local" name="published_at"
                               value="<?= e(!empty($post['published_at']) ? date('Y-m-d\TH:i', strtotime((string) $post['published_at'])) : '') ?>"<?= $fieldAttrs('published_at', 'published_at', 'published_at_hint') ?>>
                        <p id="published_at_hint" class="hint">Gelecek bir tarih girerseniz o gün otomatik yayımlanır.</p>
                        <?= $errorHtml('published_at', 'published_at') ?>
                    </div>
                    <?php if ($isEditor && $type === 'post'): ?>
                        <div class="publish-field">
                            <label class="publish-field-label" for="editor_note">Editör notu</label>
                            <textarea id="editor_note" name="editor_note" rows="2" maxlength="1000"><?= e((string) ($post['editor_note'] ?? '')) ?></textarea>
                            <?= $errorHtml('editor_note', 'editor_note') ?>
                        </div>
                    <?php endif; ?>
                </div>
                <p id="publish-summary" class="publish-summary" role="status" aria-live="polite"></p>
                <div class="publish-actions">
                    <button type="submit" class="btn btn-primary" data-editor-submit><?= $publishLabel ?></button>
                    <?php if (!empty($editing) && $type === 'post' && ($post['status'] ?? '') === 'pending' && $isEditor): ?>
                        <button type="submit" class="btn" formaction="<?= e(url('/admin/posts/' . (int) $post['id'] . '/onayla')) ?>">Onayla ve yayınla</button>
                    <?php endif; ?>
                    <a class="btn btn-ghost" href="<?= e(url($basePath)) ?>">Vazgeç</a>
                </div>
            </div>

            <?php if ($type === 'post'): ?>
                <details class="panel ai-writer-panel panel-collapsible">
                    <summary class="ai-writer-summary">
                        <span class="ai-writer-heading">
                            <span class="ai-writer-heading-copy"><strong id="ai-writer-title">AI ile yazı oluştur</strong><small class="muted">Konu ve içerik briefini verin; taslak editöre aktarılsın.</small></span>
                            <span class="ai-writer-mark" aria-hidden="true">✳</span>
                        </span>
                    </summary>
                    <div class="ai-writer-fields">
                        <label class="ai-writer-topic" for="writer-topic">Konu</label>
                        <input id="writer-topic" type="text" maxlength="200" placeholder="Örn. Küçük işletmeler için teknik SEO başlangıç rehberi">
                        <label for="writer-brief">Yazıda ele alınacak noktalar <span class="req" aria-hidden="true">*</span></label>
                        <textarea id="writer-brief" rows="4" maxlength="6000" placeholder="Hangi sorular yanıtlanmalı? Önemli bilgiler, kapsam ve özellikle değinilmesini istediğiniz noktalar…"></textarea>
                        <div class="ai-writer-options">
                            <label for="writer-audience">Hedef okur</label>
                            <input id="writer-audience" type="text" maxlength="160" placeholder="Genel okur">
                            <label for="writer-tone">Ton</label>
                            <input id="writer-tone" type="text" maxlength="160" placeholder="Açık ve profesyonel">
                            <label for="writer-length">Uzunluk</label>
                            <select id="writer-length"><option value="700">Kısa · 700 kelime</option><option value="1100" selected>Orta · 1100 kelime</option><option value="1700">Uzun · 1700 kelime</option></select>
                        </div>
                        <div class="ai-writer-footer">
                            <button id="writer-generate" type="button" class="btn btn-primary">✳ Taslak oluştur</button>
                            <p id="writer-status" class="ai-writer-status" role="status" aria-live="polite">Oluşturulan yazıyı gözden geçirip sonra kaydedebilirsiniz.</p>
                        </div>
                    </div>
                </details>
            <?php endif; ?>

            <div class="panel">
                <h2 class="panel-title">Sınıflandırma</h2>
                <?php if ($type === 'post'): ?>
                    <label class="field-label" for="tags">Etiketler (virgülle ayırın)</label>
                    <input id="tags" type="text" name="tags" value="<?= e($tagsValue ?? '') ?>" maxlength="300" placeholder="php, seo, rehber">

                    <label class="field-label" for="category_id">Kategori</label>
                    <select id="category_id" name="category_id">
                        <option value="">— Kategorisiz —</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>"<?= (int) ($post['category_id'] ?? 0) === (int) $category['id'] ? ' selected' : '' ?>><?= !empty($category['parent_id']) ? '↳ ' : '' ?><?= e($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label class="check-row"><input type="checkbox" name="is_headline" value="1"<?= !empty($post['is_headline']) ? ' checked' : '' ?>> Manşet yazısı (ana sayfada en üstte gösterilir)</label>
                <?php else: ?>
                    <p class="muted">Sayfalarda etiket ve kategori kullanılmaz.</p>
                <?php endif; ?>
            </div>

            <div class="panel">
                <h2 class="panel-title">Öne çıkan görsel</h2>
                <div class="featured-drop" data-featured-drop aria-label="Öne çıkan görsel için görsel bırakın">
                    <?php if ($featured !== ''): ?>
                        <img id="featured-preview" class="image-preview" src="<?= e(image_url($featured)) ?>" alt="Öne çıkan görsel önizlemesi">
                    <?php endif; ?>
                    <label class="field-label" for="featured_image">Görsel yükle (JPEG, PNG, WebP, GIF · en fazla 5 MB)</label>
                    <input id="featured_image" type="file" name="featured_image" accept="image/jpeg,image/png,image/webp,image/gif"<?= $fieldAttrs('featured_image_url', 'featured_image') ?>>
                    <label class="field-label" for="featured_image_url">veya görsel adresi</label>
                    <input id="featured_image_url" type="text" name="featured_image_url" value="<?= e($featured) ?>" maxlength="500" placeholder="https://... veya /uploads/..."<?= $fieldAttrs('featured_image_url', 'featured_image') ?>>
                    <button type="button" id="featured-pick" class="btn btn-ghost btn-sm">Kütüphaneden seç</button>
                </div>
                <?php if ($featured !== ''): ?>
                    <label class="check-row"><input type="checkbox" name="remove_image" value="1"> Görseli kaldır</label>
                <?php endif; ?>
                <?= $errorHtml('featured_image_url', 'featured_image') ?>
            </div>

            <?php if ($editing && $post['status'] === 'published'): ?>
                <a class="view-link" href="<?= e(url('/' . $post['slug'])) ?>" target="_blank" rel="noopener">Yayındaki hâlini gör ↗</a>
            <?php endif; ?>
            <?php if ($editing): ?>
                <?php $previewToken = \App\Core\PreviewToken::create((int) $post['id']); ?>
                <a class="view-link" href="<?= e(url('/onizleme/' . $post['id'] . '/' . $previewToken)) ?>" target="_blank" rel="noopener">Taslak önizleme ↗</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<dialog id="link-dialog" class="dialog" aria-labelledby="link-dialog-title" aria-describedby="link-dialog-desc">
    <form id="link-dialog-form" method="dialog">
        <h2 id="link-dialog-title" class="dialog-title">Bağlantı ekle</h2>
        <p id="link-dialog-desc" class="hint">Seçili metni bir bağlantıya dönüştürür. Boş metin seçilirse yazılan metin kullanılır.</p>
        <label class="field-label" for="link-text">Bağlantı metni</label>
        <input id="link-text" type="text" maxlength="300" placeholder="Bağlantı olarak görünen metin">
        <label class="field-label" for="link-url">Adres</label>
        <input id="link-url" type="text" inputmode="url" required aria-required="true" maxlength="500" placeholder="https://ornek.com veya /yazi-baglanti">
        <p id="link-error" class="field-error" role="alert" hidden></p>
        <div class="dialog-actions">
            <button type="button" id="link-cancel" class="btn btn-ghost">Vazgeç</button>
            <button type="submit" id="link-confirm" class="btn btn-primary">Ekle</button>
        </div>
    </form>
</dialog>

<dialog id="block-dialog" class="dialog" aria-labelledby="block-dialog-title" aria-describedby="block-dialog-desc">
    <form id="block-dialog-form" method="dialog">
        <h2 id="block-dialog-title" class="dialog-title">Blok ekle</h2>
        <p id="block-dialog-desc" class="hint"></p>
        <div id="block-fields"></div>
        <p id="block-error" class="field-error" role="alert" hidden></p>
        <div class="dialog-actions">
            <button type="button" id="block-cancel" class="btn btn-ghost">Vazgeç</button>
            <button type="submit" id="block-confirm" class="btn btn-primary">Ekle</button>
        </div>
    </form>
</dialog>

<dialog id="media-dialog" class="dialog media-dialog" aria-labelledby="media-dialog-title">
    <h2 id="media-dialog-title" class="dialog-title">Medya kütüphanesinden görsel ekle</h2>
    <div class="media-filters">
        <label class="field-label" for="media-search">Ara</label>
        <input id="media-search" type="search" placeholder="Ad veya alt metin" autocomplete="off">
        <label class="field-label" for="media-type">Tür</label>
        <select id="media-type">
            <option value="">Tümü</option>
            <option value="jpg">JPEG</option>
            <option value="png">PNG</option>
            <option value="webp">WebP</option>
            <option value="gif">GIF</option>
        </select>
        <label class="field-label" for="media-date-from">Tarih (başlangıç)</label>
        <input id="media-date-from" type="date">
        <label class="field-label" for="media-date-to">Tarih (bitiş)</label>
        <input id="media-date-to" type="date">
    </div>
    <p id="media-state" class="hint" role="status" aria-live="polite"></p>
    <div id="media-selected-wrap" class="media-selected-wrap" hidden>
        <p class="hint">Seçilenler: sürükleyerek veya oklarla sıralayın.</p>
        <ol id="media-selected" class="media-selected"></ol>
    </div>
    <div id="media-list" class="media-list" role="group" aria-label="Yüklenmiş görseller"></div>
    <div class="dialog-actions">
        <button type="button" id="media-confirm" class="btn btn-primary" hidden>Seçilenleri ekle</button>
        <button type="button" id="media-close" class="btn btn-ghost">Kapat</button>
    </div>
</dialog>

<script src="<?= e(asset('assets/js/editor.js')) ?>" defer></script>
