<?php declare(strict_types=1); /** @var list<array<string,mixed>> $hooks */ ?>
<div class="panel">
    <h2 class="panel-title">Yeni Webhook</h2>
    <form method="post" action="<?= e(url('/admin/webhooks')) ?>" class="form-stack">
        <?= csrf_field() ?>
        <label>URL</label>
        <input type="url" name="url" required maxlength="500">
        <label>Olay</label>
        <select name="event">
            <option value="post.published">post.published</option>
            <option value="post.created">post.created</option>
            <option value="comment.approved">comment.approved</option>
        </select>
        <label>Gizli anahtar (isteğe bağlı)</label>
        <input type="text" name="secret" maxlength="100">
        <button type="submit" class="btn btn-primary">Ekle</button>
    </form>
</div>
<div class="panel">
    <h2 class="panel-title">Webhook'lar</h2>
    <table class="data-table">
        <thead><tr><th>URL</th><th>Olay</th><th>İşlem</th></tr></thead>
        <tbody>
        <?php foreach ($hooks as $h): ?>
            <tr>
                <td><?= e($h['url']) ?></td>
                <td><?= e($h['event']) ?></td>
                <td>
                    <form method="post" action="<?= e(url('/admin/webhooks/sil')) ?>" style="display:inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $h['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Sil</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
