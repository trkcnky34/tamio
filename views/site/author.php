<?php

declare(strict_types=1);

/** @var array<string, mixed> $author */
/** @var list<array<string, mixed>> $posts */
/** @var int $total */
/** @var int $page */
/** @var int $perPage */

use App\Core\Security;

$displayName = trim((string) ($author['display_name'] ?? ''));
$name = $displayName !== '' ? $displayName : (string) $author['username'];
$bio = trim((string) ($author['bio'] ?? ''));
$avatar = trim((string) ($author['avatar'] ?? ''));
$decodedAvatar = rawurldecode($avatar);
$avatarSafe = $avatar !== '' && (
    (str_starts_with($avatar, '/uploads/') && !str_contains($decodedAvatar, '..') && !str_contains($decodedAvatar, '\\') && !str_contains($decodedAvatar, "\0"))
    || Security::isSafeUrl($avatar, ['http', 'https'])
);
$socialLinks = App\Models\User::socialLinks($author);
$socialLabels = [
    'website' => 'Web sitesi',
    'x' => 'X',
    'github' => 'GitHub',
    'linkedin' => 'LinkedIn',
    'instagram' => 'Instagram',
    'youtube' => 'YouTube',
];
$totalPages = max(1, (int) ceil($total / $perPage));
$pageUrl = static fn (int $n): string => url('/yazar/' . rawurlencode((string) $author['username']) . ($n <= 1 ? '' : '/sayfa/' . $n));
?>
<nav class="breadcrumbs" aria-label="Sayfa yolu">
    <a href="<?= e(url('/')) ?>">Ana Sayfa</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page"><?= e($name) ?></span>
</nav>

<header class="archive-header author-header">
    <?php if ($avatarSafe): ?>
        <img class="author-avatar" src="<?= e(image_url($avatar)) ?>" alt="" width="72" height="72" loading="lazy" decoding="async">
    <?php endif; ?>
    <div>
        <h1><?= e($name) ?></h1>
        <?php if ($bio !== ''): ?>
            <p class="author-bio"><?= e($bio) ?></p>
        <?php endif; ?>
        <?php if ($socialLinks !== []): ?>
            <ul class="author-links">
                <?php foreach ($socialLinks as $platform => $link): ?>
                    <?php if (!Security::isSafeUrl($link, ['http', 'https'])) { continue; } ?>
                    <li>
                        <a href="<?= e($link) ?>" rel="me noopener noreferrer" target="_blank"><?= e($socialLabels[$platform] ?? $platform) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <p class="archive-count"><?= (int) $total ?> yazı</p>
    </div>
</header>

<?php if ($posts === []): ?>
    <div class="empty-state">
        <h2>Bu yazarın henüz yayımlanmış yazısı yok</h2>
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
    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Sayfalar">
            <?php if ($page > 1): ?>
                <a href="<?= e($pageUrl($page - 1)) ?>" rel="prev">Önceki</a>
            <?php endif; ?>
            <span aria-current="page">Sayfa <?= (int) $page ?> / <?= (int) $totalPages ?></span>
            <?php if ($page < $totalPages): ?>
                <a href="<?= e($pageUrl($page + 1)) ?>" rel="next">Sonraki</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
