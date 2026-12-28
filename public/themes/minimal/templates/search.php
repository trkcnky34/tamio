<?php

declare(strict_types=1);

/** @var string $query */
/** @var list<array<string, mixed>> $results */

$highlight = static function (string $text) use ($query): string {
    $safe = e($text);
    if ($query === '') {
        return $safe;
    }
    return str_ireplace(e($query), '<mark>' . e($query) . '</mark>', $safe);
};
?>
<header class="archive-header">
    <h1>Arama</h1>
    <form class="search-form" action="<?= e(url('/ara')) ?>" method="get" role="search">
        <label for="arama-q">Sitede ara</label>
        <div class="search-row">
            <input id="arama-q" type="search" name="q" maxlength="100" value="<?= e($query) ?>" placeholder="Konu, kelime veya başlık…">
            <button type="submit" class="btn">Ara</button>
        </div>
    </form>
</header>

<?php if ($query === ''): ?>
    <p class="muted">Aramak için en az 2 karakter yazın.</p>
<?php elseif ($results === []): ?>
    <div class="empty-state">
        <h2>Sonuç bulunamadı</h2>
        <p>“<?= e($query) ?>” için yazı bulunamadı. Farklı bir kelime deneyin.</p>
    </div>
<?php else: ?>
    <p class="muted">“<?= e($query) ?>” için <?= count($results) ?> sonuç bulundu.</p>
    <div class="search-results">
        <?php foreach ($results as $post): ?>
            <article class="search-result">
                <?php if (!empty($post['category_slug'])): ?>
                    <a class="badge" href="<?= e(url('/kategori/' . $post['category_slug'])) ?>"><?= e($post['category_name']) ?></a>
                <?php endif; ?>
                <h2><a href="<?= e(url('/' . $post['slug'])) ?>"><?= $highlight($post['title']) ?></a></h2>
                <p><?= $highlight(excerpt_text((string) $post['content'], 180)) ?></p>
                <time datetime="<?= e(iso_date((string) ($post['published_at'] ?? $post['created_at']))) ?>"><?= e(format_date((string) ($post['published_at'] ?? $post['created_at']))) ?></time>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
