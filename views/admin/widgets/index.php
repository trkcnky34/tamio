<?php
declare(strict_types=1);

use App\Models\Widget;

/** @var list<array<string, string>> $sidebarWidgets */
/** @var list<array<string, string>> $footerWidgets */
/** @var bool $sidebarCustom */
/** @var bool $footerCustom */
$areas = [
    'sidebar' => ['label' => 'Kenar çubuğu', 'items' => $sidebarWidgets, 'custom' => $sidebarCustom],
    'footer' => ['label' => 'Alt alan', 'items' => $footerWidgets, 'custom' => $footerCustom],
];
?>
<div class="panel">
    <h2 class="panel-title">Bileşenler</h2>
    <p class="hint">Kenar çubuğu ve alt alan için bileşenleri buradan ekleyip sıralayabilirsiniz. Hiç özel bileşen kaydedilmediyse sitenin mevcut varsayılan görünümü kullanılır. İlk bileşeni eklediğinizde o alanda yalnızca eklediğiniz bileşenler gösterilir.</p>
</div>

<?php foreach ($areas as $areaKey => $area): ?>
    <div class="panel" id="<?= e($areaKey) ?>">
        <h2 class="panel-title"><?= e($area['label']) ?></h2>
        <?php if (!$area['custom']): ?>
            <p class="hint">Varsayılan görünüm kullanılıyor. Özel bileşen listesi için aşağıdan ekleyin.</p>
        <?php endif; ?>

        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Sıra</th><th>Tür</th><th>Başlık</th><th>İşlemler</th></tr></thead>
                <tbody>
                <?php foreach ($area['items'] as $index => $widget): ?>
                    <tr>
                        <td><?= (int) ($index + 1) ?></td>
                        <td><?= e(Widget::TYPES[$widget['type']] ?? $widget['type']) ?></td>
                        <td>
                            <?= e($widget['title'] !== '' ? $widget['title'] : '—') ?>
                            <?php if ($widget['type'] === 'text' && $widget['text'] !== ''): ?>
                                <div class="muted"><?= e(excerpt_text($widget['text'], 90)) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="table-actions">
                            <?php if ($index > 0): ?>
                                <form method="post" action="<?= e(url('/admin/bilesenler/tasi')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="area" value="<?= e($areaKey) ?>">
                                    <input type="hidden" name="id" value="<?= e($widget['id']) ?>">
                                    <input type="hidden" name="direction" value="up">
                                    <button type="submit" class="table-action" aria-label="Yukarı taşı">↑</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($index < count($area['items']) - 1): ?>
                                <form method="post" action="<?= e(url('/admin/bilesenler/tasi')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="area" value="<?= e($areaKey) ?>">
                                    <input type="hidden" name="id" value="<?= e($widget['id']) ?>">
                                    <input type="hidden" name="direction" value="down">
                                    <button type="submit" class="table-action" aria-label="Aşağı taşı">↓</button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="<?= e(url('/admin/bilesenler/sil')) ?>" class="inline-form" data-confirm="Bu bileşen silinsin mi?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="area" value="<?= e($areaKey) ?>">
                                <input type="hidden" name="id" value="<?= e($widget['id']) ?>">
                                <button type="submit" class="table-action">Sil</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($area['items'] === []): ?>
                    <tr><td colspan="4" class="muted">Henüz özel bileşen yok.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <h3>Bileşen ekle</h3>
        <form method="post" action="<?= e(url('/admin/bilesenler/ekle')) ?>" class="form-stack">
            <?= csrf_field() ?>
            <input type="hidden" name="area" value="<?= e($areaKey) ?>">
            <div class="field-row">
                <div class="field">
                    <label class="field-label" for="<?= e($areaKey) ?>-type">Tür</label>
                    <select id="<?= e($areaKey) ?>-type" name="type">
                        <?php foreach (Widget::TYPES as $typeKey => $typeLabel): ?>
                            <option value="<?= e($typeKey) ?>"><?= e($typeLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label class="field-label" for="<?= e($areaKey) ?>-title">Başlık (isteğe bağlı)</label>
                    <input id="<?= e($areaKey) ?>-title" type="text" name="title" maxlength="120">
                </div>
            </div>
            <label class="field-label" for="<?= e($areaKey) ?>-text">Metin (yalnızca Metin bileşeni için)</label>
            <textarea id="<?= e($areaKey) ?>-text" name="text" rows="3" maxlength="5000"></textarea>
            <div class="form-buttons">
                <button type="submit" class="btn btn-primary">Bileşen ekle</button>
            </div>
        </form>
    </div>
<?php endforeach; ?>
