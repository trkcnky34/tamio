<?php

declare(strict_types=1);

/** @var list<array<string, mixed>> $posts */
/** @var int $total */
/** @var int $page */
/** @var int $perPage */

$totalPages = max(1, (int) ceil($total / $perPage));
$pageUrl = static fn (int $n): string => $n <= 1 ? url('/') : url('/sayfa/' . $n);
?>
<section class="hero gece-hero">
    <p class="eyebrow">Gece okumaları</p>
    <h1><?= e(setting('site_title', 'Tamio')) ?></h1>
    <p class="hero-text"><?= e(setting('site_description', setting('tagline', ''))) ?></p>
</section>

<section aria-label="Yazılar">
    <?php if ($posts === []): ?>
        <div class="empty-state">
            <h2>Henüz yazı yok</h2>
            <p>İlk yazınızı yönetim panelinden ekleyebilirsiniz.</p>
            <a class="btn" href="<?= e(url('/admin/posts/new')) ?>">Yeni yazı ekle</a>
        </div>
    <?php else: ?>
        <div class="gece-grid">
            <?php foreach ($posts as $index => $post): ?>
                <article class="post-card<?= $index === 0 ? ' post-card--featured' : '' ?>">
                    <?php if (!empty($post['featured_image'])): ?>
                        <a class="post-card-media" href="<?= e(url('/' . $post['slug'])) ?>" tabindex="-1" aria-hidden="true">
                            <img src="<?= e(image_url((string) $post['featured_image'])) ?>" alt="" loading="lazy" decoding="async">
                        </a>
                    <?php endif; ?>
                    <div class="post-card-body">
                        <?php if (!empty($post['category_slug'])): ?>
                            <a class="badge" href="<?= e(url('/kategori/' . $post['category_slug'])) ?>"><?= e($post['category_name']) ?></a>
                        <?php endif; ?>
                        <h2 class="post-card-title">
                            <a href="<?= e(url('/' . $post['slug'])) ?>"><?= e($post['title']) ?></a>
                        </h2>
                        <p class="post-card-excerpt"><?= e($post['excerpt'] !== '' ? $post['excerpt'] : excerpt_text((string) $post['content'], 150)) ?></p>
                        <div class="post-meta">
                            <time datetime="<?= e(iso_date((string) ($post['published_at'] ?? $post['created_at']))) ?>"><?= e(format_date((string) ($post['published_at'] ?? $post['created_at']))) ?></time>
                            <span aria-hidden="true">·</span>
                            <span><?= reading_time((string) $post['content']) ?> dk okuma</span>
                        </div>
                    </div>
                </article>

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
