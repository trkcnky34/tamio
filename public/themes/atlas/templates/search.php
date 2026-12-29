<?php

declare(strict_types=1);

/** @var string $query */
/** @var list<array<string, mixed>> $results */
?>
<header class="archive-header">
    <h1>Arama</h1>
    <form class="search-form" action="<?= e(url('/ara')) ?>" method="get" role="search">
        <div class="search-row">
            <label class="sr-only" for="search-page-q">Sitede ara</label>
            <input id="search-page-q" type="search" name="q" maxlength="100" placeholder="Sitede ara…" value="<?= e($query) ?>">
            <button type="submit" class="btn">Ara</button>
        </div>
    </form>
</header>

<?php if ($query === ''): ?>
    <div class="empty-state">
        <h2>Aramak istediğiniz kelimeyi yazın</h2>
        <p>En az iki karakter yeterli.</p>
    </div>
<?php elseif ($results === []): ?>
    <div class="empty-state">
        <h2>Sonuç bulunamadı</h2>
        <p>“<?= e($query) ?>” için uygun yazı yok. Farklı bir kelime deneyin.</p>
    </div>
<?php else: ?>
    <p class="archive-count"><?= count($results) ?> sonuç bulundu</p>
    <div class="search-results">
        <?php foreach ($results as $item): ?>
            <article class="search-result">
                <?php if (!empty($item['category_slug'])): ?>
                    <a class="badge" href="<?= e(url('/kategori/' . $item['category_slug'])) ?>"><?= e($item['category_name']) ?></a>
                <?php endif; ?>
                <h2><a href="<?= e(url('/' . $item['slug'])) ?>"><?= e($item['title']) ?></a></h2>
                <p><?= e($item['excerpt'] !== '' ? $item['excerpt'] : excerpt_text((string) $item['content'], 160)) ?></p>
                <time datetime="<?= e(iso_date((string) ($item['published_at'] ?? $item['created_at']))) ?>"><?= e(format_date((string) ($item['published_at'] ?? $item['created_at']))) ?></time>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
