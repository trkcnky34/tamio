<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $headline */
// Manşet gösterildiğinde aynı yazıyı listeden çıkarır; çağıran şablon güncel $posts değerini kullanır.
if (empty($headline)) {
    return;
}
if (isset($posts) && is_array($posts)) {
    $headlineId = (int) $headline['id'];
    $posts = array_values(array_filter(
        $posts,
        static fn (array $post): bool => (int) $post['id'] !== $headlineId
    ));
}
?>
<article class="headline-story">
    <?php if (!empty($headline['featured_image'])): ?>
        <a class="headline-media" href="<?= e(url('/' . $headline['slug'])) ?>" tabindex="-1" aria-hidden="true">
            <img src="<?= e(image_url((string) $headline['featured_image'])) ?>" alt="" decoding="async">
        </a>
    <?php endif; ?>
    <div class="headline-body">
        <span class="headline-kicker">Manşet</span>
        <?php if (!empty($headline['category_slug'])): ?>
            <a class="badge" href="<?= e(url('/kategori/' . $headline['category_slug'])) ?>"><?= e($headline['category_name']) ?></a>
        <?php endif; ?>
        <h2 class="headline-title"><a href="<?= e(url('/' . $headline['slug'])) ?>"><?= e($headline['title']) ?></a></h2>
        <p><?= e($headline['excerpt'] !== '' ? $headline['excerpt'] : excerpt_text((string) $headline['content'], 200)) ?></p>
        <div class="post-meta">
            <time datetime="<?= e(iso_date((string) ($headline['published_at'] ?? $headline['created_at']))) ?>"><?= e(format_date((string) ($headline['published_at'] ?? $headline['created_at']))) ?></time>
            <span aria-hidden="true">·</span>
            <span><?= reading_time((string) $headline['content']) ?> dk okuma</span>
        </div>
    </div>
</article>
