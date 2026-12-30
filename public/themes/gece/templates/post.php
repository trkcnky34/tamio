<?php

declare(strict_types=1);

/** @var array<string, mixed> $post */
/** @var list<array<string, mixed>> $related */

$published = (string) ($post['published_at'] ?? $post['created_at']);
$inlineAd = ad_slot('article_inline');
$body = (string) $post['content'];
if (strip_tags($body) === $body) {
    $body = nl2br(e($body), false);
} else {
    // İçe aktarım/bot/eski kayıtlar gibi denetimden geçmemiş içeriklere karşı son savunma.
    $body = App\Core\Security::sanitizeHtml($body);
}
if ($inlineAd !== '') {
    $body = inject_after_paragraph($body, $inlineAd, 2);
}
$body = (string) App\Core\Plugin::applyFilters('content', $body, $post);
?>
<nav class="breadcrumbs" aria-label="Sayfa yolu">
    <a href="<?= e(url('/')) ?>">Ana Sayfa</a>
    <?php if (!empty($post['category_slug'])): ?>
        <span aria-hidden="true">/</span>
        <a href="<?= e(url('/kategori/' . $post['category_slug'])) ?>"><?= e($post['category_name']) ?></a>
    <?php endif; ?>
    <span aria-hidden="true">/</span>
    <span aria-current="page"><?= e($post['title']) ?></span>
</nav>

<article class="post" itemscope itemtype="https://schema.org/BlogPosting">
    <header class="post-header">
        <?php if (!empty($post['category_slug'])): ?>
            <a class="badge" href="<?= e(url('/kategori/' . $post['category_slug'])) ?>"><?= e($post['category_name']) ?></a>
        <?php endif; ?>
        <h1 itemprop="headline"><?= e($post['title']) ?></h1>
        <?php if (!empty($post['excerpt'])): ?>
            <p class="post-lead" itemprop="description"><?= e($post['excerpt']) ?></p>
        <?php endif; ?>
        <div class="post-meta">
            <time datetime="<?= e(iso_date($published)) ?>" itemprop="datePublished"><?= e(format_date($published)) ?></time>
            <?php if (!empty($post['author_username'])): ?>
                <span aria-hidden="true">·</span>
                <a class="post-author" rel="author" href="<?= e(url('/yazar/' . rawurlencode((string) $post['author_username']))) ?>"><?= e(trim((string) ($post['author_display_name'] ?? '')) !== '' ? $post['author_display_name'] : $post['author_username']) ?></a>
            <?php endif; ?>
            <span aria-hidden="true">·</span>
            <span><?= reading_time((string) $post['content']) ?> dk okuma</span>
            <span aria-hidden="true">·</span>
            <a href="<?= e(url('/' . $post['slug'] . '.md')) ?>" rel="alternate" type="text/markdown">Markdown sürümü</a>
        </div>
        <div class="reader-tools" data-reader-slug="<?= e($post['slug']) ?>" data-reader-title="<?= e($post['title']) ?>" data-reader-url="<?= e(url('/' . $post['slug'])) ?>">
            <div class="reader-size-group" aria-label="Yazı boyutu">
                <button type="button" class="reader-size" data-size="sm" aria-pressed="false">A-</button>
                <button type="button" class="reader-size" data-size="md" aria-pressed="false">A</button>
                <button type="button" class="reader-size" data-size="lg" aria-pressed="false">A+</button>
            </div>
            <button type="button" class="reader-bookmark" data-slug="<?= e($post['slug']) ?>" data-title="<?= e($post['title']) ?>" data-url="<?= e(url('/' . $post['slug'])) ?>" aria-pressed="false">Okuma listesine ekle</button>
        </div>
    </header>

    <?php if (!empty($post['featured_image'])): ?>
        <figure class="post-featured">
            <img src="<?= e(image_url((string) $post['featured_image'])) ?>" srcset="<?= e(image_srcset((string) $post['featured_image'])) ?>" sizes="(max-width: 768px) 100vw, 768px" alt="<?= e($post['title']) ?>" decoding="async">
        </figure>
    <?php endif; ?>

    <?php App\Core\Plugin::doAction('before_content', $post); ?>
    <div class="prose" itemprop="articleBody">
        <?= $body ?>
    </div>
    <?php App\Core\Plugin::doAction('after_content', $post); ?>
</article>

<?php if (!empty($tags)): ?>
    <section class="post-tags" aria-label="Etiketler">
        <?php foreach ($tags as $tag): ?>
            <a class="tag" href="<?= e(url('/etiket/' . $tag['slug'])) ?>"><?= e($tag['name']) ?></a>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<?php
$shareUrl = url('/' . $post['slug']);
$shareTitle = (string) $post['title'];
?>
<section class="share-buttons" aria-label="Paylaş">
    <h2>Paylaş</h2>
    <a target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?url=<?= urlencode($shareUrl) ?>&text=<?= urlencode($shareTitle) ?>">X</a>
    <a target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($shareUrl) ?>">Facebook</a>
    <a target="_blank" rel="noopener" href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode($shareUrl) ?>">LinkedIn</a>
    <a target="_blank" rel="noopener" href="https://wa.me/?text=<?= urlencode($shareTitle . ' ' . $shareUrl) ?>">WhatsApp</a>
    <a href="mailto:?subject=<?= urlencode($shareTitle) ?>&body=<?= urlencode($shareUrl) ?>">E-posta</a>
</section>

<section class="comments" id="yorumlar" aria-labelledby="yorumlar-baslik">
    <h2 id="yorumlar-baslik">Yorumlar</h2>
    <?php if (empty($comments)): ?>
        <p class="muted">Henüz onaylanmış yorum yok.</p>
    <?php else: ?>
        <?php
        $byParent = [];
        foreach ($comments as $c) {
            $byParent[(string) ($c['parent_id'] ?? '')][] = $c;
        }
        $render = null;
        $render = function (array $c, int $depth) use (&$render, $byParent, $post): void {
            $pid = (string) ($c['parent_id'] ?? '');
            ?>
            <article class="comment" style="margin-left: <?= $depth * 24 ?>px">
                <header>
                    <strong><?= e($c['author_name']) ?></strong>
                    <time datetime="<?= e(iso_date((string) $c['created_at'])) ?>"><?= e(format_date((string) $c['created_at'], true)) ?></time>
                    <?php if (!empty($c['author_url'])): ?>
                        <a href="<?= e($c['author_url']) ?>" rel="nofollow noopener">site</a>
                    <?php endif; ?>
                    <a href="<?= e(url('/' . $post['slug'] . '?yanit=' . (int) $c['id'] . '#yorumlar')) ?>">Yanıtla</a>
                </header>
                <p><?= nl2br(e((string) $c['content']), false) ?></p>
            </article>
            <?php
            foreach ($byParent[(string) $c['id']] ?? [] as $child) {
                $render($child, $depth + 1);
            }
        };
        foreach ($byParent[''] ?? [] as $c) {
            $render($c, 0);
        }
        ?>
    <?php endif; ?>

    <?php $replyTo = isset($_GET['yanit']) ? (int) $_GET['yanit'] : 0; ?>
    <h3><?= $replyTo > 0 ? 'Yanıt yazın' : 'Yorum yazın' ?></h3>
    <?php foreach (flash() as $item): ?>
        <div class="alert alert-<?= e($item['type']) ?>" role="status"><?= e($item['message']) ?></div>
    <?php endforeach; ?>
    <?php $oldComment = $_SESSION['_old_comment'] ?? []; unset($_SESSION['_old_comment']); ?>
    <form method="post" action="<?= e(url('/' . $post['slug'] . '/yorum')) ?>" class="comment-form">
        <?= csrf_field() ?>
        <?php if ($replyTo > 0): ?>
            <input type="hidden" name="parent_id" value="<?= $replyTo ?>">
        <?php endif; ?>
        <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
        <div class="field-row">
            <div class="field">
                <label class="field-label" for="c-name">Adınız <span class="req">*</span></label>
                <input id="c-name" type="text" name="author_name" value="<?= e($oldComment['author_name'] ?? '') ?>" required maxlength="80">
            </div>
            <div class="field">
                <label class="field-label" for="c-email">E-posta</label>
                <input id="c-email" type="email" name="author_email" value="<?= e($oldComment['author_email'] ?? '') ?>" maxlength="150" placeholder="ornek@site.com">
            </div>
        </div>
        <label class="field-label" for="c-url">Web sitesi</label>
        <input id="c-url" type="url" name="author_url" value="<?= e($oldComment['author_url'] ?? '') ?>" maxlength="200" placeholder="https://">
        <label class="field-label" for="c-content">Yorum <span class="req">*</span></label>
        <textarea id="c-content" name="content" rows="5" required maxlength="2000" placeholder="Düşüncelerinizi yazın…"><?= e($oldComment['content'] ?? '') ?></textarea>
        <p class="hint">En fazla 2000 karakter.</p>
        <button type="submit" class="btn btn-primary">Yorumu gönder</button>
    </form>
</section>

<?php if ($related !== []): ?>
    <section class="related" aria-labelledby="ilgili-baslik">
        <h2 id="ilgili-baslik">İlgili yazılar</h2>
        <div class="related-grid">
            <?php foreach ($related as $item): ?>
                <article class="related-card">
                    <h3><a href="<?= e(url('/' . $item['slug'])) ?>"><?= e($item['title']) ?></a></h3>
                    <p><?= e(excerpt_text((string) $item['content'], 110)) ?></p>
                    <time datetime="<?= e(iso_date((string) ($item['published_at'] ?? $item['created_at']))) ?>"><?= e(format_date((string) ($item['published_at'] ?? $item['created_at']))) ?></time>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
