<?php

declare(strict_types=1);

/** @var int $page */
/** @var int $totalPages */
/** @var callable(int): string $pageUrl */

if ($totalPages <= 1) {
    return;
}
?>
<nav class="pagination" aria-label="Sayfalar">
    <?php if ($page > 1): ?>
        <a class="page-link" href="<?= e($pageUrl($page - 1)) ?>" rel="prev">← Önceki</a>
    <?php endif; ?>
    <span class="page-info">Sayfa <?= $page ?> / <?= $totalPages ?></span>
    <?php
    $start = max(1, $page - 2);
    $end = min($totalPages, $page + 2);
    for ($i = $start; $i <= $end; $i++):
    ?>
        <?php if ($i === $page): ?>
            <span class="page-link" aria-current="page" style="background:var(--brand);color:#fff;border-color:var(--brand);"><?= $i ?></span>
        <?php else: ?>
            <a class="page-link" href="<?= e($pageUrl($i)) ?>"><?= $i ?></a>
        <?php endif; ?>
    <?php endfor; ?>
    <?php if ($page < $totalPages): ?>
        <a class="page-link" href="<?= e($pageUrl($page + 1)) ?>" rel="next">Sonraki →</a>
    <?php endif; ?>
</nav>
