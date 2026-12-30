<?php
declare(strict_types=1);

/** @var list<array<string, mixed>> $items */
$items = $items ?? [];
$groups = [];
foreach ($items as $item) {
    $date = (string) ($item['published_at'] ?? '');
    $day = $date !== '' ? date('Y-m-d', strtotime($date) ?: time()) : 'Tarihsiz';
    $groups[$day][] = $item;
}
ksort($groups);
?>
<div class="panel">
    <h2 class="panel-title">Yayın takvimi</h2>
    <p class="hint">İleri bir yayın tarihiyle zamanlanmış yazılar. Yayın tarihi geldiğinde zamanlanmış görev yazıyı yayımlar.</p>
    <?php if ($items === []): ?>
        <p class="muted">Zamanlanmış yazı yok. Yazı düzenleme ekranında ileri bir yayın tarihi girerek planlayabilirsiniz.</p>
    <?php else: ?>
        <?php foreach ($groups as $day => $dayItems): ?>
            <h3><?= e(format_date($day) !== '' ? format_date($day) : $day) ?></h3>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Saat</th><th>Başlık</th><th>Yazar</th><th>İşlemler</th></tr></thead>
                    <tbody>
                    <?php foreach ($dayItems as $item): ?>
                        <tr>
                            <td><?= e($item['published_at'] ? date('H:i', strtotime((string) $item['published_at']) ?: time()) : '—') ?></td>
                            <td><?= e((string) $item['title']) ?></td>
                            <td><?= e((string) ($item['author_name'] ?? '—')) ?></td>
                            <td class="table-actions">
                                <a class="table-action" href="<?= e(url('/admin/posts/' . (int) $item['id'] . '/edit')) ?>">Düzenle</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
