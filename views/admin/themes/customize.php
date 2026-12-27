<?php
declare(strict_types=1);
$g = static fn (string $key, string $default = ''): string => (string) setting($key, $default);
?>
<div class="panel">
    <h2 class="panel-title">Tema Özelleştir</h2>
    <form method="post" action="<?= e(url('/admin/tema-ozellestir')) ?>" class="form-stack">
        <?= csrf_field() ?>
        <div class="field-row">
            <div class="field">
                <label class="field-label" for="theme_brand">Marka rengi</label>
                <input id="theme_brand" type="color" name="theme_brand" value="<?= e($g('theme_brand', '#0d9488')) ?>">
            </div>
            <div class="field">
                <label class="field-label" for="theme_brand_dark">Koyu marka rengi</label>
                <input id="theme_brand_dark" type="color" name="theme_brand_dark" value="<?= e($g('theme_brand_dark', '#0f766e')) ?>">
            </div>
        </div>
        <div class="field-row">
            <div class="field">
                <label class="field-label" for="theme_bg">Arka plan</label>
                <input id="theme_bg" type="color" name="theme_bg" value="<?= e($g('theme_bg', '#f2f6f5')) ?>">
            </div>
            <div class="field">
                <label class="field-label" for="theme_surface">Yüzey</label>
                <input id="theme_surface" type="color" name="theme_surface" value="<?= e($g('theme_surface', '#ffffff')) ?>">
            </div>
        </div>
        <div class="field-row">
            <div class="field">
                <label class="field-label" for="theme_ink">Metin</label>
                <input id="theme_ink" type="color" name="theme_ink" value="<?= e($g('theme_ink', '#0f172a')) ?>">
            </div>
            <div class="field">
                <label class="field-label" for="theme_muted">Soluk metin</label>
                <input id="theme_muted" type="color" name="theme_muted" value="<?= e($g('theme_muted', '#475569')) ?>">
            </div>
        </div>
        <div class="field-row">
            <div class="field">
                <label class="field-label" for="theme_font">Yazı tipi</label>
                <select id="theme_font" name="theme_font">
                    <option value="serif" <?= $g('theme_font', 'serif') === 'serif' ? 'selected' : '' ?>>Serif (varsayılan)</option>
                    <option value="sans" <?= $g('theme_font', 'serif') === 'sans' ? 'selected' : '' ?>>Sans-serif</option>
                </select>
            </div>
            <div class="field">
                <label class="field-label" for="theme_radius">Köşe yuvarlaklığı (px)</label>
                <input id="theme_radius" type="number" name="theme_radius" min="0" max="30" value="<?= e($g('theme_radius', '14')) ?>">
            </div>
        </div>
        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">Kaydet</button>
        </div>
    </form>
</div>
