<?php

declare(strict_types=1);

/** @var array<string, mixed> $page */
?>
<nav class="breadcrumbs" aria-label="Sayfa yolu">
    <a href="<?= e(url('/')) ?>">Ana Sayfa</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page"><?= e($page['title']) ?></span>
</nav>

<article class="post page">
    <header class="post-header">
        <h1><?= e($page['title']) ?></h1>
        <?php if (!empty($page['excerpt'])): ?>
            <p class="post-lead"><?= e($page['excerpt']) ?></p>
        <?php endif; ?>
    </header>
    <?php if (!empty($page['featured_image'])): ?>
        <figure class="post-featured">
            <img src="<?= e(image_url((string) $page['featured_image'])) ?>" alt="<?= e($page['title']) ?>" decoding="async">
        </figure>
    <?php endif; ?>
    <?php App\Core\Plugin::doAction('before_content', $page); ?>
    <div class="prose">
        <?php
        $pageBody = (string) $page['content'];
        if (strip_tags($pageBody) === $pageBody) {
            $pageBody = nl2br(e($pageBody), false);
        } else {
            $pageBody = App\Core\Security::sanitizeHtml($pageBody);
        }
        $pageBody = (string) App\Core\Plugin::applyFilters('content', $pageBody, $page);
        echo $pageBody;
        ?>
    </div>
    <?php App\Core\Plugin::doAction('after_content', $page); ?>
</article>
