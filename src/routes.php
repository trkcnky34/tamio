<?php

declare(strict_types=1);

/** @var App\Core\Router $router */

// ---- Ön yüz ----
$router->get('/', [App\Controllers\SiteController::class, 'home']);
$router->get('/sayfa/{page}', [App\Controllers\SiteController::class, 'home']);
$router->get('/kategori/{slug}', [App\Controllers\SiteController::class, 'category']);
$router->get('/etiket/{slug}', [App\Controllers\SiteController::class, 'tag']);
$router->get('/kategori/{slug}/sayfa/{page}', [App\Controllers\SiteController::class, 'category']);
$router->get('/yazar/{username}', [App\Controllers\SiteController::class, 'author']);
$router->get('/yazar/{username}/sayfa/{page}', [App\Controllers\SiteController::class, 'author']);
$router->get('/tur/{slug}', [App\Controllers\SiteController::class, 'contentType']);
$router->get('/tur/{slug}/sayfa/{page}', [App\Controllers\SiteController::class, 'contentType']);
$router->get('/ara', [App\Controllers\SiteController::class, 'search']);
$router->get('/iletisim', [App\Controllers\ContactController::class, 'show']);
$router->post('/iletisim', [App\Controllers\ContactController::class, 'submit']);
$router->get('/kvkk', [App\Controllers\SiteController::class, 'kvkk']);
$router->get('/bulten', [App\Controllers\NewsletterController::class, 'show']);
$router->post('/bulten', [App\Controllers\NewsletterController::class, 'subscribe']);
$router->get('/bulten/onayla', [App\Controllers\NewsletterController::class, 'confirm']);
$router->get('/bulten/ayril', [App\Controllers\NewsletterController::class, 'unsubscribe']);
$router->get('/onizleme/{id}/{token}', [App\Controllers\SiteController::class, 'previewDraft']);
$router->get('/feed.xml', [App\Controllers\SiteController::class, 'feed']);
$router->get('/sitemap.xml', [App\Controllers\SiteController::class, 'sitemap']);
$router->get('/robots.txt', [App\Controllers\SiteController::class, 'robots']);
$router->get('/llms.txt', [App\Controllers\SiteController::class, 'llms']);
$router->get('/llms-full.txt', [App\Controllers\SiteController::class, 'llmsFull']);
$router->get('/ads.txt', [App\Controllers\SiteController::class, 'adsTxt']);
$router->get('/cron/{key}', [App\Controllers\CronController::class, 'run']);
$router->post('/cron/{key}', [App\Controllers\CronController::class, 'run']);

// ---- Yönetim: oturum ----
$router->get('/admin/sifre-sifirla', [App\Controllers\AuthController::class, 'showForgot']);
$router->post('/admin/sifre-sifirla', [App\Controllers\AuthController::class, 'sendReset']);
$router->get('/admin/sifre-yeni', [App\Controllers\AuthController::class, 'showReset']);
$router->post('/admin/sifre-yeni', [App\Controllers\AuthController::class, 'resetPassword']);
$router->get('/admin/login', [App\Controllers\AuthController::class, 'showLogin']);
$router->post('/admin/login', [App\Controllers\AuthController::class, 'login']);
$router->get('/admin/login/2fa', [App\Controllers\AuthController::class, 'show2fa']);
$router->post('/admin/login/2fa', [App\Controllers\AuthController::class, 'verify2fa']);
$router->post('/admin/logout', [App\Controllers\AuthController::class, 'logout']);

// ---- Yönetim: panel ----
$router->get('/admin', [App\Controllers\DashboardController::class, 'index']);
$router->get('/admin/ara', [App\Controllers\AdminSearchController::class, 'index']);

// Yazılar
$router->get('/admin/posts', [App\Controllers\PostAdminController::class, 'posts']);
$router->get('/admin/posts/takvim', [App\Controllers\PostAdminController::class, 'calendar']);
$router->post('/admin/posts/{id}/onayla', [App\Controllers\PostAdminController::class, 'approve']);
$router->get('/admin/posts/new', [App\Controllers\PostAdminController::class, 'createPost']);
$router->post('/admin/posts/ai-generate', [App\Controllers\PostAdminController::class, 'generateWithAi']);
$router->post('/admin/posts', [App\Controllers\PostAdminController::class, 'storePost']);
$router->get('/admin/posts/{id}/edit', [App\Controllers\PostAdminController::class, 'editPost']);
$router->post('/admin/posts/{id}', [App\Controllers\PostAdminController::class, 'updatePost']);
$router->post('/admin/posts/{id}/delete', [App\Controllers\PostAdminController::class, 'destroyPost']);
$router->post('/admin/posts/{id}/restore', [App\Controllers\PostAdminController::class, 'restorePost']);
$router->post('/admin/posts/{id}/purge', [App\Controllers\PostAdminController::class, 'purgePost']);
$router->post('/admin/posts/{id}/revision/{rev}/geri-yukle', [App\Controllers\PostAdminController::class, 'restoreRevision']);
$router->post('/admin/posts/bulk', [App\Controllers\PostAdminController::class, 'bulkPost']);

// Sayfalar
$router->get('/admin/pages', [App\Controllers\PostAdminController::class, 'pages']);
$router->get('/admin/pages/new', [App\Controllers\PostAdminController::class, 'createPage']);
$router->post('/admin/pages', [App\Controllers\PostAdminController::class, 'storePage']);
$router->get('/admin/pages/{id}/edit', [App\Controllers\PostAdminController::class, 'editPage']);
$router->post('/admin/pages/{id}', [App\Controllers\PostAdminController::class, 'updatePage']);
$router->post('/admin/pages/{id}/delete', [App\Controllers\PostAdminController::class, 'destroyPage']);
$router->post('/admin/pages/{id}/restore', [App\Controllers\PostAdminController::class, 'restorePage']);
$router->post('/admin/pages/{id}/purge', [App\Controllers\PostAdminController::class, 'purgePage']);
$router->post('/admin/pages/bulk', [App\Controllers\PostAdminController::class, 'bulkPage']);

// Kategoriler
$router->get('/admin/kategoriler', [App\Controllers\CategoryAdminController::class, 'index']);
$router->post('/admin/kategoriler', [App\Controllers\CategoryAdminController::class, 'create']);
$router->get('/admin/kategoriler/{id}/edit', [App\Controllers\CategoryAdminController::class, 'edit']);
$router->post('/admin/kategoriler/{id}', [App\Controllers\CategoryAdminController::class, 'update']);
$router->post('/admin/kategoriler/{id}/delete', [App\Controllers\CategoryAdminController::class, 'destroy']);

// Yorumlar
$router->post('/{slug}/yorum', [App\Controllers\CommentController::class, 'submit']);
$router->get('/admin/yorumlar', [App\Controllers\CommentController::class, 'adminIndex']);
$router->post('/admin/yorumlar', [App\Controllers\CommentController::class, 'adminUpdate']);

// İletişim mesajları
$router->get('/admin/mesajlar', [App\Controllers\ContactAdminController::class, 'index']);
$router->post('/admin/mesajlar/{id}/sil', [App\Controllers\ContactAdminController::class, 'delete']);

// Medya kütüphanesi
$router->get('/admin/medya', [App\Controllers\MediaAdminController::class, 'index']);
$router->post('/admin/medya/yukle', [App\Controllers\MediaAdminController::class, 'upload']);
$router->post('/admin/medya/yukle/json', [App\Controllers\MediaAdminController::class, 'uploadJson']);
$router->post('/admin/medya/toplu-yukle', [App\Controllers\MediaAdminController::class, 'uploadBulk']);
$router->post('/admin/medya/kaynak', [App\Controllers\MediaAdminController::class, 'setSource']);
$router->get('/admin/medya/liste/json', [App\Controllers\MediaAdminController::class, 'listJson']);
$router->post('/admin/medya/sil', [App\Controllers\MediaAdminController::class, 'delete']);
$router->post('/admin/medya/degistir', [App\Controllers\MediaAdminController::class, 'replace']);
$router->post('/admin/medya/yaziya-ekle', [App\Controllers\MediaAdminController::class, 'addToPost']);
$router->post('/admin/medya/alt', [App\Controllers\MediaAdminController::class, 'setAlt']);
$router->post('/admin/medya/kirp', [App\Controllers\MediaAdminController::class, 'crop']);

// Reklam alanları
$router->get('/admin/reklamlar', [App\Controllers\AdAdminController::class, 'index']);
$router->post('/admin/reklamlar', [App\Controllers\AdAdminController::class, 'update']);

// Eklentiler
$router->get('/admin/eklentiler', [App\Controllers\PluginAdminController::class, 'index']);
$router->post('/admin/eklentiler/etkinlestir', [App\Controllers\PluginAdminController::class, 'activate']);
$router->post('/admin/eklentiler/devre-disi', [App\Controllers\PluginAdminController::class, 'deactivate']);
$router->post('/admin/eklentiler/uyari-kapat', [App\Controllers\PluginAdminController::class, 'dismissWarning']);
$router->get('/admin/eklentiler/ayarlar', [App\Controllers\PluginAdminController::class, 'settings']);
$router->post('/admin/eklentiler/ayarlar', [App\Controllers\PluginAdminController::class, 'saveSettings']);

// Yönlendirmeler
$router->get('/admin/yonlendirmeler', [App\Controllers\RedirectAdminController::class, 'index']);
$router->post('/admin/yonlendirmeler', [App\Controllers\RedirectAdminController::class, 'store']);
$router->post('/admin/yonlendirmeler/{id}/sil', [App\Controllers\RedirectAdminController::class, 'destroy']);

// Temalar
$router->get('/admin/temalar', [App\Controllers\ThemeAdminController::class, 'index']);
$router->get('/admin/tema-ozellestir', [App\Controllers\ThemeAdminController::class, 'customize']);
$router->post('/admin/tema-ozellestir', [App\Controllers\ThemeAdminController::class, 'saveCustomize']);
$router->post('/admin/temalar/yeni', [App\Controllers\ThemeAdminController::class, 'create']);
$router->get('/admin/temalar/duzenle', [App\Controllers\ThemeAdminController::class, 'edit']);
$router->post('/admin/temalar/kaydet', [App\Controllers\ThemeAdminController::class, 'save']);
$router->post('/admin/temalar/aktif', [App\Controllers\ThemeAdminController::class, 'activate']);
$router->post('/admin/temalar/sil', [App\Controllers\ThemeAdminController::class, 'delete']);

$router->post('/admin/temalar/kopyala', [App\Controllers\ThemeAdminController::class, 'duplicate']);
$router->get('/admin/temalar/indir', [App\Controllers\ThemeAdminController::class, 'export']);
$router->post('/admin/temalar/ice-aktar', [App\Controllers\ThemeAdminController::class, 'import']);
$router->post('/admin/temalar/sifirla', [App\Controllers\ThemeAdminController::class, 'reset']);
$router->post('/admin/temalar/geri-al', [App\Controllers\ThemeAdminController::class, 'restore']);
$router->post('/admin/temalar/dosya-ekle', [App\Controllers\ThemeAdminController::class, 'addFile']);

// Bot
$router->get('/admin/bot', [App\Controllers\BotAdminController::class, 'index']);
$router->post('/admin/bot/calistir', [App\Controllers\BotAdminController::class, 'run']);
$router->get('/admin/bot/kaynaklar', [App\Controllers\SourceAdminController::class, 'index']);
$router->post('/admin/bot/kaynaklar', [App\Controllers\SourceAdminController::class, 'create']);
$router->get('/admin/bot/kaynaklar/{id}/duzenle', [App\Controllers\SourceAdminController::class, 'edit']);
$router->post('/admin/bot/kaynaklar/{id}', [App\Controllers\SourceAdminController::class, 'update']);
$router->post('/admin/bot/kaynaklar/{id}/sil', [App\Controllers\SourceAdminController::class, 'destroy']);
$router->get('/admin/bot/yazarlar', [App\Controllers\AuthorAdminController::class, 'index']);
$router->post('/admin/bot/yazarlar', [App\Controllers\AuthorAdminController::class, 'create']);
$router->get('/admin/bot/yazarlar/{id}/duzenle', [App\Controllers\AuthorAdminController::class, 'edit']);
$router->post('/admin/bot/yazarlar/{id}', [App\Controllers\AuthorAdminController::class, 'update']);
$router->post('/admin/bot/yazarlar/{id}/sil', [App\Controllers\AuthorAdminController::class, 'destroy']);

// SEO
$router->get('/admin/seo', [App\Controllers\SeoAdminController::class, 'audit']);
$router->post('/admin/seo/analyze', [App\Controllers\SeoAdminController::class, 'analyze']);

// Ayarlar
$router->get('/admin/ayarlar', [App\Controllers\SettingsAdminController::class, 'index']);
$router->get('/admin/icerik-turleri', [App\Controllers\ContentTypeAdminController::class, 'index']);
$router->post('/admin/icerik-turleri/ekle', [App\Controllers\ContentTypeAdminController::class, 'store']);
$router->post('/admin/icerik-turleri/sil', [App\Controllers\ContentTypeAdminController::class, 'destroy']);
$router->get('/admin/icerik-turleri/alanlar', [App\Controllers\ContentTypeAdminController::class, 'fields']);
$router->post('/admin/icerik-turleri/alanlar/ekle', [App\Controllers\ContentTypeAdminController::class, 'addField']);
$router->post('/admin/icerik-turleri/alanlar/sil', [App\Controllers\ContentTypeAdminController::class, 'deleteField']);
$router->get('/admin/icerik-turleri/kayitlar', [App\Controllers\ContentTypeAdminController::class, 'entries']);
$router->get('/admin/icerik-turleri/kayit', [App\Controllers\ContentTypeAdminController::class, 'entry']);
$router->post('/admin/icerik-turleri/kayit', [App\Controllers\ContentTypeAdminController::class, 'saveEntry']);
$router->post('/admin/icerik-turleri/kayit/sil', [App\Controllers\ContentTypeAdminController::class, 'deleteEntry']);
$router->get('/admin/bilesenler', [App\Controllers\WidgetAdminController::class, 'index']);
$router->post('/admin/bilesenler/ekle', [App\Controllers\WidgetAdminController::class, 'add']);
$router->post('/admin/bilesenler/sil', [App\Controllers\WidgetAdminController::class, 'delete']);
$router->post('/admin/bilesenler/tasi', [App\Controllers\WidgetAdminController::class, 'move']);
$router->get('/admin/menuler', [App\Controllers\MenuAdminController::class, 'index']);
$router->post('/admin/menuler', [App\Controllers\MenuAdminController::class, 'store']);
$router->post('/admin/menuler/{id}/sil', [App\Controllers\MenuAdminController::class, 'delete']);
$router->get('/admin/icerik', [App\Controllers\ContentAdminController::class, 'index']);
$router->get('/admin/icerik/disari-aktar', [App\Controllers\ContentAdminController::class, 'export']);
$router->post('/admin/icerik/ice-aktar', [App\Controllers\ContentAdminController::class, 'import']);
$router->post('/admin/icerik/ice-aktar/onayla', [App\Controllers\ContentAdminController::class, 'confirmImport']);
$router->post('/admin/icerik/wxr/onizleme', [App\Controllers\WxrAdminController::class, 'preview']);
$router->get('/admin/icerik/wxr', [App\Controllers\WxrAdminController::class, 'status']);
$router->post('/admin/icerik/wxr/isle', [App\Controllers\WxrAdminController::class, 'process']);
$router->post('/admin/icerik/wxr/iptal', [App\Controllers\WxrAdminController::class, 'cancel']);
$router->get('/admin/denetim', [App\Controllers\AuditAdminController::class, 'index']);
$router->get('/admin/denetim/disa-aktar', [App\Controllers\AuditAdminController::class, 'export']);
$router->get('/admin/baglantilar', [App\Controllers\LinkCheckAdminController::class, 'index']);
$router->post('/admin/baglantilar/isle', [App\Controllers\LinkCheckAdminController::class, 'process']);
$router->get('/admin/saglik/icerik', [App\Controllers\HealthAdminController::class, 'content']);
$router->get('/admin/saglik/medya', [App\Controllers\HealthAdminController::class, 'media']);
$router->get('/admin/api-tokenler', [App\Controllers\ApiTokenAdminController::class, 'index']);
$router->post('/admin/api-tokenler', [App\Controllers\ApiTokenAdminController::class, 'create']);
$router->post('/admin/api-tokenler/iptal', [App\Controllers\ApiTokenAdminController::class, 'revoke']);
$router->get('/admin/webhooks', [App\Controllers\WebhookAdminController::class, 'index']);
$router->post('/admin/webhooks', [App\Controllers\WebhookAdminController::class, 'store']);
$router->post('/admin/webhooks/sil', [App\Controllers\WebhookAdminController::class, 'delete']);
$router->post('/admin/webhooks/isle', [App\Controllers\WebhookAdminController::class, 'process']);
$router->post('/admin/webhooks/test', [App\Controllers\WebhookAdminController::class, 'test']);
$router->post('/admin/webhooks/yeniden-dene', [App\Controllers\WebhookAdminController::class, 'retry']);
$router->post('/admin/ayarlar', [App\Controllers\SettingsAdminController::class, 'update']);
$router->post('/admin/ayarlar/test-mail', [App\Controllers\SettingsAdminController::class, 'sendTestMail']);
$router->get('/admin/guncelleme', [App\Controllers\UpdateAdminController::class, 'index']);
$router->post('/admin/guncelleme/kontrol', [App\Controllers\UpdateAdminController::class, 'check']);
$router->post('/admin/guncelleme/yukle', [App\Controllers\UpdateAdminController::class, 'upload']);
$router->get('/admin/yedekler', [App\Controllers\BackupAdminController::class, 'index']);
$router->post('/admin/yedekler/olustur', [App\Controllers\BackupAdminController::class, 'create']);
$router->post('/admin/yedekler/geri-yukle', [App\Controllers\BackupAdminController::class, 'restore']);
$router->get('/admin/yedekler/indir', [App\Controllers\BackupAdminController::class, 'download']);

// Hesap
$router->get('/admin/hesap', [App\Controllers\AccountAdminController::class, 'index']);
$router->post('/admin/hesap', [App\Controllers\AccountAdminController::class, 'update']);
$router->post('/admin/hesap/profil', [App\Controllers\AccountAdminController::class, 'updateProfile']);
$router->post('/admin/hesap/2fa/baslat', [App\Controllers\AccountAdminController::class, 'start2fa']);
$router->post('/admin/hesap/2fa/etkinlestir', [App\Controllers\AccountAdminController::class, 'enable2fa']);
$router->post('/admin/hesap/2fa/devre-disi', [App\Controllers\AccountAdminController::class, 'disable2fa']);

// Bülten
$router->get('/admin/bulten', [App\Controllers\NewsletterAdminController::class, 'index']);
$router->post('/admin/bulten/ayarlar', [App\Controllers\NewsletterAdminController::class, 'saveSettings']);
$router->post('/admin/bulten/kampanya', [App\Controllers\NewsletterAdminController::class, 'createCampaign']);
$router->post('/admin/bulten/gonder', [App\Controllers\NewsletterAdminController::class, 'send']);
$router->post('/admin/bulten/iptal', [App\Controllers\NewsletterAdminController::class, 'cancel']);
$router->post('/admin/bulten/abone-sil', [App\Controllers\NewsletterAdminController::class, 'deleteSubscriber']);
$router->get('/admin/bulten/disa-aktar', [App\Controllers\NewsletterAdminController::class, 'export']);

// Kullanıcılar ve roller
$router->get('/admin/kullanicilar', [App\Controllers\UserAdminController::class, 'index']);
$router->post('/admin/kullanicilar', [App\Controllers\UserAdminController::class, 'create']);
$router->post('/admin/kullanicilar/rol', [App\Controllers\UserAdminController::class, 'updateRole']);
$router->post('/admin/kullanicilar/askiya-al', [App\Controllers\UserAdminController::class, 'suspend']);
$router->post('/admin/kullanicilar/geri-ac', [App\Controllers\UserAdminController::class, 'activate']);
$router->post('/admin/kullanicilar/sil', [App\Controllers\UserAdminController::class, 'destroy']);
$router->post('/admin/kullanicilar/sifirla', [App\Controllers\UserAdminController::class, 'sendReset']);
$router->post('/admin/kullanicilar/oturumlari-kapat', [App\Controllers\UserAdminController::class, 'closeSessions']);

// ---- API ----
$router->get('/api/posts', [App\Controllers\ApiController::class, 'posts']);
$router->get('/api/posts/{slug}', [App\Controllers\ApiController::class, 'show']);
$router->get('/api/icerik/{tur}', [App\Controllers\ApiController::class, 'contentType']);

// ---- Eklenti rotaları ----
App\Core\Plugin::doAction('routes', $router);

// ---- Genel içerik rotaları (en sonda olmalı; /admin gibi sabit yolları gölgelemesin) ----
$router->get('/{key}.txt', [App\Controllers\SiteController::class, 'indexNowKey']);
$router->get('/{slug}.md', [App\Controllers\SiteController::class, 'markdown']);
$router->get('/{slug}', [App\Controllers\SiteController::class, 'show']);
