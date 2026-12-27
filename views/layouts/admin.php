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
            <span><?= e(setting('site_title', 'Tamio')) ?></span>
        </a>
        <nav class="admin-nav" aria-label="Yönetim menüsü">
            <span class="nav-group-label">Genel</span>
            <a class="nav-item<?= $isActive('/admin') ?>" href="<?= e(url('/admin')) ?>">Panel</a>
            <a class="nav-item<?= $isActive('/admin/ara') ?>" href="<?= e(url('/admin/ara')) ?>">Arama</a>
            <span class="nav-group-label">İçerik</span>
            <a class="nav-item<?= $isActive('/admin/posts') ?>" href="<?= e(url('/admin/posts')) ?>">Yazılar</a>
            <a class="nav-item<?= $isActive('/admin/pages') ?>" href="<?= e(url('/admin/pages')) ?>">Sayfalar</a>
            <a class="nav-item<?= $isActive('/admin/medya') ?>" href="<?= e(url('/admin/medya')) ?>">Medya</a>
            <a class="nav-item<?= $isActive('/admin/yorumlar') ?>" href="<?= e(url('/admin/yorumlar')) ?>">Yorumlar</a>
            <a class="nav-item<?= $isActive('/admin/kategoriler') ?>" href="<?= e(url('/admin/kategoriler')) ?>">Kategoriler</a>
            <a class="nav-item<?= $isActive('/admin/bot') ?>" href="<?= e(url('/admin/bot')) ?>">İçerik Botu</a>
            <?php if (Auth::hasRole('admin')): ?>
                <a class="nav-item<?= $isActive('/admin/icerik') ?>" href="<?= e(url('/admin/icerik')) ?>">İçeri Aktar / Dışa Aktar</a>
            <?php endif; ?>
            <span class="nav-group-label">Site</span>
            <a class="nav-item<?= $isActive('/admin/temalar') ?>" href="<?= e(url('/admin/temalar')) ?>">Temalar</a>
            <a class="nav-item<?= $isActive('/admin/tema-ozellestir') ?>" href="<?= e(url('/admin/tema-ozellestir')) ?>">Tema Özelleştir</a>
            <a class="nav-item<?= $isActive('/admin/reklamlar') ?>" href="<?= e(url('/admin/reklamlar')) ?>">Reklam Alanları</a>
            <a class="nav-item<?= $isActive('/admin/ayarlar') ?>" href="<?= e(url('/admin/ayarlar')) ?>">Ayarlar</a>
      <a class="nav-item<?= $isActive('/admin/baglantilar') ?>" href="<?= e(url('/admin/baglantilar')) ?>">Bağlantı Denetimi</a>
              <a class="nav-item<?= $isActive('/admin/saglik/icerik') ?>" href="<?= e(url('/admin/saglik/icerik')) ?>">İçerik Sağlığı</a>
              <a class="nav-item<?= $isActive('/admin/saglik/medya') ?>" href="<?= e(url('/admin/saglik/medya')) ?>">Medya Erişilebilirliği</a>
            <span class="nav-group-label">Sistem</span>
            <?php if (Auth::hasRole('admin')): ?>
                <a class="nav-item<?= $isActive('/admin/kullanicilar') ?>" href="<?= e(url('/admin/kullanicilar')) ?>">Kullanıcılar</a>
                <a class="nav-item<?= $isActive('/admin/denetim') ?>" href="<?= e(url('/admin/denetim')) ?>">Denetim Günlüğü</a>
                <a class="nav-item<?= $isActive('/admin/yedekler') ?>" href="<?= e(url('/admin/yedekler')) ?>">Yedekler</a>
            <?php endif; ?>
            <a class="nav-item<?= $isActive('/admin/eklentiler') ?>" href="<?= e(url('/admin/eklentiler')) ?>">Eklentiler</a>
            <a class="nav-item<?= $isActive('/admin/hesap') ?>" href="<?= e(url('/admin/hesap')) ?>">Hesabım</a>
        </nav>
        <div class="admin-sidebar-footer">
            <a href="<?= e(url('/')) ?>" target="_blank" rel="noopener">Siteyi görüntüle ↗</a>
            <form action="<?= e(url('/admin/logout')) ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn-link">Çıkış yap</button>
            </form>
            <small><?= e((string) ($user['username'] ?? '')) ?></small>
        </div>
    </aside>
    <div class="admin-main">
        <header class="admin-topbar">
            <h1><?= e($pageTitle) ?></h1>
        </header>
        <div class="admin-content">
            <?php foreach ($flashes as $item): ?>
                <div class="alert alert-<?= e($item['type']) ?>" role="status"><?= e($item['message']) ?></div>
            <?php endforeach; ?>
            <?= $content ?>
        </div>
    </div>
</div>
<script src="<?= e(asset('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
