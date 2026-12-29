<?php
declare(strict_types=1);
/** @var list<array<string,mixed>> $redirects */
$redirects = $redirects ?? [];
?>
<div class="panel">
    <h2 class="panel-title">Yeni yönlendirme</h2>
    <form method="post" action="<?= e(url('/admin/yonlendirmeler')) ?>">
        <?= csrf_field() ?>
        <div class="field-row">
            <div class="field">
                <label class="field-label" for="old_path">Eski adres</label>
                <input id="old_path" type="text" name="old_path" placeholder="/eski-yazi" required>
            </div>
            <div class="field">
                <label class="field-label" for="new_path">Yeni adres</label>
                <input id="new_path" type="text" name="new_path" placeholder="/yeni-yazi veya https://..." required>
            </div>
        </div>
        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">Ekle</button>
        </div>
    </form>
</div>
<div class="panel">
    <h2 class="panel-title">Yönlendirmeler</h2>
    <?php if ($redirects === []): ?>
        <p class="muted">Henüz yönlendirme yok.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Eski</th><th>Yeni</th><th>Kod</th><th><span class="sr-only">İşlem</span></th></tr></thead>
                <tbody>
                <?php foreach ($redirects as $redirect): ?>
                    <tr>
                        <td><?= e($redirect['old_path']) ?></td>
                        <td><?= e($redirect['new_path']) ?></td>
                        <td><?= (int) $redirect['status_code'] ?></td>
                        <td class="table-actions">
                            <form method="post" action="<?= e(url('/admin/yonlendirmeler/' . $redirect['id'] . '/sil')) ?>" data-confirm="Bu yönlendirme silinsin mi?">
                                <?= csrf_field() ?>
                                <button type="submit" class="table-action danger">Sil</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
