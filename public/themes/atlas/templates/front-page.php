<?php

declare(strict_types=1);

/** @var list<array<string, mixed>> $posts */
/** @var int $total */
/** @var int $page */
/** @var int $perPage */

$totalPages = max(1, (int) ceil($total / $perPage));
$pageUrl = static fn (int $n): string => $n <= 1 ? url('/') : url('/sayfa/' . $n);
?>
<h1 class="sr-only">Son yazılar</h1>
<?php require ROOT_PATH . '/views/site/_headline.php'; ?>

<section aria-label="Yazılar">
    <?php if ($posts === []): ?>
        <?php if (empty($headline)): ?>
            <div class="empty-state">
                <h2>Henüz yazı yok</h2>
                <p>İlk yazınızı yönetim panelinden ekleyebilirsiniz.</p>
                <a class="btn" href="<?= e(url('/admin/posts/new')) ?>">Yeni yazı ekle</a>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="atlas-section-head">
            <h2 class="atlas-section-title">Son yazılar</h2>
            <a href="<?= e(url('/ara')) ?>">Tümünü ara</a>
        </div>
        <div class="atlas-grid">
            <?php foreach ($posts as $index => $post): ?>
                <?php theme_part('post-card', ['post' => $post, 'featured' => $index === 0]); ?>
                <?php if ($index === 1): ?>
                    <?php $infeedAd = ad_slot('home_infeed'); ?>
                    <?php if ($infeedAd !== ''): ?>
                        <div class="grid-ad"><?= $infeedAd ?></div>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php require __DIR__ . '/_pagination.php'; ?>
    <?php endif; ?>
</section>
