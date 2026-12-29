<?php
declare(strict_types=1);

use App\Core\Theme;

/**
 * @var string $themeName
 * @var array{
 *     colors: array<string, array{value:string, default:string, overridden:bool}>,
 *     radius: string,
 *     radiusDefault: string,
 *     font: string,
 *     fontDefault: string,
 *     customCss: string
 * } $fields
 */
$colorLabels = [
    'brand' => 'Marka rengi',
    'brand_dark' => 'Koyu marka rengi',
    'brand_soft' => 'Yumuşak marka rengi',
    'bg' => 'Arka plan',
    'surface' => 'Yüzey',
    'ink' => 'Metin',
    'muted' => 'Soluk metin',
    'line' => 'Çizgi',
];
$fontDefaultLabel = $fields['fontDefault'] === 'serif' ? 'Serif' : 'Sans-serif';
$fontStack = Theme::FONT_STACKS[$fields['font']] ?? Theme::FONT_STACKS[$fields['fontDefault']] ?? Theme::FONT_STACKS['serif'];
$colorValue = static fn (string $field): string => $fields['colors'][$field]['value'] !== '' ? $fields['colors'][$field]['value'] : '#888888';
$previewStyle = implode(';', [
    '--pv-bg:' . $colorValue('bg'),
    '--pv-surface:' . $colorValue('surface'),
    '--pv-ink:' . $colorValue('ink'),
    '--pv-muted:' . $colorValue('muted'),
    '--pv-line:' . $colorValue('line'),
    '--pv-brand:' . $colorValue('brand'),
    '--pv-brand-dark:' . $colorValue('brand_dark'),
    '--pv-brand-soft:' . $colorValue('brand_soft'),
    '--pv-radius:' . (int) $fields['radius'] . 'px',
    '--pv-font-display:' . $fontStack,
    '--pv-font-body:' . $fontStack,
]);
?>
<div class="theme-customize-layout">
    <div class="panel">
        <h2 class="panel-title">Tema Özelleştir</h2>
        <p class="hint">Etkin tema: <strong><?= e($themeName) ?></strong>. Buradaki ayarlar yalnızca bu temayı etkiler. Başka bir temaya geçtiğinizde onun kendi renkleri kullanılır. Alanı boş bırakırsanız veya "Temaya dön" kutusunu işaretlerseniz temanın kendi değeri kullanılır.</p>
        <form method="post" action="<?= e(url('/admin/tema-ozellestir')) ?>" class="form-stack" data-theme-customize-form
              data-default-font="<?= e($fields['fontDefault']) ?>" data-default-radius="<?= e($fields['radiusDefault']) ?>">
            <?= csrf_field() ?>
            <fieldset class="theme-color-grid">
                <legend class="sr-only">Renkler</legend>
                <?php foreach (Theme::CUSTOMIZE_COLORS as $field => $cssVar): ?>
                    <?php $color = $fields['colors'][$field]; ?>
                    <div class="field theme-color-field">
                        <label class="field-label" for="theme_<?= e($field) ?>">
                            <?= e($colorLabels[$field] ?? $field) ?>
                            <code class="theme-var-name"><?= e($cssVar) ?></code>
                        </label>
                        <div class="theme-color-row">
                            <input id="theme_<?= e($field) ?>" type="color" name="theme_<?= e($field) ?>"
                                   value="<?= e($colorValue($field)) ?>"
                                   data-default="<?= e($color['default'] !== '' ? $color['default'] : '#888888') ?>">
                            <label class="theme-reset">
                                <input type="checkbox" name="reset_<?= e($field) ?>" value="1"<?= $color['overridden'] ? '' : ' checked' ?>>
                                Temaya dön
                            </label>
                        </div>
                    </div>
                <?php endforeach; ?>
            </fieldset>
            <div class="field-row">
                <div class="field">
                    <label class="field-label" for="theme_font">Yazı tipi</label>
                    <select id="theme_font" name="theme_font">
                        <option value="" <?= $fields['font'] === '' ? 'selected' : '' ?>>Tema varsayılanı (<?= e($fontDefaultLabel) ?>)</option>
                        <option value="serif" <?= $fields['font'] === 'serif' ? 'selected' : '' ?>>Serif</option>
                        <option value="sans" <?= $fields['font'] === 'sans' ? 'selected' : '' ?>>Sans-serif</option>
                    </select>
                </div>
                <div class="field">
                    <label class="field-label" for="theme_radius">Köşe yuvarlaklığı (px)</label>
                    <input id="theme_radius" type="number" name="theme_radius" min="0" max="30"
                           value="<?= e($fields['radius']) ?>" placeholder="<?= e($fields['radiusDefault']) ?>">
                    <?php if ($fields['radius'] !== ''): ?>
                        <label class="theme-reset">
                            <input type="checkbox" name="reset_radius" value="1">
                            Temaya dön (<?= e($fields['radiusDefault']) ?> px)
                        </label>
                    <?php endif; ?>
                </div>
            </div>
            <div class="field">
                <label class="field-label" for="theme_custom_css">Ek CSS</label>
                <textarea id="theme_custom_css" name="theme_custom_css" rows="10" class="code-area" spellcheck="false" placeholder="/* Bu alandaki CSS yalnızca etkin temaya eklenir. Örn: .site-header { ... } */"><?= e($fields['customCss']) ?></textarea>
                <p class="hint">En fazla 20 KB. Tema dosyalarına dokunmadan renk, boşluk veya yazı tipi gibi küçük tasarım değişikliklerini buraya yazabilirsiniz. <code>&lt;/style</code> ifadesi kabul edilmez. Ek CSS kaydettikten sonra sitede görünür.</p>
            </div>
            <div class="form-buttons">
                <button type="submit" class="btn btn-primary">Kaydet</button>
            </div>
        </form>
    </div>
    <aside class="panel theme-preview-panel" aria-labelledby="theme-preview-title">
        <h2 class="panel-title" id="theme-preview-title">Canlı önizleme</h2>
        <p class="hint">Renk, yazı tipi ve köşe değişikliklerini kaydetmeden önce burada görün. Örnek içeriktir; site sayfalarını etkilemez.</p>
        <div class="theme-preview" data-theme-preview style="<?= e($previewStyle) ?>">
            <div class="theme-preview-header">
                <span class="theme-preview-mark" aria-hidden="true">T</span>
                <strong class="theme-preview-brand">Site adı</strong>
                <span class="theme-preview-nav">Ana Sayfa · Yazılar</span>
            </div>
            <div class="theme-preview-body">
                <article class="theme-preview-card">
                    <h3 class="theme-preview-title">Örnek yazı başlığı</h3>
                    <p class="theme-preview-text">Bu alan tema renklerini ve yazı tipini dener. Gerçek yazılarınız kendi temanızın düzenini kullanır.</p>
                    <p class="theme-preview-muted">12 Aralık 2026 · 3 dk okuma</p>
                    <button type="button" class="theme-preview-btn">Devamını oku</button>
                </article>
            </div>
        </div>
    </aside>
</div>
