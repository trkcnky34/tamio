<?php declare(strict_types=1); /** @var list<array<string,mixed>> $hooks */ /** @var list<array<string,mixed>> $queue */ $queue = $queue ?? []; ?>
<div class="panel">
    <h2 class="panel-title">Yeni Webhook</h2>
    <form method="post" action="<?= e(url('/admin/webhooks')) ?>" class="form-stack">
        <?= csrf_field() ?>
        <label class="field-label" for="wh-url">URL</label>
        <input id="wh-url" type="url" name="url" required maxlength="500">
        <label class="field-label" for="wh-event">Olay</label>
        <select id="wh-event" name="event">
            <option value="post.published">post.published</option>
            <option value="post.created">post.created</option>
            <option value="comment.approved">comment.approved</option>
            <option value="test.ping">test.ping (Test)</option>
        </select>
        <label class="field-label" for="wh-secret">Gizli anahtar (isteğe bağlı)</label>
        <input id="wh-secret" type="text" name="secret" maxlength="100">
        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">Ekle</button>
        </div>
    </form>
</div>
<div class="panel">
    <h2 class="panel-title">Kuyruk</h2>
    <div class="inline-actions">
        <form method="post" action="<?= e(url('/admin/webhooks/isle')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-primary">Kuyruğu işle</button>
        </form>
        <form method="post" action="<?= e(url('/admin/webhooks/test')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-ghost">Test gönder</button>
        </form>
    </div>
    <?php if ($queue === []): ?>
        <p class="muted">Kuyruk boş.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Olay</th><th>Durum</th><th>Deneme</th><th>Sonraki deneme</th><th>Son hata</th><th><span class="sr-only">İşlem</span></th></tr></thead>
                <tbody>
                <?php foreach ($queue as $q): ?>
                    <tr>
                        <td><?= e($q['event']) ?></td>
                        <td><?= e($q['status']) ?></td>
                        <td><?= (int) $q['attempts'] ?></td>
                        <td><?= e($q['next_retry_at']) ?></td>
                        <td><?= e($q['last_error']) ?></td>
                        <td class="table-actions">
                            <?php if ($q['status'] === 'failed'): ?>
                                <form method="post" action="<?= e(url('/admin/webhooks/yeniden-dene')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
                                    <button type="submit" class="btn btn-ghost btn-sm">Yeniden dene</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<div class="panel">
    <h2 class="panel-title">Webhook'lar</h2>
    <?php if ($hooks === []): ?>
        <p class="muted">Henüz webhook tanımlanmamış.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>URL</th><th>Olay</th><th><span class="sr-only">İşlem</span></th></tr></thead>
                <tbody>
                <?php foreach ($hooks as $h): ?>
                    <tr>
                        <td><?= e($h['url']) ?></td>
                        <td><?= e($h['event']) ?></td>
                        <td class="table-actions">
                            <form method="post" action="<?= e(url('/admin/webhooks/sil')) ?>" data-confirm="Bu webhook silinsin mi?">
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
    <?php endif; ?>
</div>
