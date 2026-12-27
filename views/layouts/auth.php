<?php

declare(strict_types=1);

/** @var string $content */

$flashes = flash();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Yönetim Girişi · <?= e(setting('site_title', 'Tamio')) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
</head>
<body class="admin-login-body">
<main class="login-card">
    <div class="login-brand">
        <span class="brand-mark" aria-hidden="true"><?= e(mb_substr(setting('site_title', 'Tamio'), 0, 1, 'UTF-8')) ?></span>
        <div>
            <strong><?= e(setting('site_title', 'Tamio')) ?></strong>
            <small>Yönetim Paneli</small>
        </div>
    </div>
    <?php foreach ($flashes as $item): ?>
        <div class="alert alert-<?= e($item['type']) ?>" role="status"><?= e($item['message']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
</main>
</body>
</html>
