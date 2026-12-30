<?php

declare(strict_types=1);

use App\Models\ContentType;

/** @var array<string, mixed> $post */
/** @var list<array{key:string, label:string, type:string, options:list<string>, required:bool}> $fields */
/** @var array<string, string> $values */
$fields = $fields ?? [];
$values = $values ?? [];
?>
<nav class="breadcrumbs" aria-label="Sayfa yolu">
    <a href="<?= e(url('/')) ?>">Ana Sayfa</a>
    <span aria-hidden="true">/</span>
    <span aria-current="page"><?= e($post['title']) ?></span>
</nav>

<article class="post page custom-entry">
    <header class="post-header">
        <h1><?= e($post['title']) ?></h1>
        <?php if (!empty($post['excerpt'])): ?>
            <p class="post-lead"><?= e($post['excerpt']) ?></p>
        <?php endif; ?>
    </header>
    <?php if ($fields !== []): ?>
        <dl class="entry-fields">
            <?php foreach ($fields as $field): ?>
                <?php $value = (string) ($values[$field['key']] ?? ''); ?>
                <?php if ($value === '') { continue; } ?>
                <dt><?= e($field['label']) ?></dt>
                <dd><?= ContentType::renderValue($field, $value) ?></dd>
            <?php endforeach; ?>
        </dl>
    <?php endif; ?>
    <?php App\Core\Plugin::doAction('before_content', $post); ?>
    <div class="prose">
        <?php
        $entryBody = (string) $post['content'];
        if (strip_tags($entryBody) === $entryBody) {
            $entryBody = nl2br(e($entryBody), false);
        } else {
            $entryBody = App\Core\Security::sanitizeHtml($entryBody);
        }
        $entryBody = (string) App\Core\Plugin::applyFilters('content', $entryBody, $post);
        echo $entryBody;
        ?>
    </div>
    <?php App\Core\Plugin::doAction('after_content', $post); ?>
</article>
