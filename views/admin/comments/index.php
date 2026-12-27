<?php
declare(strict_types=1);

/** @var list<array<string, mixed>> $comments */
/** @var string|null $status */
/** @var int $pending */
?>
<?php $comments = $comments ?? []; $status = $status ?? null; $pending = $pending ?? 0; ?>
<div class="page-actions">
    <div class="tabs">
        <a class="tab<?= $status === null ? ' active' : '' ?>" href="<?= e(url('/admin/yorumlar')) ?>">Tümü</a>
        <a class="tab<?= $status === 'pending' ? ' active' : '' ?>" href="<?= e(url('/admin/yorumlar?durum=pending')) ?>">Bekleyen</a>
        <a class="tab<?= $status === 'approved' ? ' active' : '' ?>" href="<?= e(url('/admin/yorumlar?durum=approved')) ?>">Onaylı</a>
        <a class="tab<?= $status === 'spam' ? ' active' : '' ?>" href="<?= e(url('/admin/yorumlar?durum=spam')) ?>">Spam</a>
        <a class="tab<?= $status === 'trash' ? ' active' : '' ?>" href="<?= e(url('/admin/yorumlar?durum=trash')) ?>">Çöp</a>
    </div>
</div>
<div class="panel">
    <h2 class="panel-title">Yorumlar</h2>
    <p class="hint">Bekleyen yorum: <?= (int) $pending ?></p>
    <?php if ($comments === []): ?>
        <p class="muted">Bu filtrede yorum yok.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>Yazar</th>
                <th>Yorum</th>
                <th>Yazı</th>
                <th>Durum</th>
                <th>Tarih</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($comments as $comment): ?>
                <tr>
                    <td>
                        <strong><?= e($comment['author_name']) ?></strong>
                        <?php if (!empty($comment['author_email'])): ?><br><small><?= e($comment['author_email']) ?></small><?php endif; ?>
                        <?php if (!empty($comment['author_url'])): ?><br><small><?= e($comment['author_url']) ?></small><?php endif; ?>
                    </td>
                    <td><?= e(mb_substr((string) $comment['content'], 0, 120, 'UTF-8')) ?></td>
                    <td><a href="<?= e(url('/' . $comment['post_slug'])) ?>"><?= e($comment['post_title']) ?></a></td>
                    <td><span class="status status-<?= e($comment['status']) ?>"><?= e(['pending' => 'Bekliyor', 'approved' => 'Onaylı', 'spam' => 'Spam', 'trash' => 'Çöp'][$comment['status']] ?? $comment['status']) ?></span></td>
                    <td><?= e(format_date((string) $comment['created_at'], true)) ?></td>
                    <td>
                        <form method="post" action="<?= e(url('/admin/yorumlar')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $comment['id'] ?>">
                            <?php if ($status === 'trash'): ?>
                                <button type="submit" name="action" value="restore" class="table-action">Geri yükle</button>
                                <button type="submit" name="action" value="purge" class="table-action danger" onclick="return confirm('Yorum kalıcı olarak silinsin mi?');">Kalıcı sil</button>
                            <?php else: ?>
                                <?php if ($comment['status'] !== 'approved'): ?>
                                    <button type="submit" name="action" value="approve" class="table-action">Onayla</button>
                                <?php endif; ?>
                                <?php if ($comment['status'] !== 'spam'): ?>
                                    <button type="submit" name="action" value="spam" class="table-action">Spam</button>
                                <?php endif; ?>
                                <?php if ($comment['status'] !== 'trash'): ?>
                                    <button type="submit" name="action" value="trash" class="table-action danger">Çöp</button>
                                <?php endif; ?>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>