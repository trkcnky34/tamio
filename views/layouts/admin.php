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
$role = (string) ($user['role'] ?? 'author');
$isAdmin = $role === 'admin';
$isEditor = $isAdmin || $role === 'editor';
$roleLabel = ['admin' => 'Yönetici', 'editor' => 'Editör', 'author' => 'Yazar'][$role] ?? 'Yazar';
$flashes = flash();

$matchesAny = static function (array $prefixes) use ($current): bool {
    foreach ($prefixes as $prefix) {
        if ($prefix === '/admin') {
            if ($current === '/admin') {
                return true;
            }
            continue;
        }
        if ($current === $prefix || str_starts_with($current, $prefix . '/') || str_starts_with($current, $prefix . '?')) {
            return true;
        }
    }
    return false;
};

$navLink = static function (string $label, string $path, string $icon, array $matchPrefixes = [], array $excludePrefixes = []) use ($matchesAny): void {
    $prefixes = $matchPrefixes !== [] ? $matchPrefixes : [$path];
    $active = $matchesAny($prefixes) && ($excludePrefixes === [] || !$matchesAny($excludePrefixes));
    printf(
        '<a class="nav-item%s" href="%s" title="%s"%s><span class="nav-icon" aria-hidden="true">%s</span><span>%s</span></a>',
        $active ? ' active' : '',
        e(url($path)),
        e($label),
        $active ? ' aria-current="page"' : '',
        $icon,
        e($label)
    );
};

$subnavTabs = [];
if ($isEditor && $matchesAny(['/admin/seo', '/admin/saglik', '/admin/baglantilar', '/admin/yonlendirmeler'])) {
    $subnavTabs = [
        ['label' => 'SEO Denetimi', 'path' => '/admin/seo'],
        ['label' => 'İçerik Sağlığı', 'path' => '/admin/saglik/icerik'],
        ['label' => 'Bağlantılar', 'path' => '/admin/baglantilar'],
        ['label' => 'Medya Erişilebilirliği', 'path' => '/admin/saglik/medya'],
    ];
    if ($isAdmin) {
        $subnavTabs[] = ['label' => 'Yönlendirmeler', 'path' => '/admin/yonlendirmeler'];
    }
} elseif ($isAdmin && $matchesAny(['/admin/temalar', '/admin/tema-ozellestir', '/admin/menuler'])) {
    $subnavTabs = [
        ['label' => 'Temalar', 'path' => '/admin/temalar'],
        ['label' => 'Özelleştir', 'path' => '/admin/tema-ozellestir'],
        ['label' => 'Menüler', 'path' => '/admin/menuler'],
    ];
} elseif ($isAdmin && $matchesAny(['/admin/bot'])) {
    $subnavTabs = [
        ['label' => 'Çalıştır', 'path' => '/admin/bot', 'exact' => true],
        ['label' => 'Kaynaklar', 'path' => '/admin/bot/kaynaklar'],
        ['label' => 'Yazarlar', 'path' => '/admin/bot/yazarlar'],
    ];
} elseif ($isAdmin && $matchesAny(['/admin/ayarlar', '/admin/icerik', '/admin/yedekler', '/admin/denetim', '/admin/api-tokenler', '/admin/webhooks', '/admin/eklentiler'])) {
    $subnavTabs = [
        ['label' => 'Genel', 'path' => '/admin/ayarlar'],
        ['label' => 'İçe / Dışa Aktar', 'path' => '/admin/icerik'],
        ['label' => 'Yedekler', 'path' => '/admin/yedekler'],
        ['label' => 'Güncelleme', 'path' => '/admin/guncelleme'],
        ['label' => 'Denetim', 'path' => '/admin/denetim'],
        ['label' => 'API Tokenler', 'path' => '/admin/api-tokenler'],
        ['label' => 'Webhooks', 'path' => '/admin/webhooks'],
        ['label' => 'Eklentiler', 'path' => '/admin/eklentiler'],
        ['label' => 'Eklenti Ayarları', 'path' => '/admin/eklentiler/ayarlar'],
    ];
}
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
<a class="skip-link" href="#admin-main">Ana içeriğe geç</a>
<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar">
        <button type="button" class="sidebar-toggle" id="sidebar-toggle" aria-label="Kenar çubuğunu daralt" aria-controls="admin-sidebar" aria-expanded="true" title="Kenar çubuğunu daralt">
            <span class="sidebar-toggle-line" aria-hidden="true"></span>
        </button>
        <a class="admin-brand" href="<?= e(url('/admin')) ?>">
            <span class="brand-mark" aria-hidden="true"><?= e(mb_substr(setting('site_title', 'Tamio'), 0, 1, 'UTF-8')) ?></span>
            <span class="brand-copy"><strong><?= e(setting('site_title', 'Tamio')) ?></strong><small>Yayın masası</small></span>
        </a>
        <nav class="admin-nav" aria-label="Yönetim menüsü">
            <section class="nav-group" data-group="workspace">
                <button type="button" class="nav-group-toggle" aria-expanded="true"><span class="nav-group-label">Çalışma alanı</span><span class="nav-group-caret" aria-hidden="true">▾</span></button>
                <div class="nav-group-items">
                    <?php $navLink('Genel bakış', '/admin', '⌂'); ?>
                </div>
            </section>

            <section class="nav-group" data-group="publish">
                <button type="button" class="nav-group-toggle" aria-expanded="true"><span class="nav-group-label">Yayın</span><span class="nav-group-caret" aria-hidden="true">▾</span></button>
                <div class="nav-group-items">
                    <?php $navLink('Yazılar', '/admin/posts', '▤', ['/admin/posts'], ['/admin/posts/takvim']); ?>
                    <?php if ($isEditor): ?>
                        <?php $navLink('Yayın takvimi', '/admin/posts/takvim', '▦'); ?>
                    <?php endif; ?>
                    <?php if ($isEditor): ?>
                        <?php $navLink('Sayfalar', '/admin/pages', '▧'); ?>
                        <?php $navLink('Medya', '/admin/medya', '◫'); ?>
                        <?php $navLink('Kategoriler', '/admin/kategoriler', '◇'); ?>
                        <?php if ($isAdmin): ?>
                            <?php $navLink('İçerik türleri', '/admin/icerik-turleri', '▥'); ?>
                        <?php endif; ?>
                        <?php $navLink('Yorumlar', '/admin/yorumlar', '◌'); ?>
                    <?php endif; ?>
                    <?php if ($isAdmin): ?>
                        <?php $navLink('Mesajlar', '/admin/mesajlar', '✉'); ?>
                        <?php $navLink('Bülten', '/admin/bulten', '✦'); ?>
                        <?php $navLink('İçerik botu', '/admin/bot', '✳', ['/admin/bot']); ?>
                    <?php endif; ?>
                </div>
            </section>

            <?php if ($isEditor): ?>
                <section class="nav-group" data-group="quality">
                    <button type="button" class="nav-group-toggle" aria-expanded="true"><span class="nav-group-label">Kalite ve SEO</span><span class="nav-group-caret" aria-hidden="true">▾</span></button>
                    <div class="nav-group-items">
                        <?php $navLink('SEO ve Sağlık', '/admin/seo', '↗', ['/admin/seo', '/admin/saglik', '/admin/baglantilar', '/admin/yonlendirmeler']); ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($isAdmin): ?>
                <section class="nav-group" data-group="system">
                    <button type="button" class="nav-group-toggle" aria-expanded="true"><span class="nav-group-label">Site ve sistem</span><span class="nav-group-caret" aria-hidden="true">▾</span></button>
                    <div class="nav-group-items">
                        <?php $navLink('Görünüm', '/admin/temalar', '▦', ['/admin/temalar', '/admin/tema-ozellestir', '/admin/menuler']); ?>
                        <?php $navLink('Bileşenler', '/admin/bilesenler', '▥'); ?>
                        <?php $navLink('Reklamlar', '/admin/reklamlar', '▱'); ?>
                        <?php $navLink('Kullanıcılar', '/admin/kullanicilar', '♙'); ?>
                        <?php $navLink('Ayarlar', '/admin/ayarlar', '⚙', ['/admin/ayarlar', '/admin/icerik', '/admin/yedekler', '/admin/guncelleme', '/admin/denetim', '/admin/api-tokenler', '/admin/webhooks', '/admin/eklentiler']); ?>
                        <?php $navLink('Güncelleme', '/admin/guncelleme', '⇧'); ?>
                    </div>
                </section>
                <?php $pluginMenu = App\Core\Plugin::adminMenu(); ?>
                <?php if ($pluginMenu !== []): ?>
                    <section class="nav-group" data-group="plugins">
                        <button type="button" class="nav-group-toggle" aria-expanded="true"><span class="nav-group-label">Eklentiler</span><span class="nav-group-caret" aria-hidden="true">▾</span></button>
                        <div class="nav-group-items">
                            <?php foreach ($pluginMenu as $menuItem): ?>
                                <?php $navLink($menuItem['title'], $menuItem['path'], $menuItem['icon']); ?>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>
            <?php endif; ?>
        </nav>
        <div class="admin-sidebar-footer">
            <a class="sidebar-user-link<?= $matchesAny(['/admin/hesap']) ? ' active' : '' ?>" href="<?= e(url('/admin/hesap')) ?>" title="Hesabım"<?= $matchesAny(['/admin/hesap']) ? ' aria-current="page"' : '' ?>>
                <span class="user-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) ($user['username'] ?? 'Y'), 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
                <span class="user-copy"><strong><?= e((string) ($user['username'] ?? '')) ?></strong><small><?= e($roleLabel) ?></small></span>
            </a>
            <form action="<?= e(url('/admin/logout')) ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="logout-button" aria-label="Çıkış yap" title="Çıkış yap">↪</button>
            </form>
        </div>
    </aside>
    <div class="admin-main">
        <header class="admin-topbar">
            <button type="button" class="mobile-nav-toggle" id="mobile-nav-toggle" aria-controls="admin-sidebar" aria-expanded="false" aria-label="Menüyü aç"><span aria-hidden="true">☰</span> Menü</button>
            <div class="topbar-context"><span class="topbar-eyebrow">Yönetim</span><h1><?= e($pageTitle) ?></h1></div>
            <div class="topbar-actions">
                <?php if ($isEditor): ?>
                    <form class="topbar-search" action="<?= e(url('/admin/ara')) ?>" method="get" role="search">
                        <label class="sr-only" for="admin-quick-search">İçerik ara</label>
                        <input id="admin-quick-search" type="search" name="q" maxlength="100" placeholder="İçerik ara…" value="<?= e($current === '/admin/ara' && is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>">
                    </form>
                <?php endif; ?>
                <a class="topbar-site-link" href="<?= e(url('/')) ?>" target="_blank" rel="noopener"><span aria-hidden="true">↗</span> Siteyi görüntüle</a>
                <a class="btn btn-primary topbar-create" href="<?= e(url('/admin/posts/new')) ?>"><span aria-hidden="true">＋</span> Yeni yazı</a>
            </div>
        </header>
        <main id="admin-main" class="admin-content" tabindex="-1">
            <?php if ($subnavTabs !== []): ?>
                <nav class="subnav-tabs" aria-label="Bölüm sekmeleri">
                    <?php foreach ($subnavTabs as $tab): ?>
                        <?php
                        $tabActive = !empty($tab['exact'])
                            ? $current === $tab['path']
                            : $matchesAny([$tab['path']]);
                        ?>
                        <a class="subnav-tab<?= $tabActive ? ' active' : '' ?>" href="<?= e(url($tab['path'])) ?>"<?= $tabActive ? ' aria-current="page"' : '' ?>><?= e($tab['label']) ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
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
