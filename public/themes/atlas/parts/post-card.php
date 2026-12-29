<?php

declare(strict_types=1);

/**
 * Yazı kartı parçası.
 * theme_part('post-card', ['post' => $post, 'featured' => true]) ile çağrılır.
 *
 * @var array<string, mixed> $post
 * @var bool $featured
 */

$featured = $featured ?? false;
$image = (string) ($post['featured_image'] ?? '');
$excerpt = (string) ($post['excerpt'] ?? '');
if ($excerpt === '') {
    $excerpt = excerpt_text((string) ($post['content'] ?? ''), $featured ? 200 : 140);
}
$published = (string) ($post['published_at'] ?? $post['created_at'] ?? '');
?>
<article class="atlas-card<?= $featured ? ' atlas-card--featured' : '' ?>">
    <?php if ($image !== ''): ?>
        <a class="atlas-card-media" href="<?= e(url('/' . $post['slug'])) ?>" tabindex="-1" aria-hidden="true">
            <img src="<?= e(image_url($image)) ?>" alt="" loading="lazy" decoding="async">
        </a>
    <?php endif; ?>
    <div class="atlas-card-body">
        <?= atlas_category_badge($post) ?>
        <h2 class="atlas-card-title">
            <a href="<?= e(url('/' . $post['slug'])) ?>"><?= e($post['title']) ?></a>
        </h2>
        <p class="atlas-card-excerpt"><?= e($excerpt) ?></p>
        <div class="post-meta">
            <time datetime="<?= e(iso_date($published)) ?>"><?= e(format_date($published)) ?></time>
            <span aria-hidden="true">·</span>
            <span><?= e(atlas_reading_label($post)) ?></span>
        </div>
        <a class="atlas-card-more" href="<?= e(url('/' . $post['slug'])) ?>">Yazıyı oku →</a>
    </div>
</article>
