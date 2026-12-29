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
        <label class="field-label" for="token-name">Ad</label>
        <input id="token-name" type="text" name="name" required maxlength="80">
        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">Oluştur</button>
        </div>
    </form>
</div>
<div class="panel">
    <h2 class="panel-title">Tokenler</h2>
    <?php if ($tokens === []): ?>
        <p class="muted">Henüz API token oluşturulmamış.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Ad</th><th>Oluşturulma</th><th>Son kullanım</th><th><span class="sr-only">İşlem</span></th></tr></thead>
                <tbody>
                <?php foreach ($tokens as $t): ?>
                    <tr>
                        <td><?= e($t['name']) ?></td>
                        <td><?= e((string) $t['created_at']) ?></td>
                        <td><?= e((string) ($t['last_used_at'] ?? '—')) ?></td>
                        <td class="table-actions">
                            <form method="post" action="<?= e(url('/admin/api-tokenler/iptal')) ?>" data-confirm="Bu API token iptal edilsin mi?">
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
    <?php endif; ?>
</div>
