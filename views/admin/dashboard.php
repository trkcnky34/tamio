<?php

declare(strict_types=1);

/** @var array{posts:int, pages:int, drafts:int, published:int} $counts */
/** @var array{total:int, today:int, topPosts:list<array<string,mixed>>} $analytics */
/** @var list<array<string, mixed>> $latest */
/** @var int $scheduledCount */
/** @var int $pendingComments */
/** @var bool $isEditor */
$counts = $counts ?? ['posts' => 0, 'pages' => 0, 'drafts' => 0, 'published' => 0];
$latest = $latest ?? [];
$analytics = $analytics ?? ['total' => 0, 'today' => 0, 'topPosts' => []];
$scheduledCount = (int) ($scheduledCount ?? 0);
$pendingComments = (int) ($pendingComments ?? 0);
$isEditor = !empty($isEditor);

$statCards = [
    ['label' => 'Yazı', 'value' => (int) $counts['posts'], 'href' => '/admin/posts', 'tone' => 'mint', 'icon' => '▤'],
    ['label' => 'Yayında', 'value' => (int) $counts['published'], 'href' => '/admin/posts?durum=published', 'tone' => 'blue', 'icon' => '↗'],
    ['label' => 'Taslak', 'value' => (int) $counts['drafts'], 'href' => '/admin/posts?durum=draft', 'tone' => 'amber', 'icon' => '✎'],
];
if ($isEditor) {
    $statCards[] = ['label' => 'Sayfa', 'value' => (int) $counts['pages'], 'href' => '/admin/pages', 'tone' => 'lilac', 'icon' => '▧'];
}

$statusBadge = static function (array $post): array {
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
<section class="dashboard-stats" aria-label="İçerik özeti">
    <?php foreach ($statCards as $stat): ?>
        <a class="dashboard-stat <?= e($stat['tone']) ?>" href="<?= e(url($stat['href'])) ?>">
            <span class="dashboard-stat-top"><span><?= e($stat['label']) ?></span><span class="stat-icon" aria-hidden="true"><?= e($stat['icon']) ?></span></span>
            <strong><?= (int) $stat['value'] ?></strong>
            <span class="stat-foot">Tümünü görüntüle <span aria-hidden="true">↗</span></span>
        </a>
    <?php endforeach; ?>
</section>

<?php if ($scheduledCount > 0 || ($isEditor && $pendingComments > 0)): ?>
<section class="panel dashboard-alerts" aria-label="Bekleyen işler">
    <?php if ($scheduledCount > 0): ?>
        <a class="alert-pill" href="<?= e(url('/admin/posts?durum=scheduled')) ?>">Zamanlanmış yazı: <strong><?= $scheduledCount ?></strong></a>
    <?php endif; ?>
    <?php if ($isEditor && $pendingComments > 0): ?>
        <a class="alert-pill alert-pill-warn" href="<?= e(url('/admin/yorumlar?durum=pending')) ?>">Onay bekleyen yorum: <strong><?= $pendingComments ?></strong></a>
    <?php endif; ?>
</section>
<?php endif; ?>

<div class="dashboard-columns">
    <section class="panel dashboard-recent">
        <div class="panel-head dashboard-panel-head">
            <div><span class="section-kicker">YAYIN AKIŞI</span><h2>Son yazılar</h2></div>
            <a class="link-more" href="<?= e(url('/admin/posts')) ?>">Tüm yazılar <span aria-hidden="true">→</span></a>
        </div>
        <?php if ($latest === []): ?>
            <div class="dashboard-empty"><span class="empty-icon" aria-hidden="true">✎</span><strong>İlk yazınız için güzel bir gün.</strong><p>Bir fikirle başlayın; düzenleyip istediğiniz zaman yayınlayabilirsiniz.</p><a class="btn btn-primary" href="<?= e(url('/admin/posts/new')) ?>">İlk yazıyı oluştur <span aria-hidden="true">→</span></a></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table dashboard-table">
                    <thead><tr><th>Yazı</th><th>Durum</th><th>Kategori</th><th>Güncelleme</th><th><span class="sr-only">İşlem</span></th></tr></thead>
                    <tbody>
                    <?php foreach ($latest as $post): ?>
                        <?php [$badgeClass, $badgeLabel] = $statusBadge($post); ?>
                        <tr>
                            <td><a class="dashboard-post-title" href="<?= e(url('/admin/posts/' . $post['id'] . '/edit')) ?>"><?= e($post['title']) ?></a></td>
                            <td><span class="status status-<?= e($badgeClass) ?>"><?= e($badgeLabel) ?></span></td>
                            <td class="dashboard-category"><?= e($post['category_name'] ?? '—') ?></td>
                            <td class="dashboard-date"><?= e(format_date((string) ($post['published_at'] ?? $post['updated_at']), true)) ?></td>
                            <td><a class="row-edit" href="<?= e(url('/admin/posts/' . $post['id'] . '/edit')) ?>" aria-label="<?= e($post['title']) ?> yazısını düzenle">→</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <aside class="dashboard-rail" aria-label="Özet paneller">
        <section class="panel traffic-panel">
            <div class="panel-head"><div><span class="section-kicker">OKUNMA</span><h2>Ziyaretler</h2></div><span class="traffic-icon" aria-hidden="true">⌁</span></div>
            <div class="traffic-total"><?= number_format((int) $analytics['total']) ?><span>Toplam görüntülenme</span></div>
            <div class="traffic-today"><span class="traffic-today-dot" aria-hidden="true"></span><strong><?= number_format((int) $analytics['today']) ?></strong> bugün</div>
            <?php if (!empty($analytics['topPosts'])): ?>
                <div class="top-content-list"><span class="mini-label">ÇOK OKUNANLAR</span>
                    <?php foreach (array_slice($analytics['topPosts'], 0, 3) as $index => $tp): ?>
                        <?php $tpHref = $isEditor ? url('/admin/posts/' . $tp['id'] . '/edit') : url('/' . $tp['slug']); ?>
                        <a class="top-content-item" href="<?= e($tpHref) ?>"<?= $isEditor ? '' : ' target="_blank" rel="noopener"' ?>><span class="top-content-rank"><?= (int) $index + 1 ?></span><span class="top-content-title"><?= e($tp['title']) ?></span><strong><?= number_format((int) $tp['views']) ?></strong></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </aside>
</div>
