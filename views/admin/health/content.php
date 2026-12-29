<?php declare(strict_types=1); /** @var list<array<string,mixed>> $rows */ ?>
<div class="panel">
    <h2 class="panel-title">İçerik Sağlığı</h2>
    <p class="hint">Yayımlanmış yazı ve sayfalar başlık, açıklama, içerik, görseller ve okunabilirlik ölçütleriyle taranır.</p>
    <?php if ($rows === []): ?><p class="muted">Yayımlanmış içerik bulunamadı.</p><?php else: ?>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>Puan</th><th>İçerik</th><th>Eksik kontroller</th></tr></thead><tbody>
    <?php foreach ($rows as $row): $issues = array_values(array_filter($row['checks'], static fn (array $check): bool => $check['status'] === 'poor')); ?>
        <tr><td><?= (int) $row['score'] ?>/100</td><td><a href="<?= e(url('/admin/' . ($row['type'] === 'page' ? 'pages' : 'posts') . '/' . (int) $row['id'] . '/edit')) ?>"><?= e($row['title']) ?></a><br><span class="muted"><?= e($row['type'] === 'page' ? 'Sayfa' : 'Yazı') ?></span></td>
        <td><?php if ($issues === []): ?>Belirgin sorun yok.<?php else: ?><ul><?php foreach ($issues as $issue): ?><li><?= e($issue['message']) ?></li><?php endforeach; ?></ul><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
</div>
