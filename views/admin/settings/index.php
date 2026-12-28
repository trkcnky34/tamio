<?php

declare(strict_types=1);

/** @var array<string, string> $settings */
$get = static fn (string $key, string $default = ''): string => (string) ($settings[$key] ?? $default);
?>
<form method="post" action="<?= e(url('/admin/ayarlar')) ?>">
    <?= csrf_field() ?>

    <div class="panel">
        <h2 class="panel-title">Genel</h2>
        <label class="field-label" for="site_title">Site adı <span class="req">*</span></label>
        <input id="site_title" type="text" name="site_title" value="<?= e($get('site_title', 'Tamio')) ?>" maxlength="100" required>

        <label class="field-label" for="tagline">Slogan</label>
        <input id="tagline" type="text" name="tagline" value="<?= e($get('tagline')) ?>" maxlength="160">

        <label class="field-label" for="site_description">Site açıklaması</label>
        <textarea id="site_description" name="site_description" rows="3" maxlength="320"><?= e($get('site_description')) ?></textarea>
        <p class="hint">Ana sayfa açıklaması, meta açıklama ve llms.txt özeti olarak kullanılır.</p>

        <label class="field-label" for="home_seo_title">Ana sayfa SEO başlığı</label>
        <input id="home_seo_title" type="text" name="home_seo_title" value="<?= e($get('home_seo_title')) ?>" maxlength="120" placeholder="Boşsa: Site adı — Slogan">

        <div class="field-row">
            <div class="field">
                <label class="field-label" for="organization_name">Kurum adı (yapısal veri)</label>
                <input id="organization_name" type="text" name="organization_name" value="<?= e($get('organization_name')) ?>" maxlength="100" placeholder="Boşsa site adı">
            </div>
            <div class="field">
                <label class="field-label" for="contact_email">İletişim e-postası</label>
                <input id="contact_email" type="email" name="contact_email" value="<?= e($get('contact_email')) ?>" maxlength="150">
            </div>
            <div class="field field-small">
                <label class="field-label" for="posts_per_page">Sayfa başına yazı</label>
                <input id="posts_per_page" type="number" name="posts_per_page" value="<?= e($get('posts_per_page', '9')) ?>" min="1" max="30">
            </div>
        </div>

        <label class="field-label" for="footer_text">Alt bilgi metni</label>
        <textarea id="footer_text" name="footer_text" rows="2" maxlength="300"><?= e($get('footer_text')) ?></textarea>
    </div>

    <div class="panel">
        <h2 class="panel-title">Sosyal medya ve paylaşım</h2>
        <div class="field-row">
            <div class="field">
                <label class="field-label" for="social_x">X (Twitter)</label>
                <input id="social_x" type="url" name="social_x" value="<?= e($get('social_x')) ?>" placeholder="https://x.com/...">
            </div>
            <div class="field">
                <label class="field-label" for="social_github">GitHub</label>
                <input id="social_github" type="url" name="social_github" value="<?= e($get('social_github')) ?>" placeholder="https://github.com/...">
            </div>
        </div>
        <div class="field-row">
            <div class="field">
                <label class="field-label" for="social_linkedin">LinkedIn</label>
                <input id="social_linkedin" type="url" name="social_linkedin" value="<?= e($get('social_linkedin')) ?>" placeholder="https://linkedin.com/...">
            </div>
            <div class="field">
                <label class="field-label" for="social_youtube">YouTube</label>
                <input id="social_youtube" type="url" name="social_youtube" value="<?= e($get('social_youtube')) ?>" placeholder="https://youtube.com/...">
            </div>
        </div>
        <label class="field-label" for="social_instagram">Instagram</label>
        <input id="social_instagram" type="url" name="social_instagram" value="<?= e($get('social_instagram')) ?>" placeholder="https://instagram.com/...">

        <label class="field-label" for="default_og_image">Varsayılan paylaşım görseli (Open Graph)</label>
        <input id="default_og_image" type="text" name="default_og_image" value="<?= e($get('default_og_image')) ?>" maxlength="500" placeholder="https://... veya /uploads/...">
        <p class="hint">1200×630 piksel önerilir. Görseli olmayan yazı ve sayfalarda kullanılır.</p>
    </div>

    <div class="panel">
        <h2 class="panel-title">Arama motoru doğrulama</h2>
        <div class="field-row">
            <div class="field">
                <label class="field-label" for="google_site_verification">Google Search Console kodu</label>
                <input id="google_site_verification" type="text" name="google_site_verification" value="<?= e($get('google_site_verification')) ?>" maxlength="100">
            </div>
            <div class="field">
                <label class="field-label" for="bing_site_verification">Bing Webmaster kodu</label>
                <input id="bing_site_verification" type="text" name="bing_site_verification" value="<?= e($get('bing_site_verification')) ?>" maxlength="100">
            </div>
        </div>
        <p class="hint">Doğrulama etiketi yalnızca <code>content</code> değerini girin.</p>
    </div>

    <div class="panel">
        <h2 class="panel-title">SEO şablonları</h2>
        <label class="field-label" for="seo_title_template">SEO başlık şablonu</label>
        <input id="seo_title_template" type="text" name="seo_title_template" value="<?= e($get('seo_title_template')) ?>" maxlength="160" placeholder="{title} | {site}">
        <label class="field-label" for="seo_description_template">Meta açıklama şablonu</label>
        <textarea id="seo_description_template" name="seo_description_template" rows="2" maxlength="320"><?= e($get('seo_description_template')) ?></textarea>
        <p class="hint">Değişkenler: {title}, {slug}, {category}, {site}, {excerpt}. Boş bırakılırsa varsayılan kullanılır.</p>
    </div>

    <div class="panel">
        <h2 class="panel-title">IndexNow</h2>
        <label class="field-label" for="indexnow_key">IndexNow anahtarı</label>
        <input id="indexnow_key" type="text" name="indexnow_key" value="<?= e($get('indexnow_key')) ?>" maxlength="100">
        <p class="hint">Boş bırakılırsa bildirim gönderilmez. Anahtar dosyası site kökünde sunulur.</p>
    </div>

    <div class="form-buttons">
        <button type="submit" class="btn btn-primary">Ayarları kaydet</button>
    </div>
</form>

<div class="panel">
    <h2 class="panel-title">Kayıtlı tüm ayarlar</h2>
    <p class="hint">Gelişmiş veya eklenti ayarları dahil tüm anahtar-değer kayıtları.</p>
    <table class="data-table">
        <thead><tr><th>Anahtar</th><th>Değer</th></tr></thead>
        <tbody>
        <?php foreach ($settings as $key => $value): ?>
            <?php
            $sensitive = preg_match('/(key|token|secret|password)/i', (string) $key) === 1;
            $display = $sensitive && (string) $value !== '' ? substr((string) $value, 0, 2) . str_repeat('*', max(4, strlen((string) $value) - 2)) : (string) $value;
            ?>
            <tr>
                <td><?= e((string) $key) ?></td>
                <td><?= e($display) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
