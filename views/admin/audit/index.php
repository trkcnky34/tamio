<?php
declare(strict_types=1);
/** @var list<array<string, mixed>> $entries */
$entries = $entries ?? [];
?>
<div class="panel">
    <h2 class="panel-title">Denetim Günlüğü</h2>
    <p><a class="btn btn-ghost" href="<?= e(url('/admin/denetim/disa-aktar')) ?>">CSV olarak dışa aktar</a></p>
    <?php if ($entries === []): ?>
        <p class="muted">Kayıt yok.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Tarih</th><th>Kullanıcı</th><th>İşlem</th><th>Hedef</th><th>Detay</th></tr></thead>
                <tbody>
                <?php foreach ($entries as $e): ?>
                    <tr>
                        <td><?= e($e['created_at']) ?></td>
                        <td><?= e($e['username']) ?></td>
                        <td><?= e($e['action']) ?></td>
                        <td><?= e($e['target_type']) ?><?= $e['target_id'] !== null ? ' #' . (int) $e['target_id'] : '' ?></td>
                        <td><?= e($e['detail']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
