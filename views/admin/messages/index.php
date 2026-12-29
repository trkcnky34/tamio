<?php

declare(strict_types=1);

/** @var list<array<string, mixed>> $messages */
$messages = $messages ?? [];
?>
<div class="panel">
    <h2 class="panel-title">İletişim Mesajları</h2>
    <?php if ($messages === []): ?>
        <p class="muted">Henüz iletişim mesajı yok.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Gönderen</th>
                    <th>Konu / Mesaj</th>
                    <th>Tarih</th>
                    <th><span class="sr-only">İşlem</span></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($messages as $msg): ?>
                    <tr>
                        <td>
                            <strong><?= e((string) $msg['name']) ?></strong><br>
                            <small class="slug"><?= e((string) $msg['email']) ?></small>
                        </td>
                        <td>
                            <?php if (!empty($msg['subject'])): ?><strong><?= e((string) $msg['subject']) ?></strong><br><?php endif; ?>
                            <?= nl2br(e((string) $msg['message']), false) ?>
                        </td>
                        <td><?= e(format_date((string) $msg['created_at'], true)) ?></td>
                        <td class="table-actions">
                            <form method="post" action="<?= e(url('/admin/mesajlar/' . (int) $msg['id'] . '/sil')) ?>" data-confirm="Bu mesaj silinsin mi?">
                                <?= csrf_field() ?>
                                <button type="submit" class="table-action danger">Sil</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
