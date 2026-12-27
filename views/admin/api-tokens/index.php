<?php declare(strict_types=1); /** @var list<array<string,mixed>> $tokens */ /** @var string|null $newToken */ ?>
<?php if (!empty($newToken)): ?>
<div class="panel">
    <h2 class="panel-title">Yeni Token</h2>
    <code><?= e($newToken) ?></code>
</div>
<?php endif; ?>
<div class="panel">
    <h2 class="panel-title">Yeni Token Oluştur</h2>
    <form method="post" action="<?= e(url('/admin/api-tokenler')) ?>" class="form-stack">
        <?= csrf_field() ?>
        <label>Ad</label>
        <input type="text" name="name" required maxlength="80">
        <button type="submit" class="btn btn-primary">Oluştur</button>
    </form>
</div>
<div class="panel">
    <h2 class="panel-title">Tokenler</h2>
    <table class="data-table">
        <thead><tr><th>Ad</th><th>Oluşturulma</th><th>İşlem</th></tr></thead>
        <tbody>
        <?php foreach ($tokens as $t): ?>
            <tr>
                <td><?= e($t['name']) ?></td>
                <td><?= e((string) $t['created_at']) ?></td>
                <td>
                    <form method="post" action="<?= e(url('/admin/api-tokenler/iptal')) ?>" style="display:inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">İptal</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
