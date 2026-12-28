<?php
declare(strict_types=1);

/** @var array<string, mixed> $tag */
/** @var list<array<string, mixed>> $posts */
?>
<nav class="breadcrumbs" aria-label="Sayfa yolu">
    <a href="<?= e(url('/')) ?>">Ana Sayfa</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page">Etiket: <?= e($tag['name']) ?></span>
</nav>

<header class="archive-header">
    <h1>“<?= e($tag['name']) ?>” etiketli yazılar</h1>
    <p class="archive-count"><?= count($posts) ?> yazı</p>
</header>

<?php if ($posts === []): ?>
    <div class="empty-state">
        <h2>Bu etikete ait yazı yok</h2>
        <p>Diğer konulara göz atmak için aramayı kullanabilirsiniz.</p>
        <a class="btn btn-ghost" href="<?= e(url('/ara')) ?>">Sitede ara</a>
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
                    <p class="post-card-excerpt"><?= e(excerpt_text((string) $post['content'], 140)) ?></p>
                    <div class="post-meta">
                        <time datetime="<?= e(iso_date((string) ($post['published_at'] ?? $post['created_at']))) ?>"><?= e(format_date((string) ($post['published_at'] ?? $post['created_at']))) ?></time>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>