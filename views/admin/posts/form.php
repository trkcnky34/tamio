<?php

declare(strict_types=1);

/** @var array<string, mixed> $post */
/** @var bool $editing */
/** @var string $type */
/** @var list<array<string, mixed>> $categories */
/** @var array<string, string> $errors */
/** @var string $tagsValue */

$basePath = $type === 'page' ? '/admin/pages' : '/admin/posts';
$action = $editing ? url($basePath . '/' . $post['id']) : url($basePath);
$featured = (string) ($post['featured_image'] ?? '');
$typeLabel = $type === 'page' ? 'sayfa' : 'yazı';
?>
<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="editor-form">
    <?= csrf_field() ?>

    <div class="editor-grid">
        <div class="editor-main">
            <div class="panel">
                <label class="field-label" for="title">Başlık <span class="req">*</span></label>
                <input id="title" type="text" name="title" value="<?= e($post['title']) ?>" maxlength="200" required class="input-lg" data-slug-source>
                <?php if (isset($errors['title'])): ?><p class="field-error"><?= e($errors['title']) ?></p><?php endif; ?>

                <label class="field-label" for="slug">Bağlantı adı (slug)</label>
                <p class="hint">Sayfanın web adresinde görünen kısa ad. Boş bırakılırsa başlıktan otomatik üretilir.</p>
                <div class="slug-row">
                    <span class="slug-prefix"><?= e(url('/')) ?></span>
                    <input id="slug" type="text" name="slug" value="<?= e($post['slug']) ?>" maxlength="200" placeholder="Boş bırakılırsa başlıktan üretilir" data-slug-target>
                </div>
                <?php if (isset($errors['slug'])): ?><p class="field-error"><?= e($errors['slug']) ?></p><?php endif; ?>

                <label class="field-label" for="excerpt">Özet</label>
                <textarea id="excerpt" name="excerpt" rows="3" maxlength="400" placeholder="Kartlarda ve arama sonuçlarında görünen kısa özet. Boş bırakılırsa içerikten üretilir."><?= e($post['excerpt']) ?></textarea>
                <?php if (isset($errors['excerpt'])): ?><p class="field-error"><?= e($errors['excerpt']) ?></p><?php endif; ?>

                <label class="field-label" for="content">İçerik (HTML) <span class="req">*</span></label>
                <div class="editor-toolbar" role="toolbar" aria-label="Biçimlendirme">
                    <button type="button" data-wrap="strong">Kalın</button>
                    <button type="button" data-wrap="em">İtalik</button>
                    <button type="button" data-insert="h2">H2</button>
                    <button type="button" data-insert="h3">H3</button>
                    <button type="button" data-wrap="a">Bağlantı</button>
                    <button type="button" data-insert="ul">Liste</button>
                    <button type="button" data-insert="blockquote">Alıntı</button>
                    <button type="button" data-insert="code">Kod</button>
                </div>
                <textarea id="content" name="content" rows="20" required class="code-area"><?= e($post['content']) ?></textarea>
                <?php if (isset($errors['content'])): ?><p class="field-error"><?= e($errors['content']) ?></p><?php endif; ?>
                <p class="hint">İzin verilen etiketler: p, h2-h4, ul, ol, li, blockquote, pre, code, strong, em, a, img, figure, table. Betik ve stiller kaydederken temizlenir.</p>
            </div>

            <div class="panel">
                <h2 class="panel-title">SEO</h2>
                <label class="field-label" for="seo_title">SEO başlığı</label>
                <input id="seo_title" type="text" name="seo_title" value="<?= e($post['seo_title']) ?>" maxlength="120" placeholder="Boşsa: Başlık | Site adı">
                <?php if (isset($errors['seo_title'])): ?><p class="field-error"><?= e($errors['seo_title']) ?></p><?php endif; ?>
                <p class="hint">İdeal aralık 50-60 karakter. Ana konu başta olsun.</p>

                <label class="field-label" for="seo_description">Meta açıklaması</label>
                <textarea id="seo_description" name="seo_description" rows="3" maxlength="320" placeholder="Boşsa özet veya içerikten üretilir."><?= e($post['seo_description']) ?></textarea>
                <?php if (isset($errors['seo_description'])): ?><p class="field-error"><?= e($errors['seo_description']) ?></p><?php endif; ?>
                <p class="hint">İdeal aralık 120-160 karakter. Sayfanın ne anlattığını açıkça söyleyin.</p>

                <label class="field-label" for="focus_keyword">Odak anahtar kelime</label>
                <input id="focus_keyword" type="text" name="focus_keyword" value="<?= e($post['focus_keyword'] ?? '') ?>" maxlength="100" placeholder="örn. php cms">
                <?php if (isset($errors['focus_keyword'])): ?><p class="field-error"><?= e($errors['focus_keyword']) ?></p><?php endif; ?>
                <p class="hint">İçerikte ve meta etiketlerde vurgulamak istediğiniz ana konu.</p>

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
                <?php $analysis = $seoAnalysis ?? ['score' => 0, 'checks' => []]; ?>
                <p class="seo-score">Puan: <strong><?= (int) $analysis['score'] ?></strong>/100</p>
                <ul class="seo-checks">
                    <?php foreach ($analysis['checks'] as $check): ?>
                        <li class="seo-check seo-check-<?= e($check['status']) ?>"><?= e($check['message']) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="panel">
                <h2 class="panel-title">Önizleme</h2>
                <div id="search-preview" class="seo-preview"></div>
                <div id="social-preview" class="seo-preview" style="margin-top:12px;"></div>
            </div>

            <?php if ($editing && !empty($revisions)): ?>
            <div class="panel">
                <h2 class="panel-title">Sürüm geçmişi</h2>
                <ul class="revision-list">
                    <?php foreach ($revisions as $rev): ?>
                        <li>
                            <time><?= e(format_date((string) $rev['created_at'], true)) ?></time>
                            <span><?= e(mb_substr((string) $rev['title'], 0, 60, 'UTF-8')) ?></span>
                            <form method="post" action="<?= e(url($basePath . '/' . $post['id'] . '/revision/' . $rev['id'] . '/geri-yukle')) ?>" style="display:inline;">
                                <?= csrf_field() ?>
                                <button type="submit" class="table-action">Geri yükle</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <div class="panel">
                <h2 class="panel-title">İç bağlantı önerileri</h2>
                <ul>
                    <?php foreach (($internalLinks ?? []) as $link): ?>
                        <?php if ((int) $link['id'] === (int) ($post['id'] ?? 0)) { continue; } ?>
                        <li><a href="<?= e(url('/' . $link['slug'])) ?>" target="_blank" rel="noopener"><?= e($link['title']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <div class="editor-side">
            <div class="panel">
                <h2 class="panel-title">Yayın</h2>
                <label class="field-label" for="status">Durum</label>
                <select id="status" name="status">
                    <option value="draft"<?= $post['status'] === 'draft' ? ' selected' : '' ?>>Taslak</option>
                    <option value="published"<?= $post['status'] === 'published' ? ' selected' : '' ?>>Yayında</option>
                </select>
                <label class="field-label" for="published_at">Yayın tarihi (zamanlama)</label>
                <input id="published_at" type="datetime-local" name="published_at" value="<?= e(!empty($post['published_at']) ? date('Y-m-d\TH:i', strtotime((string) $post['published_at'])) : '') ?>">
                <p class="hint">Gelecek bir tarih girerseniz yazı o tarihte otomatik yayımlanır.</p>
                <?php if (isset($errors['published_at'])): ?><p class="field-error"><?= e($errors['published_at']) ?></p><?php endif; ?>
                <?php if (isset($errors['status'])): ?><p class="field-error"><?= e($errors['status']) ?></p><?php endif; ?>

                <?php if ($type === 'post'): ?>
                    <label class="field-label" for="tags">Etiketler (virgülle ayırın)</label>
                    <input id="tags" type="text" name="tags" value="<?= e($tagsValue ?? '') ?>" maxlength="300" placeholder="php, seo, rehber">

                    <label class="field-label" for="category_id">Kategori</label>
                    <select id="category_id" name="category_id">
                        <option value="">— Kategorisiz —</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>"<?= (int) ($post['category_id'] ?? 0) === (int) $category['id'] ? ' selected' : '' ?>><?= e($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>

                <div class="form-buttons">
                    <button type="submit" class="btn btn-primary btn-block"><?= $editing ? 'Değişiklikleri kaydet' : e($type === 'page' ? 'Sayfayı oluştur' : 'Yazıyı oluştur') ?></button>
                    <a class="btn btn-ghost btn-block" href="<?= e(url($basePath)) ?>">Vazgeç</a>
                </div>
                <?php if ($editing && $post['status'] === 'published'): ?>
                    <a class="view-link" href="<?= e(url('/' . $post['slug'])) ?>" target="_blank" rel="noopener">Yayındaki hâlini gör ↗</a>
                <?php endif; ?>
            </div>

            <div class="panel">
                <h2 class="panel-title">Öne çıkan görsel</h2>
                <?php if ($featured !== ''): ?>
                    <img class="image-preview" src="<?= e(image_url($featured)) ?>" alt="Öne çıkan görsel önizlemesi">
                    <label class="check-row"><input type="checkbox" name="remove_image" value="1"> Görseli kaldır</label>
                <?php endif; ?>
                <label class="field-label" for="featured_image">Görsel yükle (JPEG, PNG, WebP, GIF · en fazla 5 MB)</label>
                <input id="featured_image" type="file" name="featured_image" accept="image/jpeg,image/png,image/webp,image/gif">
                <label class="field-label" for="featured_image_url">veya görsel adresi</label>
                <input id="featured_image_url" type="text" name="featured_image_url" value="<?= e($featured) ?>" maxlength="500" placeholder="https://... veya /uploads/...">
                <?php if (isset($errors['featured_image'])): ?><p class="field-error"><?= e($errors['featured_image']) ?></p><?php endif; ?>
            </div>
        </div>
    </div>
</form>

<script nonce="<?= e(App\Core\Security::nonce()) ?>">
(function () {
    const form = document.querySelector('.editor-form');
    if (!form) return;

    // Rich text toolbar: wrap selection or insert block.
    const content = document.getElementById('content');
    const toolbar = document.querySelector('.editor-toolbar');
    if (content && toolbar) {
        toolbar.addEventListener('click', function (e) {
            const btn = e.target.closest('button');
            if (!btn) return;
            e.preventDefault();
            const start = content.selectionStart;
            const end = content.selectionEnd;
            const selected = content.value.slice(start, end);
            let replacement = '';
            if (btn.dataset.wrap) {
                const tag = btn.dataset.wrap;
                if (tag === 'a') {
                    const url = prompt('Bağlantı adresi:', 'https://');
                    if (!url) return;
                    replacement = '<a href="' + url + '">' + (selected || 'bağlantı') + '</a>';
                } else {
                    replacement = '<' + tag + '>' + (selected || '') + '</' + tag + '>';
                }
            } else if (btn.dataset.insert) {
                const tag = btn.dataset.insert;
                if (tag === 'ul') replacement = '\n<ul>\n<li>öğe</li>\n</ul>\n';
                else if (tag === 'blockquote') replacement = '\n<blockquote>' + (selected || '') + '</blockquote>\n';
                else if (tag === 'code') replacement = '<code>' + (selected || '') + '</code>';
                else replacement = '\n<' + tag + '>' + (selected || '') + '</' + tag + '>\n';
            }
            content.setRangeText(replacement, start, end, 'end');
            content.focus();
            content.dispatchEvent(new Event('input'));
        });
    }

    // Autosave to localStorage + restore prompt.
    const autosaveKey = 'tamio_autosave_' + (form.querySelector('[name="title"]') ? (form.querySelector('[name="title"]').value || 'new') : 'new');
    // Use a stable key based on editing id in action URL.
    const idMatch = (form.action || '').match(/\/(\d+)(?:\?|$)/);
    const stableKey = 'tamio_autosave_' + (idMatch ? idMatch[1] : 'new');
    let autosaveTimer = null;
    function saveDraft() {
        try {
            const data = { title: val('title'), content: val('content'), excerpt: val('excerpt'), slug: val('slug'), ts: Date.now() };
            localStorage.setItem(stableKey, JSON.stringify(data));
        } catch (e) {}
    }
    form.addEventListener('input', function () {
        clearTimeout(autosaveTimer);
        autosaveTimer = setTimeout(saveDraft, 2000);
    });
    // Restore prompt on load if draft newer than 1 hour.
    try {
        const raw = localStorage.getItem(stableKey);
        if (raw) {
            const d = JSON.parse(raw);
            if (d && d.ts && (Date.now() - d.ts) < 3600000) {
                const currentContent = val('content');
                if (d.content && d.content !== currentContent && currentContent.trim() === '') {
                    if (confirm('Kaydedilmemiş bir taslak bulundu. Geri yüklensin mi?')) {
                        ['title','content','excerpt','slug'].forEach(function (n) {
                            if (d[n] !== undefined) { const el = form.querySelector('[name="' + n + '"]'); if (el) el.value = d[n]; }
                        });
                    }
                }
            }
        }
    } catch (e) {}
    // Clear autosave on successful submit.
    form.addEventListener('submit', function () { try { localStorage.removeItem(stableKey); } catch (e) {} });
    const scoreEl = document.querySelector('.seo-score strong');
    const checksEl = document.querySelector('.seo-checks');
    const searchPreview = document.getElementById('search-preview');
    const socialPreview = document.getElementById('social-preview');
    let timer = null;

    function val(name) { const el = form.querySelector('[name="' + name + '"]'); return el ? el.value : ''; }

    function esc(value) {
        return String(value).replace(/[&<>"']/g, function (ch) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
        });
    }

    function updatePreviews() {
        const title = esc(val('seo_title') || val('title') || 'Başlık');
        const desc = esc(val('seo_description') || val('excerpt'));
        const slug = esc(val('slug') || val('title'));
        if (searchPreview) {
            searchPreview.innerHTML = '<div style="font-size:18px;color:#1a0dab;">' + title + '</div>' +
                '<div style="color:#006621;">' + esc(window.location.origin) + '/' + slug + '</div>' +
                '<div style="color:#545454;">' + desc + '</div>';
        }
        if (socialPreview) {
            socialPreview.innerHTML = '<div style="border:1px solid #ddd;padding:8px;max-width:400px;">' +
                '<strong>' + title + '</strong><br>' +
                '<span style="color:#606770;font-size:13px;">' + desc + '</span></div>';
        }
    }

    function analyze() {
        const params = new URLSearchParams();
        ['title','slug','content','seo_title','seo_description','focus_keyword','featured_image_url'].forEach(function (name) {
            params.set(name, val(name));
        });
        fetch(<?= json_encode(url('/admin/seo/analyze'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, { method: 'POST', body: params, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (scoreEl) scoreEl.textContent = data.score;
                if (checksEl) {
                    checksEl.innerHTML = '';
                    (data.checks || []).forEach(function (c) {
                        const li = document.createElement('li');
                        li.className = 'seo-check seo-check-' + c.status;
                        li.textContent = c.message;
                        checksEl.appendChild(li);
                    });
                }
            }).catch(function () {});
        updatePreviews();
    }

    form.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(analyze, 500);
    });
    updatePreviews();
    analyze();
})();
</script>
