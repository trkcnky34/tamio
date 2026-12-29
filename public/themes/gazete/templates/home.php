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
<?php require dirname(__DIR__, 4) . '/views/site/_headline.php'; ?>
<?php $lead = $posts[0] ?? null; $rest = array_slice($posts, 1); ?>
<?php if ($lead === null && empty($headline)): ?>
    <div class="empty-state">
        <h2>Henüz yazı yok</h2>
        <p>İlk yazınızı yönetim panelinden ekleyebilirsiniz.</p>
        <a class="btn" href="<?= e(url('/admin/posts/new')) ?>">Yeni yazı ekle</a>
    </div>
<?php else: ?>
    <?php if ($lead !== null): ?>
    <article class="gazete-lead">
        <div class="gazete-lead-body">
            <?php if (!empty($lead['category_slug'])): ?>
                <a class="badge" href="<?= e(url('/kategori/' . $lead['category_slug'])) ?>"><?= e($lead['category_name']) ?></a>
            <?php endif; ?>
            <h1><a href="<?= e(url('/' . $lead['slug'])) ?>"><?= e($lead['title']) ?></a></h1>
            <p class="gazete-lead-lead"><?= e($lead['excerpt'] !== '' ? $lead['excerpt'] : excerpt_text((string) $lead['content'], 240)) ?></p>
            <div class="gazete-meta">
                <time datetime="<?= e(iso_date((string) ($lead['published_at'] ?? $lead['created_at']))) ?>"><?= e(format_date((string) ($lead['published_at'] ?? $lead['created_at']))) ?></time>
                <span aria-hidden="true">·</span>
                <span><?= reading_time((string) $lead['content']) ?> dk okuma</span>
                <span aria-hidden="true">·</span>
                <a href="<?= e(url('/' . $lead['slug'])) ?>">Devamı iç sayfada</a>
            </div>
        </div>
        <?php if (!empty($lead['featured_image'])): ?>
            <figure class="gazete-lead-media">
                <a href="<?= e(url('/' . $lead['slug'])) ?>" tabindex="-1" aria-hidden="true">
                    <img src="<?= e(image_url((string) $lead['featured_image'])) ?>" alt="" decoding="async">
                </a>
            </figure>
        <?php endif; ?>
    </article>
    <?php endif; ?>

    <?php if ($rest !== []): ?>
        <h2 class="gazete-section-title"><span>Diğer yazılar</span><span>Sayfa <?= (int) $page ?></span></h2>
        <div class="gazete-columns">
            <?php foreach ($rest as $index => $post): ?>
                <article class="gazete-story">
                    <?php if (!empty($post['category_slug'])): ?>
                        <a class="gazete-story-kicker" href="<?= e(url('/kategori/' . $post['category_slug'])) ?>"><?= e($post['category_name']) ?></a>
                    <?php endif; ?>
                    <h3><a href="<?= e(url('/' . $post['slug'])) ?>"><?= e($post['title']) ?></a></h3>
                    <p><?= e($post['excerpt'] !== '' ? $post['excerpt'] : excerpt_text((string) $post['content'], 130)) ?></p>
                    <div class="post-meta">
                        <time datetime="<?= e(iso_date((string) ($post['published_at'] ?? $post['created_at']))) ?>"><?= e(format_date((string) ($post['published_at'] ?? $post['created_at']))) ?></time>
                        <span aria-hidden="true">·</span>
                        <span><?= reading_time((string) $post['content']) ?> dk okuma</span>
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
    <?php endif; ?>

    <?php require __DIR__ . '/_pagination.php'; ?>
<?php endif; ?>
