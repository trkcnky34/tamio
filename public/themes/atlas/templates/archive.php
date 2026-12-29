<?php

declare(strict_types=1);

/**
 * Kategori ve etiket arşivleri için ortak şablon (WordPress hiyerarşisi: archive.php).
 *
 * @var array<string, mixed>|null $category
 * @var array<string, mixed>|null $tag
 * @var list<array<string, mixed>> $posts
 * @var int|null $total
 * @var int|null $page
 * @var int|null $perPage
 */

$category = $category ?? null;
$tag = $tag ?? null;
$isCategory = is_array($category) && !empty($category['slug']);
$title = $isCategory
    ? (string) $category['name']
    : (isset($tag['name']) ? 'Etiket: ' . $tag['name'] : 'Arşiv');
$description = $isCategory ? (string) ($category['description'] ?? '') : '';
$count = isset($total) ? (int) $total : count($posts);
$totalPages = isset($total, $perPage) ? max(1, (int) ceil((int) $total / max(1, (int) $perPage))) : 1;
$page = isset($page) ? (int) $page : 1;
$pageUrl = $isCategory
    ? static fn (int $n): string => url('/kategori/' . $category['slug'] . ($n <= 1 ? '' : '/sayfa/' . $n))
    : static fn (int $n): string => url('/etiket/' . ($tag['slug'] ?? '') . ($n <= 1 ? '' : '/sayfa/' . $n));
?>
<nav class="breadcrumbs" aria-label="Sayfa yolu">
    <a href="<?= e(url('/')) ?>">Ana Sayfa</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page"><?= e($title) ?></span>
</nav>

<header class="archive-header">
    <h1><?= e($title) ?></h1>
    <?php if ($description !== ''): ?>
        <p><?= e($description) ?></p>
    <?php endif; ?>
    <p class="archive-count"><?= $count ?> yazı</p>
</header>

<?php if ($posts === []): ?>
    <div class="empty-state">
        <h2>Burada henüz yazı yok</h2>
        <p>Yakında yeni içerikler burada olacak.</p>
    </div>
<?php else: ?>
    <div class="atlas-grid">
        <?php foreach ($posts as $index => $post): ?>
            <?php theme_part('post-card', ['post' => $post, 'featured' => $index === 0]); ?>
        <?php endforeach; ?>
    </div>
    <?php if ($totalPages > 1): ?>
        <?php require __DIR__ . '/_pagination.php'; ?>
    <?php endif; ?>
<?php endif; ?>
