<?php
declare(strict_types=1);
/** @var list<array<string,mixed>> $rows */
$rows = $rows ?? [];
$statusLabels = ['published' => 'Yayında', 'draft' => 'Taslak', 'pending' => 'Onay bekliyor'];
?>
<div class="panel">
    <h2 class="panel-title">SEO Denetimi</h2>
    <p class="hint">Puan düşükten yükseğe sıralanır. Eksik alanları yazı düzenleme ekranından tamamlayın.</p>
    <?php if ($rows === []): ?>
        <p class="muted">Denetlenecek içerik yok.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Başlık</th>
                        <th>Tür</th>
                        <th>Durum</th>
                        <th>Puan</th>
                        <th>Sorunlar</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php
                    $issues = [];
                    foreach (($row['checks'] ?? []) as $check) {
                        if (($check['status'] ?? '') !== 'good') {
                            $issues[] = $check['message'] ?? '';
                        }
                    }
                    $rawStatus = (string) ($row['status'] ?? '');
                    ?>
                    <tr>
                        <td><a href="<?= e(url('/admin/' . ($row['type'] === 'page' ? 'pages' : 'posts') . '/' . $row['id'] . '/edit')) ?>"><?= e($row['title'] ?? '') ?></a></td>
                        <td><?= e(($row['type'] ?? '') === 'page' ? 'Sayfa' : 'Yazı') ?></td>
                        <td><?= e($statusLabels[$rawStatus] ?? $rawStatus) ?></td>
                        <td><strong><?= (int) ($row['score'] ?? 0) ?></strong>/100</td>
                        <td><?= e(implode(' ', array_slice($issues, 0, 3))) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
