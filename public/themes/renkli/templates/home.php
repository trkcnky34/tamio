<?php

declare(strict_types=1);

/** @var list<array<string, mixed>> $posts */
/** @var int $total */
/** @var int $page */
/** @var int $perPage */

$totalPages = max(1, (int) ceil($total / $perPage));
$pageUrl = static fn (int $n): string => $n <= 1 ? url('/') : url('/sayfa/' . $n);
?>
<section class="hero renkli-hero">
    <p class="eyebrow">Yeni sayı</p>
    <h1><?= e(setting('site_title', 'Tamio')) ?></h1>
    <p class="hero-text"><?= e(setting('site_description', setting('tagline', ''))) ?></p>
    <div class="renkli-chips">
        <?php foreach (array_slice(\App\Models\Category::all(), 0, 5) as $navCategory): ?>
            <a class="renkli-chip" href="<?= e(url('/kategori/' . $navCategory['slug'])) ?>"><?= e($navCategory['name']) ?></a>
        <?php endforeach; ?>
        <a class="renkli-chip" href="<?= e(url('/ara')) ?>">Ara</a>
    </div>
</section>

<section aria-label="Yazılar">
    <?php if ($posts === []): ?>
        <div class="empty-state">
            <h2>Henüz yazı yok</h2>
            <p>İlk yazınızı yönetim panelinden ekleyebilirsiniz.</p>
            <a class="btn" href="<?= e(url('/admin/posts/new')) ?>">Yeni yazı ekle</a>
        </div>
    <?php else: ?>
        <div class="renkli-grid">
            <?php foreach ($posts as $index => $post): ?>
                <article class="renkli-card<?= $index === 0 ? ' renkli-card--lead' : '' ?>">
                    <?php if (!empty($post['featured_image'])): ?>
                        <a class="renkli-card-media" href="<?= e(url('/' . $post['slug'])) ?>" tabindex="-1" aria-hidden="true">
                            <img src="<?= e(image_url((string) $post['featured_image'])) ?>" alt="" loading="lazy" decoding="async">
                        </a>
                    <?php endif; ?>
                    <div class="renkli-card-body">
                        <?php if (!empty($post['category_slug'])): ?>
                            <a class="badge" href="<?= e(url('/kategori/' . $post['category_slug'])) ?>"><?= e($post['category_name']) ?></a>
                        <?php endif; ?>
                        <h2><a href="<?= e(url('/' . $post['slug'])) ?>"><?= e($post['title']) ?></a></h2>
                        <p><?= e($post['excerpt'] !== '' ? $post['excerpt'] : excerpt_text((string) $post['content'], $index === 0 ? 200 : 140)) ?></p>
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
