<?php

declare(strict_types=1);

/** @var array{posts:int, pages:int, drafts:int, published:int} $counts */
/** @var array{total:int, today:int, topPosts:list<array<string,mixed>>} $analytics */
/** @var list<array<string, mixed>> $latest */
/** @var int $categoryCount */
?>
<?php $counts = $counts ?? ['posts' => 0, 'pages' => 0, 'drafts' => 0, 'published' => 0]; $latest = $latest ?? []; $categoryCount = $categoryCount ?? 0; $analytics = $analytics ?? ['total' => 0, 'today' => 0, 'topPosts' => []]; ?>
<div class="stat-grid">
    <a class="stat-card" href="<?= e(url('/admin/posts')) ?>">
        <span class="stat-value"><?= (int) $counts['posts'] ?></span>
        <span class="stat-label">Yazı</span>
    </a>
    <a class="stat-card" href="<?= e(url('/admin/pages')) ?>">
        <span class="stat-value"><?= (int) $counts['pages'] ?></span>
        <span class="stat-label">Sayfa</span>
    </a>
    <a class="stat-card" href="<?= e(url('/admin/posts?durum=published')) ?>">
        <span class="stat-value"><?= (int) $counts['published'] ?></span>
        <span class="stat-label">Yayında</span>
    </a>
    <a class="stat-card" href="<?= e(url('/admin/posts?durum=draft')) ?>">
        <span class="stat-value"><?= (int) $counts['drafts'] ?></span>
        <span class="stat-label">Taslak</span>
    </a>
    <a class="stat-card" href="<?= e(url('/admin/kategoriler')) ?>">
        <span class="stat-value"><?= (int) $categoryCount ?></span>
        <span class="stat-label">Kategori</span>
    </a>
</div>

<div class="panel">
    <div class="panel-head"><h2>Ziyaretler</h2></div>
    <div class="stat-grid">
        <div class="stat-card"><span class="stat-value"><?= (int) $analytics['total'] ?></span><span class="stat-label">Toplam</span></div>
        <div class="stat-card"><span class="stat-value"><?= (int) $analytics['today'] ?></span><span class="stat-label">Bugün</span></div>
    </div>
    <?php if (!empty($analytics['topPosts'])): ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Yazı</th><th>Görüntülenme</th></tr></thead>
                <tbody>
                <?php foreach ($analytics['topPosts'] as $tp): ?>
                    <tr><td><a href="<?= e(url('/admin/posts/' . $tp['id'] . '/edit')) ?>"><?= e($tp['title']) ?></a></td><td><?= (int) $tp['views'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if ((int) $counts['posts'] === 0): ?>
<div class="panel">
    <div class="panel-head"><h2>Başlarken</h2></div>
    <p class="muted">İlk yazınızı oluşturun, kategoriler ekleyin ve site ayarlarını güncelleyin.</p>
    <div class="quick-actions">
        <a class="btn btn-primary" href="<?= e(url('/admin/posts/new')) ?>">İlk yazıyı oluştur</a>
        <a class="btn" href="<?= e(url('/admin/kategoriler')) ?>">Kategori ekle</a>
        <a class="btn" href="<?= e(url('/admin/ayarlar')) ?>">Site ayarları</a>
    </div>
</div>
<?php endif; ?>
<div class="panel">
    <div class="panel-head">
        <h2>Hızlı işlemler</h2>
    </div>
    <div class="quick-actions">
        <a class="btn btn-primary" href="<?= e(url('/admin/posts/new')) ?>">Yeni yazı</a>
        <a class="btn" href="<?= e(url('/admin/pages/new')) ?>">Yeni sayfa</a>
        <a class="btn" href="<?= e(url('/admin/reklamlar')) ?>">Reklam alanları</a>
        <a class="btn" href="<?= e(url('/admin/ayarlar')) ?>">Site ayarları</a>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Son yazılar</h2>
        <a class="link-more" href="<?= e(url('/admin/posts')) ?>">Tümünü gör →</a>
    </div>
    <?php if ($latest === []): ?>
        <p class="muted">Henüz yazı yok.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Başlık</th>
                    <th>Durum</th>
                    <th>Kategori</th>
                    <th>Tarih</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($latest as $post): ?>
                    <tr>
                        <td><a href="<?= e(url('/admin/posts/' . $post['id'] . '/edit')) ?>"><?= e($post['title']) ?></a></td>
                        <td><span class="status status-<?= e($post['status']) ?>"><?= $post['status'] === 'published' ? 'Yayında' : 'Taslak' ?></span></td>
                        <td><?= e($post['category_name'] ?? '—') ?></td>
                        <td><?= e(format_date((string) ($post['published_at'] ?? $post['updated_at']), true)) ?></td>
                        <td><a class="table-action" href="<?= e(url('/admin/posts/' . $post['id'] . '/edit')) ?>">Düzenle</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
