<?php declare(strict_types=1); /** @var list<array<string,mixed>> $results */ ?>
<div class="panel">
    <h2 class="panel-title">Bağlantı Denetimi</h2>
    <p class="hint">Yayımlanmış içerikteki bağlantılar sıraya alınır. Denetimler sayfa isteğini bekletmeden cron ile yapılır.</p>
    <form method="post" action="<?= e(url('/admin/baglantilar/isle')) ?>">
        <?= csrf_field() ?>
        <button class="btn btn-primary" type="submit">25 bağlantıyı şimdi denetle</button>
    </form>
    <?php if ($results === []): ?><p class="muted">Denetlenecek bağlantı yok.</p><?php else: ?>
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Durum</th><th>Bağlantı</th><th>İçerik</th><th>Son denetim</th></tr></thead>
        <tbody><?php foreach ($results as $r): $status = (int) $r['status_code']; $checked = !empty($r['checked_at']); ?>
            <tr>
                <td><?= $status === 0 ? ($checked ? 'Hatalı' . (!empty($r['last_error']) ? ' · ' . e((string) $r['last_error']) : '') : 'Sırada') : ($status < 400 ? 'HTTP ' . $status : 'Hatalı · HTTP ' . $status) ?></td>
                <td><a href="<?= e($r['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($r['url']) ?></a></td>
                <td><?= e($r['source_title']) ?></td>
                <td><?= e((string) ($r['checked_at'] ?? '—')) ?></td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div><?php endif; ?>
</div>
