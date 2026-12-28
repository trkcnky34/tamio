<?php

declare(strict_types=1);

/** @var list<array<string, mixed>> $posts */
/** @var int $total */
/** @var int $page */
/** @var int $perPage */

$totalPages = max(1, (int) ceil($total / $perPage));
$pageUrl = static fn (int $n): string => $n <= 1 ? url('/') : url('/sayfa/' . $n);
?>
<section class="hero min-hero">
    <p class="eyebrow">Yazılar</p>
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
        <ol class="min-list">
            <?php foreach ($posts as $post): ?>
                <li class="min-item">
                    <article>
                        <div class="min-item-meta">
                            <time datetime="<?= e(iso_date((string) ($post['published_at'] ?? $post['created_at']))) ?>"><?= e(format_date((string) ($post['published_at'] ?? $post['created_at']))) ?></time>
                            <?php if (!empty($post['category_name'])): ?>
                                <span aria-hidden="true">/</span>
                                <a href="<?= e(url('/kategori/' . $post['category_slug'])) ?>"><?= e($post['category_name']) ?></a>
                            <?php endif; ?>
                            <span aria-hidden="true">/</span>
                            <span><?= reading_time((string) $post['content']) ?> dk okuma</span>
                        </div>
                        <h2><a href="<?= e(url('/' . $post['slug'])) ?>"><?= e($post['title']) ?></a></h2>
                        <p><?= e($post['excerpt'] !== '' ? $post['excerpt'] : excerpt_text((string) $post['content'], 170)) ?></p>
                        <a class="min-more" href="<?= e(url('/' . $post['slug'])) ?>">Devamını oku</a>
                    </article>
                </li>
            <?php endforeach; ?>
        </ol>
        <?php require __DIR__ . '/_pagination.php'; ?>
    <?php endif; ?>
</section>
