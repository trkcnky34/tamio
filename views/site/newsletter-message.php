<?php

declare(strict_types=1);

/** @var string $heading */
/** @var string $message */
?>
<section class="page newsletter-message">
    <h1><?= e($heading) ?></h1>
    <p><?= e($message) ?></p>
    <p><a href="<?= e(url('/')) ?>">Ana sayfaya dön</a> · <a href="<?= e(url('/bulten')) ?>">Bülten sayfası</a></p>
</section>
