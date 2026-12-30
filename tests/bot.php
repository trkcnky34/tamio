<?php
declare(strict_types=1);

$tmpDb = sys_get_temp_dir() . '/tamio-bot-test-' . getmypid() . '.sqlite';
@unlink($tmpDb);
$tmpStorage = sys_get_temp_dir() . '/tamio-bot-storage-' . getmypid();
if (!is_dir($tmpStorage)) {
    @mkdir($tmpStorage, 0777, true);
}
putenv('TAMIO_STORAGE_DIR=' . $tmpStorage);
putenv('DB_PATH=' . $tmpDb);
putenv('APP_URL=http://127.0.0.1:8099');
putenv('APP_ENV=local');
putenv('APP_DEBUG=1');
require dirname(__DIR__) . '/src/bootstrap.php';

check(ini_get('error_log') === $tmpStorage . '/php-error.log', 'PHP hata günlüğü storage_dir ayarına uyar');

$failures = 0;
function check(bool $condition, string $message): void
{
    global $failures;
    if ($condition) {
        echo "PASS: {$message}\n";
    } else {
        echo "FAIL: {$message}\n";
        $failures++;
    }
}

// Eklenti kancası hata yalıtımı ve filtre zinciri.
\App\Core\Plugin::reset();
\App\Core\PluginManager::resetState();
\App\Core\Plugin::setCurrentPlugin('bot-test-plugin');
$botHookOrder = [];
\App\Core\Plugin::addAction('bot_hook', static function () use (&$botHookOrder): void {
    throw new RuntimeException('bot kanca hatasi');
});
\App\Core\Plugin::setCurrentPlugin('bot-other-plugin');
\App\Core\Plugin::addAction('bot_hook', static function () use (&$botHookOrder): void {
    $botHookOrder[] = 'ikinci';
});
\App\Core\Plugin::setCurrentPlugin('bot-good-filter');
\App\Core\Plugin::addFilter('bot_filter', static function (string $value): string {
    return $value . 'a';
});
\App\Core\Plugin::setCurrentPlugin('bot-bad-filter');
\App\Core\Plugin::addFilter('bot_filter', static function (string $value): string {
    throw new RuntimeException('bot filtre hatasi');
});
\App\Core\Plugin::setCurrentPlugin(null);
\App\Core\Plugin::doAction('bot_hook');
$botFilterValue = \App\Core\Plugin::applyFilters('bot_filter', 'x');
$botWarnings = \App\Core\PluginManager::warnings();
check($botHookOrder === ['ikinci'], 'Hatali eklenti kancasi diger kancalari engellemez');
check($botFilterValue === 'xa', 'Hatali eklenti filtresi onceki degeri bozmaz');
check(isset($botWarnings['bot-test-plugin']) && !in_array('bot-test-plugin', \App\Core\PluginManager::activeSlugs(), true), 'Hatali eklenti devre disi kalir ve uyari kaydi olusur');
\App\Core\PluginManager::dismissWarning('bot-test-plugin');
\App\Core\Plugin::reset();
\App\Core\PluginManager::resetState();

// RSS parse
$rss = '<?xml version="1.0"?><rss version="2.0"><channel><title>T</title>'
    . '<item><title>Ilk Haber</title><link>https://example.com/1</link><description>Ozet 1</description></item>'
    . '<item><title>Ikinci Haber</title><link>https://example.com/2</link><description>Ozet 2</description></item>'
    . '</channel></rss>';
$items = \App\Services\RssFetcher::parse($rss);
check(is_array($items) && count($items) === 2, 'RSS iki oge cikarir');
check(($items[0]['title'] ?? '') === 'Ilk Haber', 'RSS baslik okunur');
check(($items[0]['link'] ?? '') === 'https://example.com/1', 'RSS baglanti okunur');
check(($items[0]['description'] ?? '') === 'Ozet 1', 'RSS aciklama okunur');

// Atom parse
$atom = '<?xml version="1.0"?><feed xmlns="http://www.w3.org/2005/Atom"><title>T</title>'
    . '<entry><title>Atom Haber</title><link href="https://example.com/atom" rel="alternate"/><summary>Atom ozet</summary></entry></feed>';
$atomItems = \App\Services\RssFetcher::parse($atom);
check(is_array($atomItems) && count($atomItems) === 1, 'Atom bir oge cikarir');
check(($atomItems[0]['link'] ?? '') === 'https://example.com/atom', 'Atom baglanti okunur');

// Deduplication at model level
$authorId = \App\Models\Author::create('Test Yazar', 'test-yazar', 'tema', 'ton');
$postId = \App\Models\Post::create([
    'type' => 'post',
    'title' => 'Mevcut Yazi',
    'slug' => \App\Models\Post::uniqueSlug('mevcut-yazi'),
    'excerpt' => '',
    'content' => 'icerik',
    'category_id' => null,
    'status' => 'draft',
    'featured_image' => '',
    'seo_title' => '',
    'seo_description' => '',
    'source_url' => 'https://example.com/1',
    'published_at' => null,
]);
$found = \App\Models\Post::findBySourceUrl('https://example.com/1');
check(is_array($found) && (int) $found['id'] === $postId, 'Kaynak URL ile yazi bulunur');
$missing = \App\Models\Post::findBySourceUrl('https://example.com/none');
check($missing === null, 'Bilinmeyen kaynak URL bulunmaz');

// Bot run with unreachable source does not crash
$sourceId = \App\Models\Source::create('Kotu Kaynak', 'rss', 'https://127.0.0.1:1/nope.xml', null, $authorId, true);
$summary = \App\Services\BotRunner::run(['source_id' => $sourceId, 'per_source' => 1]);
check(is_array($summary), 'Bot calismasi dizi doner');
check(($summary['generated'] ?? -1) === 0, 'Ulasilamayan kaynak yazi uretmez');

// Local feed server for BotRunner generation tests.
$feedDir = sys_get_temp_dir() . '/tamio-feed-test-' . getmypid();
@mkdir($feedDir, 0777, true);
file_put_contents($feedDir . '/feed.xml', '<?xml version="1.0"?><rss version="2.0"><channel><title>T</title>'
    . '<item><title>Uzun Haber</title><link>http://127.0.0.1:8097/article.md</link><description>Kisa ozet</description></item>'
    . '<item><title>Kisa Haber</title><link>http://127.0.0.1:8097/missing.md</link><description>Kisa</description></item>'
    . '</channel></rss>');
file_put_contents($feedDir . '/article.md', str_repeat('Bu uzun bir icerik cumlesidir. ', 20));
file_put_contents($feedDir . '/releases.json', json_encode(['tag_name' => 'v9.9.9', 'html_url' => 'https://github.com/trkcnky34/tamio/releases/tag/v9.9.9', 'published_at' => '2026-12-01T10:00:00Z']));

$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];
$process = proc_open(PHP_BINARY . ' -S 127.0.0.1:8097 -t ' . escapeshellarg($feedDir), $descriptors, $pipes);
$ready = false;
for ($i = 0; $i < 30; $i++) {
    $socket = @fsockopen('127.0.0.1', 8097, $errno, $errstr, 1);
    if (is_resource($socket)) {
        fclose($socket);
        $ready = true;
        break;
    }
    usleep(100000);
}
check($ready, 'Yerel besleme sunucusu basladi');

if ($ready) {
    // AI fallback: point to an invalid local endpoint so AI fails and template mode is used.
    putenv('AI_API_KEY=dummy-key');
    putenv('AI_PROVIDER=openai');
    putenv('AI_BASE_URL=http://127.0.0.1:8097/nope');
    putenv('AI_MODEL=test-model');

    $feedSourceId = \App\Models\Source::create('Test Feed', 'rss', 'http://127.0.0.1:8097/feed.xml', null, $authorId, true);
    $firstRun = \App\Services\BotRunner::run(['source_id' => $feedSourceId, 'per_source' => 5]);
    check(is_array($firstRun), 'Bot calismasi dizi doner');
    check(($firstRun['generated'] ?? -1) === 1, 'Uzun icerikli bir yazi uretir');
    check(($firstRun['skipped'] ?? -1) >= 1, 'Kisa icerik atlanir');
    check(isset($firstRun['articles'][0]) && ($firstRun['articles'][0]['mode'] ?? '') === 'template', 'AI basarisiz olunca sablon moda duser');

    // Duplicate links are skipped on the second run.
    $secondRun = \App\Services\BotRunner::run(['source_id' => $feedSourceId, 'per_source' => 5]);
    check(is_array($secondRun), 'Ikinci bot calismasi dizi doner');
    check(($secondRun['generated'] ?? -1) === 0, 'Yinelenen kaynak URL yazi uretmez');
    check(($secondRun['skipped'] ?? -1) >= 2, 'Yinelenen ve kisa icerikler atlanir');

    putenv('AI_API_KEY=');
    putenv('AI_BASE_URL=');

    // GitHub sürüm bildirimi: yerel sahte yayın akışı, otomatik kurulum yok.
    $oldFeedUrl = $GLOBALS['config']['update_feed_url'] ?? null;
    $GLOBALS['config']['update_feed_url'] = 'http://127.0.0.1:8097/releases.json';
    $releaseCheck = \App\Core\UpdateManager::checkLatest(true);
    check(($releaseCheck['ok'] ?? false) === true && ($releaseCheck['latest'] ?? '') === '9.9.9' && ($releaseCheck['update_available'] ?? false) === true, 'GitHub sürüm akışı yeni sürümü bildirir');
    check(\App\Core\UpdateManager::cachedCheck() !== null && \App\Core\UpdateManager::currentVersion() !== '9.9.9', 'Sürüm bildirimi önbelleğe yazılır, kurulum başlamaz');
    $GLOBALS['config']['update_feed_url'] = 'http://127.0.0.1:1/releases.json';
    $failedCheck = \App\Core\UpdateManager::checkLatest(true);
    check(($failedCheck['ok'] ?? true) === false && ($failedCheck['error'] ?? '') !== '', 'Ulaşılamayan sürüm akışı hata döndürür');
    if ($oldFeedUrl === null) { unset($GLOBALS['config']['update_feed_url']); } else { $GLOBALS['config']['update_feed_url'] = $oldFeedUrl; }
}

if (is_resource($process)) {
    foreach ($pipes as $pipe) {
        fclose($pipe);
    }
    if (DIRECTORY_SEPARATOR === '\\') {
        $pid = (int) (proc_get_status($process)['pid'] ?? 0);
        if ($pid > 0) {
            @exec('taskkill /F /T /PID ' . $pid . ' > NUL 2>&1');
        }
    } else {
        proc_terminate($process);
    }
    proc_close($process);
}
@unlink($feedDir . '/feed.xml');
@unlink($feedDir . '/article.md');
@unlink($feedDir . '/releases.json');
@rmdir($feedDir);

// Security: iframe gömme alan adı ve izin listesi.
$allowedEmbed = \App\Core\Security::sanitizeHtml('<iframe src="https://www.youtube.com/embed/x" allow="fullscreen picture-in-picture"></iframe>');
check(str_contains($allowedEmbed, 'src="https://www.youtube.com/embed/x"'), 'İzinli iframe src korunur');
check(str_contains($allowedEmbed, 'allow="fullscreen picture-in-picture"'), 'İzinli iframe izinleri korunur');
$rejectedSimilar = \App\Core\Security::sanitizeHtml('<iframe src="https://youtube.com.ornek.com/embed/x"></iframe>');
check(!str_contains($rejectedSimilar, 'youtube.com.ornek.com'), 'Benzer alan adlı iframe reddedilir');
$rejectedHttp = \App\Core\Security::sanitizeHtml('<iframe src="http://www.youtube.com/embed/x"></iframe>');
check(!str_contains($rejectedHttp, 'http://www.youtube.com/embed/x'), 'HTTP iframe src reddedilir');
$rejectedAllow = \App\Core\Security::sanitizeHtml('<iframe src="https://www.youtube.com/embed/x" allow="camera"></iframe>');
check(!str_contains($rejectedAllow, 'camera'), 'İzin listesinde olmayan allow reddedilir');
check(\App\Core\Security::isAllowedEmbedHost('www.youtube.com') === true, 'İzinli host kabul edilir');
check(\App\Core\Security::isAllowedEmbedHost('youtube.com.ornek.com') === false, 'Benzer host reddedilir');
check(\App\Core\Security::isSafeIframeAllow('fullscreen; camera') === false, 'Karma izin listesi reddedilir');
$rejectedBackslash = \App\Core\Security::sanitizeHtml('<iframe src="https://evil.com\\@www.youtube.com/embed/x"></iframe>');
check(!str_contains($rejectedBackslash, 'evil.com') && !str_contains($rejectedBackslash, 'youtube.com'), 'Ters egik cizgili ve @ iceren iframe src reddedilir');

// HttpClient yanıt boyutu: varsayılan istek 2 MB, özel sınırla 10 MB'a kadar indirme.
$httpDir = sys_get_temp_dir() . '/tamio-http-test-' . getmypid();
@mkdir($httpDir, 0777, true);
file_put_contents($httpDir . '/big.bin', str_repeat('H', 2500 * 1024));
$httpPort = 18000 + (getmypid() % 500);
$httpProc = proc_open(
    escapeshellarg(PHP_BINARY) . ' -S 127.0.0.1:' . $httpPort . ' -t ' . escapeshellarg($httpDir),
    [0 => ['pipe', 'r'], 1 => ['file', $httpDir . '/srv.log', 'w'], 2 => ['file', $httpDir . '/srv.err', 'w']],
    $httpPipes,
    $httpDir
);
$httpReady = false;
for ($i = 0; $i < 40; $i++) {
    $probe = @fsockopen('127.0.0.1', $httpPort, $errno, $errstr, 0.2);
    if (is_resource($probe)) {
        fclose($probe);
        $httpReady = true;
        break;
    }
    usleep(50000);
}
if ($httpReady) {
    $httpUrl = 'http://127.0.0.1:' . $httpPort . '/big.bin';
    check(\App\Core\HttpClient::get($httpUrl, 5, 0) === null, 'Genel HttpClient isteği 2 MB üzerindeki yanıtı reddeder');
    $httpBig = \App\Core\HttpClient::get($httpUrl, 5, 0, 10 * 1024 * 1024);
    check(is_string($httpBig) && strlen($httpBig) === 2500 * 1024, 'HttpClient özel sınırla (10 MB) büyük yanıtı indirir');
} else {
    check(false, 'HttpClient boyut testi sunucusu başlatılamadı');
}
if (is_resource($httpProc)) {
    @proc_terminate($httpProc);
    @proc_close($httpProc);
}
@unlink($httpDir . '/big.bin');
@unlink($httpDir . '/srv.log');
@unlink($httpDir . '/srv.err');
@rmdir($httpDir);

// Eski içerik temizlemeden sonra ikinci kez değişmeden kalır (tablo, gömme, kod).
$oldVisualHtml = '<h2>Eski başlık</h2><p>Metin <strong>kalın</strong> <em>italik</em> <a href="/ic-link">bağ</a></p><ul><li>Bir</li></ul><blockquote>Alıntı</blockquote><pre><code>&lt;div&gt; kod &lt;/div&gt;</code></pre><figure class="gallery-item"><img src="/uploads/a.jpg" alt="A"></figure><div class="info-box"><strong>Not</strong><p>Metin</p></div><table><thead><tr><th>Başlık</th><th>Değer</th></tr></thead><tbody><tr><td>1</td><td>2</td></tr></tbody></table><iframe src="https://www.youtube.com/embed/abc123" title="Video" allowfullscreen></iframe>';
$visualOnce = \App\Core\Security::sanitizeHtml($oldVisualHtml);
$visualTwice = \App\Core\Security::sanitizeHtml($visualOnce);
check($visualOnce === $visualTwice && str_contains($visualOnce, '<table>') && str_contains($visualOnce, 'youtube.com/embed/abc123') && str_contains($visualOnce, '<pre><code>'), 'Eski içerik tablo, gömme ve kodla temizlendikten sonra değişmeden kalır');
check(str_contains($visualOnce, 'gallery-item') && str_contains($visualOnce, 'info-box'), 'Eski içerikteki izinli blok sınıfları korunur');

// PageCache: statik __TAMIO_CSP_NONCE__ degistirilmez ve cookie_consent cache anahtarini ayirir.
unset($_COOKIE['cookie_consent']);
$_SERVER['REQUEST_URI'] = '/cache-consent-test';
$cacheKeyOff = \App\Core\PageCache::key();
$_COOKIE['cookie_consent'] = '1';
$cacheKeyOn = \App\Core\PageCache::key();
unset($_COOKIE['cookie_consent']);
check($cacheKeyOff !== $cacheKeyOn, 'PageCache anahtari cookie_consent durumunu ayirir');
$liveNonce = \App\Core\Security::nonce();
\App\Core\PageCache::set($cacheKeyOff, '<script nonce="' . $liveNonce . '">ok()</script><span>__TAMIO_CSP_NONCE__</span>', 60);
$cachedOut = \App\Core\PageCache::get($cacheKeyOff);
check(is_string($cachedOut) && str_contains($cachedOut, 'nonce="' . $liveNonce . '"') && str_contains($cachedOut, '<span>__TAMIO_CSP_NONCE__</span>'), 'PageCache statik __TAMIO_CSP_NONCE__ ifadesini canli nonce ile degistirmez');
check(is_file($tmpStorage . '/cache/pages/' . $cacheKeyOff . '.html') && !is_file(dirname(__DIR__) . '/storage/cache/pages/' . $cacheKeyOff . '.html'), 'PageCache önbelleği storage_dir altına yazar, gerçek storage/cache kullanılmaz');
\App\Core\PageCache::forgetUrl('/cache-consent-test');
unset($_COOKIE['cookie_consent']);
$_SERVER['REQUEST_URI'] = '/ara?q=merhaba&bilinmeyen=1';
check(\App\Core\PageCache::key() === null, 'PageCache bilinmeyen sorgu parametreli isteği kaydetmez');
$_SERVER['REQUEST_URI'] = '/ara?utm_source=haber';
check(\App\Core\PageCache::key() === null, 'PageCache izlenme parametresini bilinmeyen sayar ve kaydetmez');
$_SERVER['REQUEST_URI'] = '/ara?q=merhaba';
$knownKey = \App\Core\PageCache::key();
$_SERVER['REQUEST_URI'] = '/ara?q=dunya';
$otherKnownKey = \App\Core\PageCache::key();
check(is_string($knownKey) && is_string($otherKnownKey) && $knownKey !== $otherKnownKey, 'PageCache bilinen arama parametresini anahtara katar ve değere göre ayırır');
$pruneKeys = [];
for ($pruneIndex = 0; $pruneIndex < 4; $pruneIndex++) {
    $pruneKey = md5('tamio-prune-' . $pruneIndex);
    $pruneKeys[] = $pruneKey;
    \App\Core\PageCache::set($pruneKey, str_repeat('p', 3 * 1024 * 1024));
    @touch($tmpStorage . '/cache/pages/' . $pruneKey . '.html', time() - 1000 + $pruneIndex);
}
$pruneTotal = 0;
foreach (glob($tmpStorage . '/cache/pages/*.html') ?: [] as $pruneFile) {
    $pruneTotal += (int) filesize($pruneFile);
}
check($pruneTotal <= \App\Core\PageCache::MAX_TOTAL_BYTES, 'PageCache toplam boyutu sınırı aşmaz');
check(!is_file($tmpStorage . '/cache/pages/' . $pruneKeys[0] . '.html') && is_file($tmpStorage . '/cache/pages/' . $pruneKeys[3] . '.html'), 'PageCache sınır aşılınca en eski dosyayı temizler, yeni dosyayı korur');

// Tema özelleştirme: palet varsayılanı, eski ayarların taşınması ve tema başına JSON.
check(\App\Core\Theme::customizeDefaults('minimal')['font'] === 'sans', 'Sans-serif paletli temanın varsayılan yazı tipi sans olur');
check(\App\Core\Theme::customizeDefaults('dergi')['font'] === 'serif', 'Serif paletli temanın varsayılan yazı tipi serif olur');
check(\App\Core\Theme::customizeDefaults('atlas')['colors']['brand'] === '#1f6f54' && \App\Core\Theme::customizeDefaults('atlas')['font'] === 'serif', 'Atlas temasının varsayılan renk ve yazı tipi paletinden gelir');
\App\Core\Settings::setMany([
    'active_theme' => 'minimal',
    'theme_brand' => '#123456',
    'theme_radius' => '9',
    'theme_custom_css' => '.eski { color: red; }',
]);
$legacy = \App\Core\Theme::customizeOverrides('minimal');
check(($legacy['colors']['brand'] ?? '') === '#123456' && $legacy['radius'] === '9' && $legacy['custom_css'] === '.eski { color: red; }', 'Eski ortak ayarlar etkin temaya taşınır');
\App\Core\Theme::setCustomize('minimal', ['colors' => ['brand' => '#abcdef'], 'radius' => '5', 'font' => 'serif', 'custom_css' => '.yeni { color: blue; }']);
check(\App\Core\Settings::get('theme_brand') === '' && \App\Core\Settings::get('theme_customize_minimal') !== '', 'Tema kaydı eski ayarları siler ve tema bazlı JSON saklar');
check(\App\Core\Theme::customizeOverrides('minimal')['colors']['brand'] === '#abcdef', 'Tema ayarı kaydedildiği temadan okunur');
check(\App\Core\Theme::customizeOverrides('gece')['colors'] === [] && \App\Core\Theme::customizeOverrides('gece')['radius'] === '', 'Başka tema eski ayarlardan ve komşu tema kaydından etkilenmez');

// SMTP e-posta: yerel sahte SMTP sunucusuyla AUTH LOGIN ve teslim; hata günlüğü.
$mailDir = sys_get_temp_dir() . '/tamio-mail-test-' . getmypid();
@mkdir($mailDir, 0777, true);
$smtpPortFile = $mailDir . '/smtp.port';
$smtpMessageFile = $mailDir . '/smtp.message';
$smtpDescriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
$smtpProcess = proc_open(
    PHP_BINARY . ' ' . escapeshellarg(__DIR__ . '/fake-smtp.php') . ' ' . escapeshellarg($smtpPortFile) . ' ' . escapeshellarg($smtpMessageFile),
    $smtpDescriptors,
    $smtpPipes
);
$smtpPort = 0;
for ($i = 0; $i < 40; $i++) {
    if (is_file($smtpPortFile) && (int) trim((string) file_get_contents($smtpPortFile)) > 0) {
        $smtpPort = (int) trim((string) file_get_contents($smtpPortFile));
        break;
    }
    usleep(50000);
}
check($smtpPort > 0, 'Yerel sahte SMTP sunucusu başlar');
putenv('TAMIO_STORAGE_DIR=' . $mailDir);
\App\Core\Settings::setMany([
    'smtp_host' => '127.0.0.1',
    'smtp_port' => (string) $smtpPort,
    'smtp_encryption' => 'none',
    'smtp_user' => 'kullanici',
    'smtp_password' => 'SmtpTestSifre!42',
    'smtp_from_email' => 'site@example.com',
    'smtp_from_name' => 'Tamio Test',
]);
$smtpResult = \App\Core\Mailer::sendTest('alici@example.com');
$smtpMessage = is_file($smtpMessageFile) ? (string) file_get_contents($smtpMessageFile) : '';
check($smtpResult['ok'] === true && $smtpResult['error'] === '', 'SMTP ayarıyla test e-postası gönderilir');
check(str_contains($smtpMessage, 'Subject: Tamio SMTP testi') && str_contains($smtpMessage, 'To: <alici@example.com>') && str_contains($smtpMessage, 'From: "Tamio Test" <site@example.com>'), 'SMTP iletisi alıcı, gönderen ve konu başlıklarını taşır');
check(str_contains($smtpMessage, 'Bu, Tamio yönetim panelinden gönderilen bir test e-postasıdır.'), 'SMTP iletisi gövdesi teslim edilir');
check(!str_contains($smtpMessage, 'SmtpTestSifre!42'), 'SMTP şifresi ileti içeriğine yazılmaz');
\App\Core\Settings::set('smtp_port', '1');
$smtpFail = \App\Core\Mailer::sendTest('alici@example.com');
$smtpLog = is_file($mailDir . '/mail-error.log') ? (string) file_get_contents($mailDir . '/mail-error.log') : '';
check($smtpFail['ok'] === false && $smtpFail['error'] !== '', 'SMTP bağlantı hatası kullanıcıya bildirilir');
check(str_contains($smtpLog, 'stage=smtp') && !str_contains($smtpLog, 'SmtpTestSifre!42'), 'SMTP hatası günlüğe yazılır, şifre yazılmaz');
check(\App\Core\Mailer::recentErrors() !== [], 'Son e-posta hataları panel için okunur');
$injection = \App\Core\Mailer::sendTest("alici@example.com\r\nBcc: kotu@example.com");
check($injection['ok'] === false, 'Başlık enjeksiyonu içeren alıcı reddedilir');
\App\Core\Settings::set('smtp_host', '');
check(\App\Core\Mailer::smtpConfigured() === false, 'SMTP sunucusu boşsa mail() yolu seçilir');
if (is_resource($smtpProcess)) {
    proc_terminate($smtpProcess);
    proc_close($smtpProcess);
}
putenv('TAMIO_STORAGE_DIR');
@array_map('unlink', glob($mailDir . '/*') ?: []);
@rmdir($mailDir);

// Kurulum sınıfı regresyonları (web sihirbazı ve seed.php aynı sınıfı kullanır).
$installTmp = sys_get_temp_dir() . '/tamio-install-bot-' . getmypid();
@mkdir($installTmp, 0775, true);
putenv('TAMIO_STORAGE_DIR=' . $installTmp);
$installer = new \App\Core\Installer(dirname(__DIR__), [
    'db_path' => $installTmp . '/database.sqlite',
    'upload_dir' => $installTmp . '/uploads',
]);
check(!$installer->isInstalled(), 'Kurulum sınıfı boş klasörü kurulu saymaz');
$requirementKeys = array_column($installer->requirements(), 'key');
foreach (['php', 'pdo_sqlite', 'fts5', 'gd', 'mbstring', 'dom', 'curl', 'storage_write', 'uploads_write'] as $requiredKey) {
    check(in_array($requiredKey, $requirementKeys, true), 'Kurulum gereksinimleri ' . $requiredKey . ' maddesini içerir');
}
$installKey = $installer->ensureInstallKey();
check(is_string($installKey) && preg_match('/^[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $installKey) === 1, 'Kurulum kodu rastgele ve okunaklı biçimde üretilir');
check(is_file($installer->keyPath()) && $installer->verifyInstallKey(strtolower(str_replace('-', '', (string) $installKey))), 'Kurulum kodu dosyadan doğrulanır (tire ve küçük harf hoş görülür)');
check(!$installer->verifyInstallKey('YANLIS-KOD'), 'Yanlış kurulum kodu reddedilir');
for ($i = 0; $i < \App\Core\Installer::MAX_KEY_ATTEMPTS; $i++) {
    $installer->recordKeyFailure('127.0.0.1');
}
check(!$installer->keyAttemptStatus('127.0.0.1')['allowed'], 'Kurulum kodunda deneme sınırı vardır');
check(\App\Core\Installer::passwordProblem('admin123', 'admin') !== null, 'Zayıf yönetici şifresi reddedilir');
check(\App\Core\Installer::passwordProblem('GucluSifre!2026', 'admin') === null, 'Güçlü yönetici şifresi kabul edilir');
check(\App\Core\Installer::passwordProblem('GucluSifre!2026', 'guclu') !== null, 'Kullanıcı adı içeren şifre reddedilir');
$siteCheck = $installer->validateSiteInput(['site_title' => 'Alt Site', 'site_url' => 'https://ornek.com/tamio/', 'timezone' => 'Europe/Istanbul']);
check($siteCheck['errors'] === [] && $siteCheck['values']['site_url'] === 'https://ornek.com/tamio', 'Alt klasör site adresi normalize edilir');
check($installer->validateSiteInput(['site_title' => 'Site', 'site_url' => 'ftp://ornek.com', 'timezone' => 'Europe/Istanbul'])['errors'] !== [], 'Geçersiz site adresi reddedilir');
$adminCheck = $installer->validateAdminInput(['admin_username' => 'admin', 'admin_email' => 'admin@example.com', 'admin_password' => 'GucluSifre!2026', 'admin_password_confirm' => 'GucluSifre!2026']);
check($adminCheck['errors'] === [] && password_verify('GucluSifre!2026', $adminCheck['values']['admin_password_hash']), 'Yönetici girdisi şifre özetiyle doğrulanır');
check(!str_contains($adminCheck['values']['admin_password_hash'], 'GucluSifre!2026'), 'Yönetici şifresi düz metin olarak tutulmaz');
$installer->clearKeyFailures('127.0.0.1');
putenv('TAMIO_STORAGE_DIR');
@array_map('unlink', glob($installTmp . '/*') ?: []);
@rmdir($installTmp . '/uploads');
@rmdir($installTmp);

// Post::counts yayındaki sayfaları 'published' yazı sayısına katmaz.
$baseCounts = \App\Models\Post::counts();
$pageBase = [
    'type' => 'page',
    'title' => 'Sayfa Sayılmaz',
    'slug' => '',
    'excerpt' => '',
    'content' => '<p>Sayfa içeriği.</p>',
    'category_id' => null,
    'status' => 'published',
    'featured_image' => '',
    'seo_title' => '',
    'seo_description' => '',
    'source_url' => '',
    'published_at' => date('Y-m-d H:i:s', time() - 120),
];
$pageBase['slug'] = \App\Models\Post::uniqueSlug('sayfa-sayilmaz');
$countPageId = \App\Models\Post::create($pageBase);
$afterPage = \App\Models\Post::counts();
check($afterPage['published'] === $baseCounts['published'], 'Post::counts published sayfaları saymaz');
$afterPageTotal = $afterPage['pages'];
check($afterPageTotal === $baseCounts['pages'] + 1, 'Post::counts sayfa sayısını artırır');

$postBase = $pageBase;
$postBase['type'] = 'post';
$postBase['title'] = 'Manşet Test Yazısı';
$postBase['slug'] = \App\Models\Post::uniqueSlug('manset-test-yazisi');
$postBase['featured_image'] = '/uploads/manset-test.jpg';
$postBase['is_headline'] = 1;
$headlineId = \App\Models\Post::create($postBase);
$afterPost = \App\Models\Post::counts();
check($afterPost['published'] === $baseCounts['published'] + 1, 'Post::counts published yazıyı sayar');
$headline = \App\Models\Post::headline();
check(is_array($headline) && (int) $headline['id'] === $headlineId, 'Manşet yazısı Post::headline ile döner');
check((string) ($headline['featured_image'] ?? '') === '/uploads/manset-test.jpg', 'Manşet yazısının görseli döner');

$draftBase = $postBase;
$draftBase['title'] = 'Taslak Manşet';
$draftBase['slug'] = \App\Models\Post::uniqueSlug('taslak-manset');
$draftBase['status'] = 'draft';
$draftHeadlineId = \App\Models\Post::create($draftBase);
check((int) (\App\Models\Post::headline()['id'] ?? 0) === $headlineId, 'Taslaktaki manşet yazısı ana sayfada gösterilmez');

$headlineRow = \App\Models\Post::find($headlineId);
if (is_array($headlineRow)) {
    $headlineRow['is_headline'] = 0;
    \App\Models\Post::update($headlineId, $headlineRow);
}
check(\App\Models\Post::headline() === null, 'Manşet seçeneği kaldırılınca manşet kalmaz');

// Medya kırpma doğrulamaları (dosya yazmadan reddedilen durumlar).
$cropInvalidPath = \App\Models\Media::crop('/uploads/../../disarida.png', 0.1, 0.1, 0.5, 0.5);
check($cropInvalidPath[0] === null && $cropInvalidPath[1] !== null, 'Medya kırpma yükleme dışındaki yolu reddeder');
$cropInvalidRatios = \App\Models\Media::crop('/uploads/yok.png', 0.1, 0.1, 0.5, 0.5);
check($cropInvalidRatios[0] === null && $cropInvalidRatios[1] !== null, 'Medya kırpma olmayan dosyayı reddeder');

// Deprecation regresyonları: PHP 8.3+ uyumlu çağrılar.
$auditSrc = (string) file_get_contents(dirname(__DIR__) . '/src/Controllers/AuditAdminController.php');
check(str_contains($auditSrc, ", ',', '\"', '')"), 'fputcsv açık escape parametresiyle çağrılır');
$mediaSrc = (string) file_get_contents(dirname(__DIR__) . '/src/Models/Media.php');
check(!str_contains($mediaSrc, 'imagedestroy('), 'Media.php imagedestroy kullanmaz');
$dbSrc = (string) file_get_contents(dirname(__DIR__) . '/src/Core/Database.php');
check(str_contains($dbSrc, "class_exists('Pdo") && str_contains($dbSrc, 'sqliteCreateFunction'), 'Database.php Pdo\\Sqlite varsa yeni APIyi, yoksa eski APIyi kullanır');
@unlink($tmpDb);
$botRmrf = static function (string $dir) use (&$botRmrf): void {
    if (!is_dir($dir)) {
        return;
    }
    foreach (scandir($dir) ?: [] as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $dir . '/' . $item;
        is_dir($path) ? $botRmrf($path) : @unlink($path);
    }
    @rmdir($dir);
};
$botRmrf($tmpStorage);
echo "\n";
exit($failures === 0 ? 0 : 1);
