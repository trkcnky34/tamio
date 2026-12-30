<?php
declare(strict_types=1);

use App\Models\ContentType;

/** @var array{slug:string, name:string, singular:string} $type */
/** @var list<array{key:string, label:string, type:string, options:list<string>, required:bool}> $fields */
/** @var array<string, mixed>|null $entry */
/** @var array<string, string> $values */
/** @var array<string, string> $errors */
$fields = $fields ?? [];
$values = $values ?? [];
$errors = $errors ?? [];
$entry = $entry ?? ['id' => null, 'title' => '', 'slug' => '', 'excerpt' => '', 'content' => '', 'status' => 'draft'];
?>
<div class="panel">
    <p><a href="<?= e(url('/admin/icerik-turleri/kayitlar?tur=' . rawurlencode($type['slug']))) ?>">← <?= e($type['name']) ?> kayıtları</a></p>
    <h2 class="panel-title"><?= e($entry['id'] !== null ? 'Düzenle' : 'Yeni') ?>: <?= e($type['singular']) ?></h2>
    <?php if ($errors !== []): ?>
        <div class="alert alert-error" role="alert">Lütfen aşağıdaki hataları düzeltin: <?= e(implode(' ', array_values($errors))) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/admin/icerik-turleri/kayit')) ?>" class="form-stack">
        <?= csrf_field() ?>
        <input type="hidden" name="tur" value="<?= e($type['slug']) ?>">
        <input type="hidden" name="id" value="<?= (int) ($entry['id'] ?? 0) ?>">
        <label class="field-label" for="et-title">Başlık <span class="req">*</span></label>
        <input id="et-title" type="text" name="title" maxlength="200" required value="<?= e((string) ($entry['title'] ?? '')) ?>">
        <label class="field-label" for="et-slug">Bağlantı adı (slug)</label>
        <input id="et-slug" type="text" name="slug" maxlength="200" value="<?= e((string) ($entry['slug'] ?? '')) ?>" placeholder="Boşsa başlıktan üretilir">
        <label class="field-label" for="et-excerpt">Özet</label>
        <textarea id="et-excerpt" name="excerpt" rows="2" maxlength="400"><?= e((string) ($entry['excerpt'] ?? '')) ?></textarea>
        <label class="field-label" for="et-content">İçerik <span class="req">*</span></label>
        <textarea id="et-content" name="content" rows="8" required><?= e((string) ($entry['content'] ?? '')) ?></textarea>
        <div class="field-row">
            <div class="field">
                <label class="field-label" for="et-status">Durum</label>
                <select id="et-status" name="status">
                    <option value="draft" <?= ($entry['status'] ?? '') !== 'published' ? 'selected' : '' ?>>Taslak</option>
                    <option value="published" <?= ($entry['status'] ?? '') === 'published' ? 'selected' : '' ?>>Yayında</option>
                </select>
            </div>
            <div class="field">
                <label class="field-label" for="et-seo-title">SEO başlığı</label>
                <input id="et-seo-title" type="text" name="seo_title" maxlength="120" value="<?= e((string) ($entry['seo_title'] ?? '')) ?>">
            </div>
        </div>
        <label class="field-label" for="et-seo-desc">SEO açıklaması</label>
        <textarea id="et-seo-desc" name="seo_description" rows="2" maxlength="320"><?= e((string) ($entry['seo_description'] ?? '')) ?></textarea>

        <?php if ($fields !== []): ?>
            <h3>Alanlar</h3>
            <?php foreach ($fields as $field): ?>
                <?php
                $name = 'fields[' . $field['key'] . ']';
                $value = (string) ($values[$field['key']] ?? '');
                $id = 'ef-' . $field['key'];
                ?>
                <label class="field-label" for="<?= e($id) ?>"><?= e($field['label']) ?><?= $field['required'] ? ' <span class="req">*</span>' : '' ?></label>
                <?php if ($field['type'] === 'select'): ?>
                    <select id="<?= e($id) ?>" name="<?= e($name) ?>">
                        <option value="">Seçin</option>
                        <?php foreach ($field['options'] as $option): ?>
                            <option value="<?= e($option) ?>" <?= $value === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php elseif ($field['type'] === 'text'): ?>
                    <textarea id="<?= e($id) ?>" name="<?= e($name) ?>" rows="2" maxlength="2000"><?= e($value) ?></textarea>
                <?php else: ?>
                    <?php
                    $inputType = match ($field['type']) {
                        'number' => 'number',
                        'date' => 'date',
                        'image' => 'text',
                        'url' => 'url',
                        default => 'text',
                    };
                    $placeholder = match ($field['type']) {
                        'image' => '/uploads/... veya https://...',
                        'url' => 'https://...',
                        default => '',
                    };
                    ?>
                    <input id="<?= e($id) ?>" type="<?= e($inputType) ?>" name="<?= e($name) ?>" value="<?= e($value) ?>" placeholder="<?= e($placeholder) ?>"<?= $field['type'] === 'number' ? ' step="any"' : '' ?>>
                <?php endif; ?>
                <?php if (isset($errors[$field['key']])): ?><p class="field-error" role="alert"><?= e($errors[$field['key']]) ?></p><?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>

        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">Kaydet</button>
        </div>
    </form>
</div>
