<?php

declare(strict_types=1);

/** @var list<array<string, mixed>> $posts */
/** @var int $total */
/** @var int $page */
/** @var int $perPage */

$totalPages = max(1, (int) ceil($total / $perPage));
$pageUrl = static fn (int $n): string => $n <= 1 ? url('/') : url('/sayfa/' . $n);
$lead = $posts[0] ?? null;
$rest = array_slice($posts, 1);
?>
<section class="hero mag-hero">
    <p class="eyebrow">Günün seçkisi</p>
    <h1><?= e(setting('site_title', 'Tamio')) ?></h1>
    <p class="hero-text"><?= e(setting('site_description', setting('tagline', ''))) ?></p>
</section>

<?php if ($lead === null): ?>
    <div class="empty-state">
        <h2>Henüz yazı yok</h2>
        <p>İlk yazınızı yönetim panelinden ekleyebilirsiniz.</p>
        <a class="btn" href="<?= e(url('/admin/posts/new')) ?>">Yeni yazı ekle</a>
    </div>
<?php else: ?>
    <article class="mag-lead">
        <?php if (!empty($lead['featured_image'])): ?>
            <a class="mag-lead-media" href="<?= e(url('/' . $lead['slug'])) ?>" tabindex="-1" aria-hidden="true">
                <img src="<?= e(image_url((string) $lead['featured_image'])) ?>" alt="" decoding="async">
            </a>
        <?php endif; ?>
        <div class="mag-lead-body">
            <?php if (!empty($lead['category_slug'])): ?>
                <a class="badge" href="<?= e(url('/kategori/' . $lead['category_slug'])) ?>"><?= e($lead['category_name']) ?></a>
            <?php endif; ?>
            <h2><a href="<?= e(url('/' . $lead['slug'])) ?>"><?= e($lead['title']) ?></a></h2>
            <p class="mag-lead-excerpt"><?= e($lead['excerpt'] !== '' ? $lead['excerpt'] : excerpt_text((string) $lead['content'], 220)) ?></p>
            <div class="post-meta">
                <time datetime="<?= e(iso_date((string) ($lead['published_at'] ?? $lead['created_at']))) ?>"><?= e(format_date((string) ($lead['published_at'] ?? $lead['created_at']))) ?></time>
                <span aria-hidden="true">·</span>
                <span><?= reading_time((string) $lead['content']) ?> dk okuma</span>
            </div>
            <a class="mag-readmore" href="<?= e(url('/' . $lead['slug'])) ?>">Yazıyı oku →</a>
        </div>
    </article>

    <?php if ($rest !== []): ?>
        <section aria-label="Diğer yazılar">
            <h2 class="mag-section-title">Diğer yazılar</h2>
            <div class="mag-grid">
                <?php foreach ($rest as $index => $post): ?>
                    <article class="mag-card">
                        <?php if (!empty($post['featured_image'])): ?>
                            <a class="mag-card-media" href="<?= e(url('/' . $post['slug'])) ?>" tabindex="-1" aria-hidden="true">
                                <img src="<?= e(image_url((string) $post['featured_image'])) ?>" alt="" loading="lazy" decoding="async">
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($post['category_slug'])): ?>
                            <a class="badge" href="<?= e(url('/kategori/' . $post['category_slug'])) ?>"><?= e($post['category_name']) ?></a>
                        <?php endif; ?>
                        <h3><a href="<?= e(url('/' . $post['slug'])) ?>"><?= e($post['title']) ?></a></h3>
                        <p><?= e($post['excerpt'] !== '' ? $post['excerpt'] : excerpt_text((string) $post['content'], 150)) ?></p>
                        <div class="post-meta">
                            <time datetime="<?= e(iso_date((string) ($post['published_at'] ?? $post['created_at']))) ?>"><?= e(format_date((string) ($post['published_at'] ?? $post['created_at']))) ?></time>
                            <span aria-hidden="true">·</span>
                            <span><?= reading_time((string) $post['content']) ?> dk okuma</span>
                        </div>
                    </article>

                    <?php if ($index === 0): ?>
                        <?php $infeedAd = ad_slot('home_infeed'); ?>
                        <?php if ($infeedAd !== ''): ?>
                            <div class="grid-ad"><?= $infeedAd ?></div>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php require __DIR__ . '/_pagination.php'; ?>
<?php endif; ?>
