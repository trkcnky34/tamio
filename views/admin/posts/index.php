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
$statusBadge = static function (array $post) use ($status): array {
    if ($status === 'trash') {
        return ['trash', 'Çöp'];
    }
    $raw = (string) ($post['status'] ?? 'draft');
    if ($raw === 'published') {
        $ts = !empty($post['published_at']) ? strtotime((string) $post['published_at']) : false;
        if ($ts !== false && $ts > time()) {
            return ['pending', 'Zamanlanmış'];
        }
        return ['published', 'Yayında'];
    }
    if ($raw === 'pending') {
        return ['pending', 'Onay bekliyor'];
    }
    return ['draft', 'Taslak'];
};
?>
<div class="page-actions">
    <div class="tabs">
        <a class="tab<?= $status === null ? ' active' : '' ?>" href="<?= e(url($basePath . $categoryQuery)) ?>"<?= $status === null ? ' aria-current="page"' : '' ?>>Tümü</a>
        <a class="tab<?= $status === 'published' ? ' active' : '' ?>" href="<?= e(url($basePath . '?durum=published' . $categorySuffix)) ?>"<?= $status === 'published' ? ' aria-current="page"' : '' ?>>Yayında</a>
        <a class="tab<?= $status === 'draft' ? ' active' : '' ?>" href="<?= e(url($basePath . '?durum=draft' . $categorySuffix)) ?>"<?= $status === 'draft' ? ' aria-current="page"' : '' ?>>Taslak</a>
        <a class="tab<?= $status === 'pending' ? ' active' : '' ?>" href="<?= e(url($basePath . '?durum=pending' . $categorySuffix)) ?>"<?= $status === 'pending' ? ' aria-current="page"' : '' ?>>Onay bekliyor</a>
        <a class="tab<?= $status === 'scheduled' ? ' active' : '' ?>" href="<?= e(url($basePath . '?durum=scheduled' . $categorySuffix)) ?>"<?= $status === 'scheduled' ? ' aria-current="page"' : '' ?>>Zamanlanmış</a>
        <a class="tab<?= $status === 'trash' ? ' active' : '' ?>" href="<?= e(url($basePath . '?durum=trash' . $categorySuffix)) ?>"<?= $status === 'trash' ? ' aria-current="page"' : '' ?>>Çöp</a>
    </div>
    <?php if ($type === 'page'): ?>
        <a class="btn btn-primary" href="<?= e(url($basePath . '/new')) ?>">+ Yeni sayfa</a>
    <?php endif; ?>
</div>

<div class="panel">
    <?php if ($posts === []): ?>
        <p class="muted">Henüz kayıt yok. “Yeni <?= e(mb_strtolower($labelSingular, 'UTF-8')) ?>” ile başlayın.</p>
    <?php else: ?>
        <?php if ($status !== 'trash'): ?>
        <form method="post" action="<?= e(url($basePath . '/bulk')) ?>" id="bulk-form" class="bulk-bar">
            <?= csrf_field() ?>
            <select name="bulk_action" aria-label="Toplu işlem">
                <option value="">Toplu işlem…</option>
                <option value="trash">Çöpe taşı</option>
            </select>
            <button type="submit" class="btn">Uygula</button>
            <span id="bulk-count" class="muted"></span>
        </form>
        <?php endif; ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <?php if ($status !== 'trash'): ?><th><input type="checkbox" id="bulk-all" aria-label="Tümünü seç"></th><?php endif; ?>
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
                    <?php [$badgeClass, $badgeLabel] = $statusBadge($post); ?>
                    <tr>
                        <?php if ($status !== 'trash'): ?><td><input type="checkbox" class="bulk-cb" name="ids[]" value="<?= (int) $post['id'] ?>" form="bulk-form" aria-label="<?= e($post['title']) ?> seç"></td><?php endif; ?>
                        <td>
                            <a class="strong-link" href="<?= e(url($basePath . '/' . $post['id'] . '/edit')) ?>"><?= e($post['title']) ?></a>
                            <small class="slug">/<?= e($post['slug']) ?></small>
                        </td>
                        <td><span class="status status-<?= e($badgeClass) ?>"><?= e($badgeLabel) ?></span></td>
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
