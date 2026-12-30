<?php
declare(strict_types=1);

/** @var array{slug:string, name:string, singular:string} $type */
/** @var list<array<string, mixed>> $entries */
/** @var int $total */
/** @var int $page */
$entries = $entries ?? [];
$totalPages = max(1, (int) ceil($total / 20));
?>
<div class="panel">
    <p><a href="<?= e(url('/admin/icerik-turleri')) ?>">← İçerik türleri</a> · <a href="<?= e(url('/admin/icerik-turleri/alanlar?tur=' . rawurlencode($type['slug']))) ?>">Alanlar</a></p>
    <h2 class="panel-title"><?= e($type['name']) ?> kayıtları</h2>
    <p class="hint">Toplam <?= (int) $total ?> kayıt.</p>
    <p><a class="btn btn-primary" href="<?= e(url('/admin/icerik-turleri/kayit?tur=' . rawurlencode($type['slug']))) ?>">Yeni <?= e($type['singular']) ?></a></p>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Başlık</th><th>Adres</th><th>Durum</th><th>Tarih</th><th>İşlemler</th></tr></thead>
            <tbody>
            <?php foreach ($entries as $entry): ?>
                <tr>
                    <td><?= e((string) $entry['title']) ?></td>
                    <td><code><?= e((string) $entry['slug']) ?></code></td>
                    <td><?= ($entry['status'] ?? '') === 'published' ? 'Yayında' : 'Taslak' ?></td>
                    <td><?= e(format_date((string) ($entry['published_at'] ?? $entry['created_at'] ?? ''))) ?></td>
                    <td class="table-actions">
                        <a class="table-action" href="<?= e(url('/admin/icerik-turleri/kayit?tur=' . rawurlencode($type['slug']) . '&id=' . (int) $entry['id'])) ?>">Düzenle</a>
                        <form method="post" action="<?= e(url('/admin/icerik-turleri/kayit/sil')) ?>" data-confirm="Bu kayıt kalıcı olarak silinsin mi?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="tur" value="<?= e($type['slug']) ?>">
                            <input type="hidden" name="id" value="<?= (int) $entry['id'] ?>">
                            <button type="submit" class="table-action danger">Sil</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($entries === []): ?>
                <tr><td colspan="5" class="muted">Henüz kayıt yok.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
        <p class="pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php if ($i === $page): ?><strong><?= $i ?></strong><?php else: ?><a href="<?= e(url('/admin/icerik-turleri/kayitlar?tur=' . rawurlencode($type['slug']) . '&sayfa=' . $i)) ?>"><?= $i ?></a><?php endif; ?>
            <?php endfor; ?>
        </p>
    <?php endif; ?>
</div>
