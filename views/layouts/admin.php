<?php

declare(strict_types=1);

use App\Core\Auth;

/** @var string $content */
/** @var string $pageTitle */

$pageTitle = $pageTitle ?? 'Yönetim';
$current = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/admin', PHP_URL_PATH);
$basePrefix = base_path();
if ($basePrefix !== '' && str_starts_with($current, $basePrefix)) {
    $current = substr($current, strlen($basePrefix));
}
$user = Auth::user();
$flashes = flash();
$isActive = static function (string $prefix) use ($current): string {
    if ($prefix === '/admin') {
        return $current === '/admin' ? ' active' : '';
    }
    return str_starts_with($current, $prefix) ? ' active' : '';
};
$navLink = static function (string $label, string $path, string $icon) use ($isActive): void {
    printf(
        '<a class="nav-item%s" href="%s"><span class="nav-icon" aria-hidden="true">%s</span><span>%s</span></a>',
        $isActive($path),
        e(url($path)),
        $icon,
        e($label)
    );
};
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?= e($pageTitle) ?> · <?= e(setting('site_title', 'Tamio')) ?> Yönetim</title>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
</head>
<body class="admin">
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a class="admin-brand" href="<?= e(url('/admin')) ?>">
            <span class="brand-mark" aria-hidden="true"><?= e(mb_substr(setting('site_title', 'Tamio'), 0, 1, 'UTF-8')) ?></span>
            <span class="brand-copy"><strong><?= e(setting('site_title', 'Tamio')) ?></strong><small>Yayın masası</small></span>
        </a>
        <nav class="admin-nav" aria-label="Yönetim menüsü">
            <span class="nav-group-label">Çalışma alanı</span>
            <?php $navLink('Genel bakış', '/admin', '⌂'); ?>
            <?php $navLink('İçerik ara', '/admin/ara', '⌕'); ?>

            <span class="nav-group-label">Yayın</span>
            <?php $navLink('Yazılar', '/admin/posts', '▤'); ?>
            <?php $navLink('Sayfalar', '/admin/pages', '▧'); ?>
            <?php $navLink('Medya kütüphanesi', '/admin/medya', '▧'); ?>
            <?php $navLink('Kategoriler', '/admin/kategoriler', '◇'); ?>
            <?php $navLink('Yorumlar', '/admin/yorumlar', '◌'); ?>
            <?php $navLink('İçerik botu', '/admin/bot', '✳'); ?>
            <?php if (Auth::hasRole('admin')): ?>
                <?php $navLink('İçe / dışa aktar', '/admin/icerik', '⇄'); ?>
            <?php endif; ?>

            <span class="nav-group-label">Büyüme ve kalite</span>
            <?php $navLink('SEO denetimi', '/admin/seo', '↗'); ?>
            <?php $navLink('Bağlantı denetimi', '/admin/baglantilar', '↗'); ?>
            <?php $navLink('İçerik sağlığı', '/admin/saglik/icerik', '✓'); ?>
            <?php $navLink('Medya erişilebilirliği', '/admin/saglik/medya', '◉'); ?>

            <span class="nav-group-label">Site ve sistem</span>
            <?php $navLink('Menüler', '/admin/menuler', '☰'); ?>
            <?php $navLink('Temalar', '/admin/temalar', '▦'); ?>
            <?php $navLink('Tema özelleştir', '/admin/tema-ozellestir', '✎'); ?>
            <?php $navLink('Reklam alanları', '/admin/reklamlar', '▱'); ?>
            <?php $navLink('Ayarlar', '/admin/ayarlar', '⚙'); ?>
            <?php if (Auth::hasRole('admin')): ?>
                <?php $navLink('Kullanıcılar', '/admin/kullanicilar', '♙'); ?>
                <?php $navLink('Denetim günlüğü', '/admin/denetim', '≡'); ?>
                <?php $navLink('Yedekler', '/admin/yedekler', '⤓'); ?>
            <?php endif; ?>
            <?php $navLink('Eklentiler', '/admin/eklentiler', '⊞'); ?>
            <?php $navLink('Hesabım', '/admin/hesap', '◉'); ?>
        </nav>
        <div class="admin-sidebar-footer">
            <span class="user-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) ($user['username'] ?? 'Y'), 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
            <span class="user-copy"><strong><?= e((string) ($user['username'] ?? '')) ?></strong><small><?= Auth::hasRole('admin') ? 'Yönetici' : 'Editör' ?></small></span>
            <form action="<?= e(url('/admin/logout')) ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="logout-button" aria-label="Çıkış yap" title="Çıkış yap">↪</button>
            </form>
        </div>
    </aside>
    <div class="admin-main">
        <header class="admin-topbar">
            <div class="topbar-context"><span class="topbar-eyebrow">Yönetim</span><h1><?= e($pageTitle) ?></h1></div>
            <div class="topbar-actions">
                <a class="topbar-site-link" href="<?= e(url('/')) ?>" target="_blank" rel="noopener"><span aria-hidden="true">↗</span> Siteyi görüntüle</a>
                <a class="btn btn-primary topbar-create" href="<?= e(url('/admin/posts/new')) ?>"><span aria-hidden="true">＋</span> Yeni yazı</a>
            </div>
        </header>
        <main class="admin-content">
            <?php foreach ($flashes as $item): ?>
                <div class="alert alert-<?= e($item['type']) ?>" role="status"><?= e($item['message']) ?></div>
            <?php endforeach; ?>
            <?= $content ?>
        </main>
    </div>
</div>
<script src="<?= e(asset('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
