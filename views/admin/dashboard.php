<?php

declare(strict_types=1);

/** @var array{posts:int, pages:int, drafts:int, published:int} $counts */
/** @var array{total:int, today:int, topPosts:list<array<string,mixed>>} $analytics */
/** @var list<array<string, mixed>> $latest */
$counts = $counts ?? ['posts' => 0, 'pages' => 0, 'drafts' => 0, 'published' => 0];
$latest = $latest ?? [];
$analytics = $analytics ?? ['total' => 0, 'today' => 0, 'topPosts' => []];
$statCards = [
    ['label' => 'Yazı', 'value' => (int) $counts['posts'], 'href' => '/admin/posts', 'tone' => 'mint', 'icon' => '▤'],
    ['label' => 'Yayında', 'value' => (int) $counts['published'], 'href' => '/admin/posts?durum=published', 'tone' => 'blue', 'icon' => '↗'],
    ['label' => 'Taslak', 'value' => (int) $counts['drafts'], 'href' => '/admin/posts?durum=draft', 'tone' => 'amber', 'icon' => '✎'],
    ['label' => 'Sayfa', 'value' => (int) $counts['pages'], 'href' => '/admin/pages', 'tone' => 'lilac', 'icon' => '▧'],
];
?>
<section class="dashboard-welcome">
    <div class="welcome-copy">
        <span class="section-kicker"><span class="kicker-dot" aria-hidden="true"></span> YAYIN MASASI</span>
        <h2>İçeriğinizin kontrolü sizde.</h2>
        <p>Yayın akışınızı takip edin, taslakları tamamlayın ya da sitenizin sağlığını gözden geçirin.</p>
        <div class="welcome-actions">
            <a class="welcome-secondary" href="<?= e(url('/admin/posts?durum=draft')) ?>">Taslakları gözden geçir <span aria-hidden="true">→</span></a>
        </div>
    </div>
</section>

<section class="dashboard-stats" aria-label="İçerik özeti">
    <?php foreach ($statCards as $stat): ?>
        <a class="dashboard-stat <?= e($stat['tone']) ?>" href="<?= e(url($stat['href'])) ?>">
            <span class="dashboard-stat-top"><span><?= e($stat['label']) ?></span><span class="stat-icon" aria-hidden="true"><?= e($stat['icon']) ?></span></span>
            <strong><?= (int) $stat['value'] ?></strong>
            <span class="stat-foot">Tümünü görüntüle <span aria-hidden="true">↗</span></span>
        </a>
    <?php endforeach; ?>
</section>

<section class="panel dashboard-alerts">
    <h2>Uyarılar ve bekleyenler</h2>
    <ul>
        <li>Zamanlanmış yazı: <?= (int) ($scheduledCount ?? 0) ?></li>
        <li>Onay bekleyen yorum: <?= (int) ($pendingComments ?? 0) ?></li>
        <?php foreach (($warnings ?? []) as $warning): ?>
            <li><?= e($warning) ?></li>
        <?php endforeach; ?>
        <?php if (($scheduledCount ?? 0) === 0 && ($pendingComments ?? 0) === 0 && empty($warnings)): ?>
            <li>Şu an uyarı yok.</li>
        <?php endif; ?>
    </ul>
</section>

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
                    <thead><tr><th>Yazı</th><th>Durum</th><th>Kategori</th><th>Güncelleme</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($latest as $post): ?>
                        <tr>
                            <td><a class="dashboard-post-title" href="<?= e(url('/admin/posts/' . $post['id'] . '/edit')) ?>"><?= e($post['title']) ?></a></td>
                            <td><span class="status status-<?= e($post['status']) ?>"><?= $post['status'] === 'published' ? 'Yayında' : 'Taslak' ?></span></td>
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

    <aside class="dashboard-rail">
        <section class="panel traffic-panel">
            <div class="panel-head"><div><span class="section-kicker">OKUNMA</span><h2>Ziyaretler</h2></div><span class="traffic-icon" aria-hidden="true">⌁</span></div>
            <div class="traffic-total"><?= number_format((int) $analytics['total']) ?><span>Toplam görüntülenme</span></div>
            <div class="traffic-today"><span class="traffic-today-dot" aria-hidden="true"></span><strong><?= number_format((int) $analytics['today']) ?></strong> bugün</div>
            <?php if (!empty($analytics['topPosts'])): ?>
                <div class="top-content-list"><span class="mini-label">ÇOK OKUNANLAR</span>
                    <?php foreach (array_slice($analytics['topPosts'], 0, 3) as $index => $tp): ?>
                        <a class="top-content-item" href="<?= e(url('/admin/posts/' . $tp['id'] . '/edit')) ?>"><span class="top-content-rank"><?= (int) $index + 1 ?></span><span class="top-content-title"><?= e($tp['title']) ?></span><strong><?= number_format((int) $tp['views']) ?></strong></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
        <section class="panel dashboard-tools">
            <div class="panel-head"><div><span class="section-kicker">SIRADAKİ ADIM</span><h2>Site araçları</h2></div></div>
            <a class="tool-link" href="<?= e(url('/admin/seo')) ?>"><span class="tool-icon tool-seo" aria-hidden="true">↗</span><span><strong>SEO denetimi</strong><small>Arama görünürlüğünü incele</small></span><span class="tool-arrow" aria-hidden="true">→</span></a>
            <a class="tool-link" href="<?= e(url('/admin/saglik/icerik')) ?>"><span class="tool-icon tool-health" aria-hidden="true">✓</span><span><strong>İçerik sağlığı</strong><small>Eksik ve sorunlu içerikleri bul</small></span><span class="tool-arrow" aria-hidden="true">→</span></a>
            <a class="tool-link" href="<?= e(url('/admin/bot')) ?>"><span class="tool-icon tool-bot" aria-hidden="true">✳</span><span><strong>İçerik botu</strong><small>Kaynakları ve üretim akışını yönet</small></span><span class="tool-arrow" aria-hidden="true">→</span></a>
        </section>
    </aside>
</div>
