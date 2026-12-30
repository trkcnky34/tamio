<?php
declare(strict_types=1);

use App\Models\ContentType;

/** @var array{slug:string, name:string, singular:string} $type */
/** @var list<array{key:string, label:string, type:string, options:list<string>, required:bool}> $fields */
$fields = $fields ?? [];
?>
<div class="panel">
    <p><a href="<?= e(url('/admin/icerik-turleri')) ?>">← İçerik türleri</a> · <a href="<?= e(url('/admin/icerik-turleri/kayitlar?tur=' . rawurlencode($type['slug']))) ?>">Kayıtlar</a></p>
    <h2 class="panel-title"><?= e($type['name']) ?> — alanlar</h2>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Anahtar</th><th>Etiket</th><th>Tür</th><th>Zorunlu</th><th>Seçenekler</th><th>İşlemler</th></tr></thead>
            <tbody>
            <?php foreach ($fields as $field): ?>
                <tr>
                    <td><code><?= e($field['key']) ?></code></td>
                    <td><?= e($field['label']) ?></td>
                    <td><?= e(ContentType::FIELD_TYPES[$field['type']] ?? $field['type']) ?></td>
                    <td><?= $field['required'] ? 'Evet' : 'Hayır' ?></td>
                    <td><?= e(implode(', ', $field['options'])) ?></td>
                    <td class="table-actions">
                        <form method="post" action="<?= e(url('/admin/icerik-turleri/alanlar/sil')) ?>" data-confirm="Bu alan ve kayıtlı değerleri silinsin mi?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="tur" value="<?= e($type['slug']) ?>">
                            <input type="hidden" name="key" value="<?= e($field['key']) ?>">
                            <button type="submit" class="table-action danger">Sil</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($fields === []): ?>
                <tr><td colspan="6" class="muted">Henüz alan yok.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (count($fields) < ContentType::MAX_FIELDS): ?>
<div class="panel">
    <h2 class="panel-title">Yeni alan</h2>
    <form method="post" action="<?= e(url('/admin/icerik-turleri/alanlar/ekle')) ?>" class="form-stack">
        <?= csrf_field() ?>
        <input type="hidden" name="tur" value="<?= e($type['slug']) ?>">
        <div class="field-row">
            <div class="field">
                <label class="field-label" for="cf-key">Anahtar</label>
                <input id="cf-key" type="text" name="key" maxlength="40" required pattern="[a-z][a-z0-9_]{1,39}" placeholder="yazar">
            </div>
            <div class="field">
                <label class="field-label" for="cf-label">Etiket</label>
                <input id="cf-label" type="text" name="label" maxlength="100" required placeholder="Yazar">
            </div>
            <div class="field">
                <label class="field-label" for="cf-type">Tür</label>
                <select id="cf-type" name="type">
                    <?php foreach (ContentType::FIELD_TYPES as $typeKey => $typeLabel): ?>
                        <option value="<?= e($typeKey) ?>"><?= e($typeLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <label class="field-label" for="cf-options">Seçenekler (yalnızca Seçim türü, virgülle)</label>
        <input id="cf-options" type="text" name="options" maxlength="500" placeholder="Yeni, Eski">
        <label class="theme-reset"><input type="checkbox" name="required" value="1"> Zorunlu alan</label>
        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">Alan ekle</button>
        </div>
    </form>
</div>
<?php endif; ?>
