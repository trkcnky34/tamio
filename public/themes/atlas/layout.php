<?php

declare(strict_types=1);

use App\Core\Security;
use App\Models\Category;
use App\Models\Menu;
use App\Models\PageView;
use App\Models\Post;

/** @var string $content */
/** @var array<string, mixed> $seo */

$siteTitle = setting('site_title', 'Tamio');
$tagline = setting('tagline', '');
$showSidebar = $showSidebar ?? true;
$navPages = Post::publishedPages();
$navItems = Menu::items('primary');
if ($navItems === []) {
    foreach ($navPages as $navPage) {
        $navItems[] = ['label' => $navPage['title'], 'url' => '/' . $navPage['slug']];
    }
}
$navCategories = Category::all();
$sidebarCategories = $navCategories;
$sidebarLatest = Post::latest(5);
$sidebarPopular = PageView::summary(5)['topPosts'];
$flashes = flash();
$canonical = (string) ($seo['canonical'] ?? url('/'));
$ogImage = (string) ($seo['image'] ?? '');
$nonce = Security::nonce();
$currentPath = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$basePrefix = base_path();
if ($basePrefix !== '' && str_starts_with($currentPath, $basePrefix)) {
    $currentPath = substr($currentPath, strlen($basePrefix));
}
?>
<!DOCTYPE html>
<html lang="<?= e(setting('language', 'tr')) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($seo['title'] ?? $siteTitle) ?></title>
    <meta name="description" content="<?= e($seo['description'] ?? '') ?>">
    <meta name="robots" content="<?= e($seo['robots'] ?? 'index,follow') ?>">
    <link rel="canonical" href="<?= e($canonical) ?>">
    <?php if (!empty($seo['prev'])): ?><link rel="prev" href="<?= e($seo['prev']) ?>"><?php endif; ?>
    <?php if (!empty($seo['next'])): ?><link rel="next" href="<?= e($seo['next']) ?>"><?php endif; ?>
    <?php if (!empty($seo['markdown'])): ?><link rel="alternate" type="text/markdown" href="<?= e($seo['markdown']) ?>" title="Markdown sürümü"><?php endif; ?>
    <link rel="alternate" type="application/rss+xml" title="<?= e($siteTitle) ?> RSS" href="<?= e(url('/feed.xml')) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('favicon.svg')) ?>">

    <meta property="og:site_name" content="<?= e($siteTitle) ?>">
    <meta property="og:locale" content="tr_TR">
    <meta property="og:type" content="<?= e($seo['type'] ?? 'website') ?>">
    <meta property="og:title" content="<?= e($seo['title'] ?? $siteTitle) ?>">
    <meta property="og:description" content="<?= e($seo['description'] ?? '') ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <?php if ($ogImage !== ''): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif; ?>
    <?php if (!empty($seo['published'])): ?><meta property="article:published_time" content="<?= e($seo['published']) ?>"><?php endif; ?>
    <?php if (!empty($seo['modified'])): ?><meta property="article:modified_time" content="<?= e($seo['modified']) ?>"><?php endif; ?>
    <meta name="twitter:card" content="<?= $ogImage !== '' ? 'summary_large_image' : 'summary' ?>">
    <meta name="twitter:title" content="<?= e($seo['title'] ?? $siteTitle) ?>">
    <meta name="twitter:description" content="<?= e($seo['description'] ?? '') ?>">
    <?php if ($ogImage !== ''): ?><meta name="twitter:image" content="<?= e($ogImage) ?>"><?php endif; ?>

    <?php if (setting('google_site_verification') !== ''): ?>
        <meta name="google-site-verification" content="<?= e(setting('google_site_verification')) ?>">
    <?php endif; ?>
    <?php if (setting('bing_site_verification') !== ''): ?>
        <meta name="msvalidate.01" content="<?= e(setting('bing_site_verification')) ?>">
    <?php endif; ?>

    <?php foreach (($seo['jsonld'] ?? []) as $schema): ?>
        <script type="application/ld+json" nonce="<?= e($nonce) ?>"><?= json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <?php endforeach; ?>

    <?php if (adsense_active() && cookie_consent_accepted()): ?>
        <link rel="preconnect" href="https://pagead2.googlesyndication.com" crossorigin>
        <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=<?= e(\App\Models\AdSlot::publisherId()) ?>" crossorigin="anonymous" nonce="<?= e($nonce) ?>"></script>
    <?php endif; ?>

    <link rel="stylesheet" href="<?= e(asset('assets/css/site.css')) ?>">
    <?php theme_head(); ?>
    <?php App\Core\Plugin::doAction('head'); ?>
</head>
<body class="tpl-atlas">
<a class="skip-link" href="#icerik">İçeriğe geç</a>

<div class="atlas-topbar">
    <div class="container atlas-topbar-inner">
        <span><?= e(format_date(date('Y-m-d'))) ?></span>
        <span><?= e($tagline !== '' ? $tagline : 'Bağımsız yayın') ?></span>
        <a href="<?= e(url('/ara')) ?>">Ara</a>
    </div>
</div>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('/')) ?>">
            <span class="brand-mark" aria-hidden="true"><?= e(mb_substr($siteTitle, 0, 1, 'UTF-8')) ?></span>
            <span class="brand-text">
                <strong><?= e($siteTitle) ?></strong>
                <?php if ($tagline !== ''): ?><small><?= e($tagline) ?></small><?php endif; ?>
            </span>
        </a>
        <button type="button" class="nav-toggle" id="site-nav-toggle" aria-controls="site-nav" aria-expanded="false"><span class="nav-toggle-icon" aria-hidden="true"><span></span><span></span><span></span></span>Menü</button>
        <nav class="site-nav" id="site-nav" aria-label="Ana menü">
            <a href="<?= e(url('/')) ?>"<?= $currentPath === '/' ? ' aria-current="page"' : '' ?>>Ana Sayfa</a>
            <?php foreach ($navItems as $navItem): ?>
                <?php $navUrl = (string) $navItem['url']; $navHref = preg_match('#^https?://#i', $navUrl) === 1 ? $navUrl : url($navUrl); ?>
                <a href="<?= e($navHref) ?>"><?= e((string) $navItem['label']) ?></a>
            <?php endforeach; ?>
        </nav>
        <form class="header-search" action="<?= e(url('/ara')) ?>" method="get" role="search">
            <label class="sr-only" for="site-search">Sitede ara</label>
            <input id="site-search" type="search" name="q" maxlength="100" placeholder="Ara…" value="<?= e(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>">
            <button type="submit">Ara</button>
        </form>
        <button type="button" class="reading-list-trigger" id="reading-list-trigger" aria-haspopup="dialog" aria-expanded="false">
            <span>Okuma listesi</span>
            <span class="reading-list-count" id="reading-list-count" hidden></span>
        </button>
    </div>
</header>

<?php $headerAd = ad_slot('header'); ?>
<?php if ($headerAd !== ''): ?><div class="container container-ad"><?= $headerAd ?></div><?php endif; ?>

<main id="icerik" class="site-main">
    <div class="container <?= $showSidebar ? 'layout-two-col' : '' ?>">
        <div class="content-col">
            <?php foreach ($flashes as $item): ?>
                <div class="alert alert-<?= e($item['type']) ?>" role="status"><?= e($item['message']) ?></div>
            <?php endforeach; ?>
            <?= $content ?>
        </div>
        <?php if ($showSidebar): ?>
            <aside class="sidebar" aria-label="Kenar çubuğu">
                <?php $sidebarWidgets = widget_area('sidebar'); ?>
                <?php if ($sidebarWidgets !== null): ?>
                    <?= $sidebarWidgets ?>
                <?php else: ?>
                <?= ad_slot('sidebar') ?>
                <section class="widget">
                    <h2 class="widget-title">Kategoriler</h2>
                    <ul class="widget-list">
                        <?php foreach ($sidebarCategories as $category): ?>
                            <li<?= !empty($category['parent_id']) ? ' class="category-child"' : '' ?>>
                                <a href="<?= e(url('/kategori/' . $category['slug'])) ?>"><?= e($category['name']) ?></a>
                                <span class="count"><?= (int) $category['post_count'] ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
                <section class="widget">
                    <h2 class="widget-title">Popüler Yazılar</h2>
                    <ul class="widget-list widget-posts">
                        <?php foreach ($sidebarPopular as $popular): ?>
                            <li>
                                <a href="<?= e(url('/' . $popular['slug'])) ?>"><?= e($popular['title']) ?></a>
                                <span class="count"><?= (int) $popular['views'] ?> görüntülenme</span>
                            </li>
                        <?php endforeach; ?>
                        <?php if ($sidebarPopular === []): ?>
                            <li class="muted">Henüz veri yok.</li>
                        <?php endif; ?>
                    </ul>
                </section>
                <section class="widget">
                    <h2 class="widget-title">Son Yazılar</h2>
                    <ul class="widget-list widget-posts">
                        <?php foreach ($sidebarLatest as $latest): ?>
                            <li>
                                <a href="<?= e(url('/' . $latest['slug'])) ?>"><?= e($latest['title']) ?></a>
                                <time datetime="<?= e(iso_date((string) ($latest['published_at'] ?? $latest['created_at']))) ?>"><?= e(format_date((string) ($latest['published_at'] ?? $latest['created_at']))) ?></time>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
                <section class="widget widget-ai">
                    <h2 class="widget-title">Yapay zekâ ve arama</h2>
                    <p>Bu site arama motorları ve yapay zekâ asistanları için düzenli yapı sağlar.</p>
                    <ul class="widget-list">
                        <li><a href="<?= e(url('/llms.txt')) ?>">llms.txt</a></li>
                        <li><a href="<?= e(url('/sitemap.xml')) ?>">Site haritası</a></li>
                        <li><a href="<?= e(url('/feed.xml')) ?>">RSS akışı</a></li>
                    </ul>
                </section>
                <?php endif; ?>
            </aside>
        <?php endif; ?>
    </div>
</main>

<footer class="site-footer">
    <?php $footerWidgets = widget_area('footer'); ?>
    <?php if ($footerWidgets !== null && trim($footerWidgets) !== ''): ?><div class="container footer-widgets" aria-label="Alt bileşenler"><?= $footerWidgets ?></div><?php endif; ?>
    <div class="container footer-inner">
        <div class="footer-about">
            <strong><?= e($siteTitle) ?></strong>
            <p><?= e(setting('footer_text', setting('site_description', $tagline))) ?></p>
        </div>
        <nav class="footer-nav" aria-label="Alt menü">
            <?php foreach ($navPages as $navPage): ?>
                <a href="<?= e(url('/' . $navPage['slug'])) ?>"><?= e($navPage['title']) ?></a>
            <?php endforeach; ?>
            <a href="<?= e(url('/ara')) ?>">Arama</a>
        </nav>
        <div class="footer-meta">
            <div class="footer-links">
                <a href="<?= e(url('/feed.xml')) ?>">RSS</a>
                <a href="<?= e(url('/sitemap.xml')) ?>">Site haritası</a>
                <a href="<?= e(url('/llms.txt')) ?>">llms.txt</a>
                <a href="<?= e(url('/kvkk')) ?>">KVKK</a>
            </div>
            <p>&copy; <?= date('Y') ?> <?= e($siteTitle) ?></p>
        </div>
    </div>
</footer>

<?php $footerAd = ad_slot('footer'); ?>
<?php if ($footerAd !== ''): ?><div class="container container-ad"><?= $footerAd ?></div><?php endif; ?>

<div class="reading-list-backdrop" id="reading-list-backdrop" hidden></div>
<aside class="reading-list-drawer" id="reading-list-drawer" hidden role="dialog" aria-modal="true" aria-labelledby="reading-list-title">
    <div class="reading-list-head">
        <strong id="reading-list-title">Okuma listesi</strong>
        <button type="button" class="reading-list-close" id="reading-list-close" aria-label="Kapat">×</button>
    </div>
    <div class="reading-list-body" id="reading-list-body"></div>
</aside>

<div id="cookie-banner" class="cookie-banner" hidden><span>Bu site yalnızca oturum ve güvenlik için gerekli zorunlu çerezler kullanır. Reklam veya analiz kodu onay verilmeden yüklenmez. Detaylar için <a href="<?= e(url('/kvkk')) ?>">KVKK sayfasına</a> bakın.</span><div class="cookie-banner-actions"><button type="button" id="cookie-reject" class="cookie-reject">Reddet</button><button type="button" id="cookie-accept">Kabul et</button></div></div>
<script nonce="<?= e($nonce) ?>">
(function(){try{var b=document.getElementById('cookie-banner');if(!b)return;var chosen=document.cookie.split(';').some(function(c){var v=c.trim();return v==='cookie_consent=1'||v==='cookie_consent=0';});if(chosen){b.hidden=true;return;}b.hidden=false;function set(v){document.cookie='cookie_consent='+v+'; path=/; max-age=31536000; SameSite=Lax';b.hidden=true;}var a=document.getElementById('cookie-accept');if(a)a.addEventListener('click',function(){set('1');});var r=document.getElementById('cookie-reject');if(r)r.addEventListener('click',function(){set('0');});}catch(e){}})();
</script>
<script src="<?= e(asset('assets/js/site.js')) ?>" defer></script>
<?php App\Core\Plugin::doAction('footer'); ?>
</body>
</html>
