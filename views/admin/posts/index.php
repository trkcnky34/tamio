<?php

declare(strict_types=1);

/** @var string $type */
/** @var list<array<string, mixed>> $posts */
/** @var int $total */
/** @var int $page */
/** @var int $perPage */
/** @var string|null $status */
/** @var int|null $categoryId */
/** @var string|null $categoryName */
$posts = $posts ?? [];
$status = $status ?? null;
$page = $page ?? 1;
$perPage = $perPage ?? 20;
$total = $total ?? 0;

$basePath = $type === 'page' ? '/admin/pages' : '/admin/posts';
$totalPages = max(1, (int) ceil($total / $perPage));
$labelSingular = $type === 'page' ? 'Sayfa' : 'Yazı';
$categoryId = $categoryId ?? null;
$categoryQuery = $categoryId !== null ? '?category_id=' . $categoryId : '';
$categorySuffix = $categoryId !== null ? '&category_id=' . $categoryId : '';
?>
<div class="page-actions">
    <div class="tabs">
        <a class="tab<?= $type === 'post' ? ' active' : '' ?>" href="<?= e(url('/admin/posts')) ?>">Yazılar</a>
        <a class="tab<?= $type === 'page' ? ' active' : '' ?>" href="<?= e(url('/admin/pages')) ?>">Sayfalar</a>
    </div>
    <a class="btn btn-primary" href="<?= e(url($basePath . '/new')) ?>">+ Yeni <?= e(mb_strtolower($labelSingular, 'UTF-8')) ?></a>
</div>

<div class="page-actions" style="margin-bottom:12px;">
    <div class="tabs">
        <a class="tab<?= $status === null ? ' active' : '' ?>" href="<?= e(url($basePath . $categoryQuery)) ?>">Tümü</a>
        <a class="tab<?= $status === 'published' ? ' active' : '' ?>" href="<?= e(url($basePath . '?durum=published' . $categorySuffix)) ?>">Yayında</a>
        <a class="tab<?= $status === 'draft' ? ' active' : '' ?>" href="<?= e(url($basePath . '?durum=draft' . $categorySuffix)) ?>">Taslak</a>
        <a class="tab<?= $status === 'scheduled' ? ' active' : '' ?>" href="<?= e(url($basePath . '?durum=scheduled' . $categorySuffix)) ?>">Zamanlanmış</a>
        <a class="tab<?= $status === 'trash' ? ' active' : '' ?>" href="<?= e(url($basePath . '?durum=trash' . $categorySuffix)) ?>">Çöp</a>
    </div>
</div>

<div class="panel">
    <?php if ($posts === []): ?>
        <p class="muted">Henüz kayıt yok. “Yeni <?= e(mb_strtolower($labelSingular, 'UTF-8')) ?>” ile başlayın.</p>
    <?php else: ?>
        <form method="post" action="<?= e(url($basePath . '/bulk')) ?>" id="bulk-form" class="bulk-bar">
            <?= csrf_field() ?>
            <select name="bulk_action">
                <option value="">Toplu işlem…</option>
                <option value="trash">Çöpe taşı</option>
            </select>
            <button type="submit" class="btn">Uygula</button>
            <span id="bulk-count" class="muted"></span>
        </form>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><input type="checkbox" id="bulk-all" aria-label="Tümünü seç"></th>
                    <th>Başlık</th>
                    <th>Durum</th>
                    <?php if ($type === 'post'): ?><th>Kategori</th><?php endif; ?>
                    <th>Tarih</th>
                    <th>Görüntüleme</th>
                    <th class="table-actions-col">İşlemler</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($posts as $post): ?>
                    <tr>
                        <td><input type="checkbox" class="bulk-cb" name="ids[]" value="<?= (int) $post['id'] ?>" form="bulk-form"></td>
                        <td>
                            <a class="strong-link" href="<?= e(url($basePath . '/' . $post['id'] . '/edit')) ?>"><?= e($post['title']) ?></a>
                            <small class="slug">/<?= e($post['slug']) ?></small>
                        </td>
                        <td><span class="status status-<?= e($post['status']) ?>"><?= $post['status'] === 'published' ? 'Yayında' : 'Taslak' ?></span></td>
                        <?php if ($type === 'post'): ?><td><?= e($post['category_name'] ?? '—') ?></td><?php endif; ?>
                        <td><?= e(format_date((string) ($post['published_at'] ?? $post['updated_at']), true)) ?></td>
                        <td>
                            <?php if ($post['status'] === 'published'): ?>
                                <a href="<?= e(url('/' . $post['slug'])) ?>" target="_blank" rel="noopener"><?= (int) $post['views'] ?> ↗</a>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td class="table-actions">
                            <?php if ($status === 'trash'): ?>
                                <form method="post" action="<?= e(url($basePath . '/' . $post['id'] . '/restore')) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="table-action">Geri yükle</button>
                                </form>
                                <form method="post" action="<?= e(url($basePath . '/' . $post['id'] . '/purge')) ?>" data-confirm="“<?= e($post['title']) ?>” kalıcı olarak silinsin mi?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="table-action danger">Kalıcı sil</button>
                                </form>
                            <?php else: ?>
                                <a class="table-action" href="<?= e(url($basePath . '/' . $post['id'] . '/edit')) ?>">Düzenle</a>
                                <form method="post" action="<?= e(url($basePath . '/' . $post['id'] . '/delete')) ?>" data-confirm="“<?= e($post['title']) ?>” çöpe taşısın mı?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="table-action danger">Sil</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="Sayfalar">
                <?php $qs = ($status !== null ? '&durum=' . urlencode($status) : '') . $categorySuffix; ?>
                <?php if ($page > 1): ?><a class="page-link" href="<?= e(url($basePath . '?sayfa=' . ($page - 1) . $qs)) ?>">← Önceki</a><?php endif; ?>
                <span class="page-info">Sayfa <?= $page ?> / <?= $totalPages ?></span>
                <?php if ($page < $totalPages): ?><a class="page-link" href="<?= e(url($basePath . '?sayfa=' . ($page + 1) . $qs)) ?>">Sonraki →</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script nonce="<?= e(App\Core\Security::nonce()) ?>">
(function () {
    const all = document.getElementById('bulk-all');
    const boxes = document.querySelectorAll('.bulk-cb');
    const count = document.getElementById('bulk-count');
    function updateCount() {
        const n = document.querySelectorAll('.bulk-cb:checked').length;
        if (count) count.textContent = n ? n + ' seçili' : '';
    }
    if (all) {
        all.addEventListener('change', function () {
            boxes.forEach(function (b) { b.checked = all.checked; });
            updateCount();
        });
    }
    boxes.forEach(function (b) { b.addEventListener('change', updateCount); });
    updateCount();
})();
</script>
