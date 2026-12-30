<?php

declare(strict_types=1);

/** @var array{slug:string, name:string, singular:string} $contentType */
/** @var list<array<string, mixed>> $posts */
/** @var int $total */
/** @var int $page */
/** @var int $perPage */

$totalPages = max(1, (int) ceil($total / $perPage));
$pageUrl = static fn (int $n): string => url('/tur/' . $contentType['slug'] . ($n <= 1 ? '' : '/sayfa/' . $n));
?>
<nav class="breadcrumbs" aria-label="Sayfa yolu">
    <a href="<?= e(url('/')) ?>">Ana Sayfa</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page"><?= e($contentType['name']) ?></span>
</nav>

<header class="archive-header">
    <h1><?= e($contentType['name']) ?></h1>
    <p class="archive-count"><?= (int) $total ?> kayıt</p>
</header>

<?php if ($posts === []): ?>
    <div class="empty-state">
        <h2>Bu bölümde henüz kayıt yok</h2>
        <p>Yakında yeni içerikler burada olacak.</p>
    </div>
<?php else: ?>
    <div class="post-grid">
        <?php foreach ($posts as $post): ?>
            <article class="post-card">
                <div class="post-card-body">
                    <h2 class="post-card-title">
                        <a href="<?= e(url('/' . $post['slug'])) ?>"><?= e($post['title']) ?></a>
                    </h2>
                    <p class="post-card-excerpt"><?= e($post['excerpt'] !== '' ? $post['excerpt'] : excerpt_text((string) $post['content'], 150)) ?></p>
                    <div class="post-meta">
                        <time datetime="<?= e(iso_date((string) ($post['published_at'] ?? $post['created_at']))) ?>"><?= e(format_date((string) ($post['published_at'] ?? $post['created_at']))) ?></time>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php require __DIR__ . '/_pagination.php'; ?>
<?php endif; ?>
