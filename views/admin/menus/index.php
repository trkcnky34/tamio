<?php declare(strict_types=1); ?>
<div class="panel">
    <h2 class="panel-title">Menü öğesi ekle</h2>
    <form method="post" action="<?= e(url('/admin/menuler')) ?>" class="form-stack">
        <?= csrf_field() ?>
        <label class="field-label" for="label">Etiket</label>
        <input id="label" name="label" type="text" required maxlength="80">
        <label class="field-label" for="url">Adres</label>
        <input id="url" name="url" type="text" required maxlength="200" placeholder="/sayfa/slug veya https://...">
        <button type="submit" class="btn btn-primary">Ekle</button>
    </form>
</div>
<div class="panel">
    <h2 class="panel-title">Ana menü</h2>
    <div class="table-wrap">
        <table class="data-table menus-table">
            <thead><tr><th>Etiket</th><th>Adres</th><th><span class="sr-only">İşlem</span></th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= e((string) $item['label']) ?></td>
                    <td><?= e((string) $item['url']) ?></td>
                    <td class="table-actions">
                        <form method="post" action="<?= e(url('/admin/menuler/' . $item['id'] . '/sil')) ?>" data-confirm="Bu menü öğesi silinsin mi?">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-danger btn-sm">Sil</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($items === []): ?>
                <tr><td colspan="3" class="muted">Henüz menü öğesi yok; varsayılan sayfalar kullanılır.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
