<?php

declare(strict_types=1);

/** @var array<string, mixed> $category */
/** @var list<array<string, mixed>> $posts */
/** @var int $total */
/** @var int $page */
/** @var int $perPage */

$totalPages = max(1, (int) ceil($total / $perPage));
$pageUrl = static fn (int $n): string => url('/kategori/' . $category['slug'] . ($n <= 1 ? '' : '/sayfa/' . $n));
?>
<nav class="breadcrumbs" aria-label="Sayfa yolu">
    <a href="<?= e(url('/')) ?>">Ana Sayfa</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page"><?= e($category['name']) ?></span>
</nav>

<header class="archive-header">
    <h1><?= e($category['name']) ?></h1>
    <?php if ($category['description'] !== ''): ?>
        <p><?= e($category['description']) ?></p>
    <?php endif; ?>
    <p class="archive-count"><?= (int) $total ?> yazı</p>
</header>

<?php if ($posts === []): ?>
    <div class="empty-state">
        <h2>Bu kategoride henüz yazı yok</h2>
        <p>Yakında yeni içerikler burada olacak.</p>
    </div>
<?php else: ?>
    <div class="post-grid">
        <?php foreach ($posts as $post): ?>
            <article class="post-card">
                <?php if (!empty($post['featured_image'])): ?>
                    <a class="post-card-media" href="<?= e(url('/' . $post['slug'])) ?>" tabindex="-1" aria-hidden="true">
                        <img src="<?= e(image_url((string) $post['featured_image'])) ?>" alt="" loading="lazy" decoding="async">
                    </a>
                <?php endif; ?>
                <div class="post-card-body">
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
        <?php endforeach; ?>
    </div>
    <?php require __DIR__ . '/_pagination.php'; ?>
<?php endif; ?>
