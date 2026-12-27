<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$port = 8099;
$tmp = sys_get_temp_dir() . '/tamio-test-' . getmypid();
if (!is_dir($tmp)) {
    mkdir($tmp, 0777, true);
}
$uploads = $tmp . '/uploads';
if (!is_dir($uploads)) {
    mkdir($uploads, 0777, true);
}
$dbPath = $tmp . '/database.sqlite';

$env = array_merge(getenv() ?: [], [
    'DB_PATH' => $dbPath,
    'APP_URL' => "http://127.0.0.1:{$port}",
    'APP_ENV' => 'local',
    'APP_DEBUG' => '1',
    'ADMIN_USERNAME' => 'admin',
    'ADMIN_PASSWORD' => 'admin123',
    'ADMIN_EMAIL' => 'admin@example.com',
]);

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

function http_request(string $method, string $url, ?string $body = null, string $cookie = ''): array
{
    $parts = parse_url($url);
    $host = $parts['host'] ?? '127.0.0.1';
    $port = $parts['port'] ?? 80;
    $path = ($parts['path'] ?? '/');
    if (isset($parts['query'])) {
        $path .= '?' . $parts['query'];
    }
    $fp = @fsockopen($host, $port, $errno, $errstr, 5);
    if (!is_resource($fp)) {
        return [0, '', '', ''];
    }
    $request = $method . ' ' . $path . " HTTP/1.1\r\n";
    $request .= 'Host: ' . $host . "\r\n";
    if ($cookie !== '') {
        $request .= 'Cookie: ' . $cookie . "\r\n";
    }
    if ($body !== null) {
        $request .= "Content-Type: application/x-www-form-urlencoded\r\n";
        $request .= 'Content-Length: ' . strlen($body) . "\r\n";
    }
    $request .= "Connection: close\r\n\r\n";
    if ($body !== null) {
        $request .= $body;
    }
    fwrite($fp, $request);
    $response = '';
    while (!feof($fp)) {
        $response .= fgets($fp, 4096);
    }
    fclose($fp);

    $chunks = explode("\r\n\r\n", $response, 2);
    $head = $chunks[0] ?? '';
    $body = $chunks[1] ?? '';
    $status = 0;
    if (preg_match('#^HTTP/\S+\s+(\d+)#', $head, $m)) {
        $status = (int) $m[1];
    }
    $setCookie = '';
    if (preg_match('/Set-Cookie:\s*tamio_session=([^;]+)/i', $head, $m)) {
        $setCookie = $m[1];
    }
    $location = '';
    if (preg_match('/Location:\s*(.+)/i', $head, $m)) {
        $location = trim($m[1]);
    }
    return [$status, $body, $setCookie, $location];
}


function http_upload(string $url, string $fileName, string $fileContent, string $csrfToken, string $cookie): array
{
    $parts = parse_url($url);
    $host = $parts['host'] ?? '127.0.0.1';
    $port = $parts['port'] ?? 80;
    $path = ($parts['path'] ?? '/');
    if (isset($parts['query'])) {
        $path .= '?' . $parts['query'];
    }
    $fp = @fsockopen($host, $port, $errno, $errstr, 5);
    if (!is_resource($fp)) {
        return [0, '', '', ''];
    }
    $boundary = '----TamioTest' . bin2hex(random_bytes(8));
    $body = '';
    $body .= "--{$boundary}\r\n";
    $body .= "Content-Disposition: form-data; name=\"_token\"\r\n\r\n";
    $body .= $csrfToken . "\r\n";
    $body .= "--{$boundary}\r\n";
    $body .= "Content-Disposition: form-data; name=\"file\"; filename=\"{$fileName}\"\r\n";
    $body .= "Content-Type: text/markdown\r\n\r\n";
    $body .= $fileContent . "\r\n";
    $body .= "--{$boundary}--\r\n";

    $request = "POST {$path} HTTP/1.1\r\n";
    $request .= "Host: {$host}\r\n";
    if ($cookie !== '') {
        $request .= "Cookie: {$cookie}\r\n";
    }
    $request .= "Content-Type: multipart/form-data; boundary={$boundary}\r\n";
    $request .= "Content-Length: " . strlen($body) . "\r\n";
    $request .= "Connection: close\r\n\r\n";
    $request .= $body;
    fwrite($fp, $request);
    $response = '';
    while (!feof($fp)) {
        $response .= fgets($fp, 4096);
    }
    fclose($fp);

    $chunks = explode("\r\n\r\n", $response, 2);
    $head = $chunks[0] ?? '';
    $body = $chunks[1] ?? '';
    $status = 0;
    if (preg_match('#^HTTP/\S+\s+(\d+)#', $head, $m)) {
        $status = (int) $m[1];
    }
    $setCookie = '';
    if (preg_match('/Set-Cookie:\s*tamio_session=([^;]+)/i', $head, $m)) {
        $setCookie = $m[1];
    }
    $location = '';
    if (preg_match('/Location:\s*(.+)/i', $head, $m)) {
        $location = trim($m[1]);
    }
    return [$status, $body, $setCookie, $location];
}

function csrf_token(string $html): string
{
    if (preg_match('/name="_token" value="([^"]+)"/', $html, $m)) {
        return $m[1];
    }
    return '';
}

function stop_process($proc): void
{
    if (!is_resource($proc)) {
        return;
    }
    $pid = (int) (proc_get_status($proc)['pid'] ?? 0);
    if (DIRECTORY_SEPARATOR === '\\' && $pid > 0) {
        // Windows'ta proc_terminate yerleşik PHP sunucusunu her zaman kapatmaz.
        @exec('taskkill /F /T /PID ' . $pid . ' > NUL 2>&1');
    } else {
        @proc_terminate($proc);
    }
    @proc_close($proc);
}

$seedCmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/database/seed.php');
$seedProc = proc_open($seedCmd, [
    0 => ['pipe', 'r'],
    1 => ['file', $tmp . '/seed.log', 'w'],
    2 => ['file', $tmp . '/seed.err', 'w'],
], $pipes, $root, $env);
if (!is_resource($seedProc)) {
    fwrite(STDERR, "Seed süreci başlatılamadı.\n");
    exit(1);
}
fclose($pipes[0]);
$seedStatus = proc_close($seedProc);
if ($seedStatus !== 0) {
    fwrite(STDERR, "Seed başarısız. Detay: " . $tmp . "/seed.err\n");
    exit(1);
}

$serverCmd = escapeshellarg(PHP_BINARY)
    . ' -S 127.0.0.1:' . $port
    . ' -t ' . escapeshellarg($root . '/public')
    . ' ' . escapeshellarg($root . '/public/router.php');
$serverProc = proc_open($serverCmd, [
    0 => ['pipe', 'r'],
    1 => ['file', $tmp . '/server.log', 'w'],
    2 => ['file', $tmp . '/server.err', 'w'],
], $pipes, $root, $env);
if (!is_resource($serverProc)) {
    fwrite(STDERR, "Sunucu başlatılamadı.\n");
    exit(1);
}
fclose($pipes[0]);

$ready = false;
for ($i = 0; $i < 50; $i++) {
    [$status] = http_request('GET', "http://127.0.0.1:{$port}/");
    if ($status !== 0) {
        $ready = true;
        break;
    }
    usleep(100000);
}
if (!$ready) {
    fwrite(STDERR, "Sunucu yanıt vermedi. Detay: " . $tmp . "/server.err\n");
    stop_process($serverProc);
    exit(1);
}

$base = "http://127.0.0.1:{$port}";

[$status, $body] = http_request('GET', $base . '/');
check($status === 200, 'Ana sayfa 200 döner');

[$status, $body] = http_request('GET', $base . '/sitemap.xml');
check($status === 200 && str_contains($body, '<loc>'), 'sitemap.xml geçerli ve adres içerir');

[$status, $body] = http_request('GET', $base . '/robots.txt');
check($status === 200 && str_contains($body, 'User-agent') && str_contains($body, 'GPTBot'), 'robots.txt AI bot izinlerini içerir');

[$status, $body] = http_request('GET', $base . '/llms.txt');
check($status === 200 && str_contains($body, '.md'), 'llms.txt Markdown bağlantıları içerir');

[$status, $body] = http_request('GET', $base . '/php-ile-hafif-cms-nasil-kurulur.md');
check($status === 200 && str_contains($body, 'PHP ile Hafif'), 'Yazı Markdown çıktısı döner');

[$status, $body, $cookie] = http_request('GET', $base . '/admin/login');
$loginToken = csrf_token($body);
[$status, $body, $cookie, $location] = http_request('POST', $base . '/admin/login', http_build_query([
    'username' => 'admin',
    'password' => 'admin123',
    '_token' => $loginToken,
]), 'tamio_session=' . $cookie);
check($status === 302 && str_contains($location, '/admin'), 'Yönetici girişi başarılı');
$sessionCookie = 'tamio_session=' . ($cookie !== '' ? $cookie : '');

[$status, $body] = http_request('GET', $base . '/admin', null, $sessionCookie);
check($status === 200, 'Panel oturumla açılır');

[$status, $body] = http_request('POST', $base . '/admin/posts', http_build_query([
    'title' => 'CSRF Test',
    'content' => '<p>test</p>',
]), $sessionCookie);
check($status === 419, 'CSRF belirteci olmayan istek reddedilir (419)');

[$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
$formToken = csrf_token($body);
$title = 'Otomatik Test Yazısı ' . time();
[$status, $body, $c, $location] = http_request('POST', $base . '/admin/posts', http_build_query([
    'title' => $title,
    'slug' => '',
    'excerpt' => '',
    'content' => '<p>Otomatik test içeriği.</p>',
    'status' => 'draft',
    '_token' => $formToken,
]), $sessionCookie);
check($status === 302, 'Yeni yazı oluşturulur');

if (preg_match('#/admin/posts/(\d+)/edit#', $location, $m)) {
    $postId = (int) $m[1];
    [$status, $body] = http_request('GET', $base . '/admin/posts', null, $sessionCookie);
    check(str_contains($body, $title), 'Oluşturulan yazı listede görünür');

    [$status, $body] = http_request('GET', $base . "/admin/posts/{$postId}/edit", null, $sessionCookie);
    $deleteToken = csrf_token($body);
    [$status, $body, $c2, $loc] = http_request('POST', $base . "/admin/posts/{$postId}/delete", http_build_query([
        '_token' => $deleteToken,
    ]), $sessionCookie);
    check($status === 302, 'Yazı silinir');

    [$status, $body] = http_request('GET', $base . '/admin/posts', null, $sessionCookie);
    check(!str_contains($body, $title), 'Silinen yazı listeden kalkar');

    // Çöpe taşınan bir yazının slug'ı yeni yazıda tekrar kullanılmamalı (UNIQUE kısıtı).
    [$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
    $newToken = csrf_token($body);
    $dupSlug = 'cop-slug-testi';
    [$status, $body, $c, $loc] = http_request('POST', $base . '/admin/posts', http_build_query([
        'title' => 'Çöp Slug Testi',
        'slug' => $dupSlug,
        'content' => '<p>Çöp testi.</p>',
        'status' => 'draft',
        '_token' => $newToken,
    ]), $sessionCookie);
    check($status === 302, 'Slug çakışma testi için yazı oluşturulur');
    if (preg_match('#/admin/posts/(\d+)/edit#', $loc, $m)) {
        $trashId = (int) $m[1];
        [$status, $body] = http_request('GET', $base . '/admin/posts/' . $trashId . '/edit', null, $sessionCookie);
        $trashToken = csrf_token($body);
        http_request('POST', $base . '/admin/posts/' . $trashId . '/delete', http_build_query([
            '_token' => $trashToken,
        ]), $sessionCookie);
        [$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
        $newToken = csrf_token($body);
        [$status, $body, $c, $loc] = http_request('POST', $base . '/admin/posts', http_build_query([
            'title' => 'Çöp Slug Testi',
            'slug' => $dupSlug,
            'content' => '<p>Yeni yazı.</p>',
            'status' => 'draft',
            '_token' => $newToken,
        ]), $sessionCookie);
        check($status === 302, 'Çöpteki slug ile yeni yazı oluşturulabilir');
    } else {
        check(false, 'Slug çakışma testi yazısının kimliği alınamadı');
    }
} else {
    check(false, 'Oluşturulan yazının kimliği alınamadı');
}

// ---- Yeni özellik duman testleri ----
[$status, $body] = http_request('GET', $base . '/admin/icerik', null, $sessionCookie);
check($status === 200, 'İçerik aktar sayfası açılır');

[$status, $body] = http_request('GET', $base . '/admin/kullanicilar', null, $sessionCookie);
check($status === 200, 'Kullanıcılar sayfası açılır');

[$status, $body] = http_request('GET', $base . '/admin/denetim', null, $sessionCookie);
check($status === 200, 'Denetim günlüğü sayfası açılır');

[$status, $body] = http_request('GET', $base . '/admin/icerik/disari-aktar', null, $sessionCookie);
check($status === 200 && str_contains($body, 'posts'), 'İçerik dışa aktarımı JSON döner');

// Rol kapısı: author kullanıcısı ayarlar sayfasına erişemez.
[$status, $body] = http_request('GET', $base . '/admin/kullanicilar', null, $sessionCookie);
$ut = csrf_token($body);
$uname = 'authtest' . time();
[$status, $body] = http_request('POST', $base . '/admin/kullanicilar', http_build_query([
    'username' => $uname,
    'email' => $uname . '@example.com',
    'password' => 'password123',
    'role' => 'author',
    '_token' => $ut,
]), $sessionCookie);
check($status === 302, 'Author kullanıcı oluşturulur');

[$status, $body, $cookie] = http_request('GET', $base . '/admin/login');
$lt = csrf_token($body);
[$status, $body, $ac, $loc] = http_request('POST', $base . '/admin/login', http_build_query([
    'username' => $uname,
    'password' => 'password123',
    '_token' => $lt,
]), 'tamio_session=' . $cookie);
$authorCookie = 'tamio_session=' . ($ac !== '' ? $ac : '');
[$status, $body] = http_request('GET', $base . '/admin/ayarlar', null, $authorCookie);
check($status === 403, 'Author kullanıcısı ayarlar sayfasına erişemez (403)');

[$status, $body] = http_request('GET', $base . '/admin/posts', null, $authorCookie);
check($status === 200, 'Author kullanıcısı yazı listesini görebilir');


// ---- Yorum, analitik ve içe aktarım testleri ----
$slug = 'php-ile-hafif-cms-nasil-kurulur';
[$status, $body] = http_request('GET', $base . '/' . $slug, null, $sessionCookie);
$ct = csrf_token($body);
[$status, $body, $c, $loc] = http_request('POST', $base . '/' . $slug . '/yorum', http_build_query([
    'author_name' => 'Test Yorumcu',
    'author_email' => 'test@example.com',
    'content' => 'Test yorumu icerigi',
    '_token' => $ct,
]), $sessionCookie);

[$status, $body] = http_request('GET', $base . '/' . $slug . '?yanit=1#yorumlar', null, $sessionCookie);
$ct2 = csrf_token($body);
[$status, $body, $c, $loc] = http_request('POST', $base . '/' . $slug . '/yorum', http_build_query([
    'author_name' => 'Test Yorumcu 2',
    'content' => 'Yanit yorumu',
    'parent_id' => '1',
    '_token' => $ct2,
]), $sessionCookie);
check($status === 302, 'Yanıt yorumu gönderimi yönlendirme döner');

[$status, $body] = http_request('GET', $base . '/admin', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Toplam'), 'Analitik özeti panelde görünür');

[$status, $body] = http_request('GET', $base . '/admin/icerik', null, $sessionCookie);
$it = csrf_token($body);
$md = "# İçe Aktarılan Test

Bu bir test içeriğidir.";
[$status, $body, $c, $loc] = http_upload($base . '/admin/icerik/ice-aktar', 'import.md', $md, $it, $sessionCookie);
check($status === 302, 'İçerik içe aktarımı yönlendirme döner');

// ---- Yönlendirme ve güvenlik regresyonları ----
[$status, $body] = http_request('GET', $base . '/admin/kategoriler', null, $sessionCookie);
$catToken = csrf_token($body);
[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/kategoriler', http_build_query([
    'name' => 'Regresyon Kategori',
    'description' => '',
    '_token' => $catToken,
]), $sessionCookie);
check($status === 302 && str_contains($loc, '/admin/kategoriler'), 'Kategori oluşturma doğru sayfaya yönlendirir');

[$status, $body] = http_request('GET', $base . '/admin/reklamlar', null, $sessionCookie);
$adToken = csrf_token($body);
[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/reklamlar', http_build_query([
    '_token' => $adToken,
    'adsense_publisher' => '',
    'ads_txt_extra' => '',
]), $sessionCookie);
check($status === 302 && str_contains($loc, '/admin/reklamlar'), 'Reklam ayarları doğru sayfaya yönlendirir');

[$status, $body] = http_request('GET', $base . '/admin/icerik', null, $sessionCookie);
$it = csrf_token($body);
$evilMd = "# XSS Test\n\n<p>Guvenli</p><script>alert(1)</script><a href=\"javascript:alert(1)\">tikla</a>";
[$status, $body, $c, $loc] = http_upload($base . '/admin/icerik/ice-aktar', 'xss.md', $evilMd, $it, $sessionCookie);
check($status === 302, 'Zararlı HTML içeren dosya içe aktarılır');
[$status, $body] = http_request('GET', $base . '/admin/posts?durum=draft', null, $sessionCookie);
check(!str_contains($body, '<script>alert(1)') && !str_contains($body, 'javascript:alert'), 'İçe aktarımdaki betik ve javascript: bağlantısı temizlenir');

[$status, $body] = http_request('GET', $base . '/admin/eklentiler', null, $sessionCookie);
$pt = csrf_token($body);
http_request('POST', $base . '/admin/eklentiler/etkinlestir', http_build_query([
    'slug' => '../config',
    '_token' => $pt,
]), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/admin/eklentiler', null, $sessionCookie);
check(!str_contains($body, '../config'), 'Eklenti slug path traversal reddedilir');

[$status, $body] = http_request('GET', $base . '/admin/webhooks', null, $sessionCookie);
$wt = csrf_token($body);
http_request('POST', $base . '/admin/webhooks', http_build_query([
    'url' => 'file:///etc/passwd',
    'event' => 'post.created',
    '_token' => $wt,
]), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/admin/webhooks', null, $sessionCookie);
check(!str_contains($body, 'file:///etc/passwd'), 'file:// webhook adresi reddedilir');

[$status, $body] = http_request('GET', $base . '/admin/posts', null, $sessionCookie);
check($status === 200 && preg_match('/<script nonce="[A-Za-z0-9+\/=]+">/', $body) === 1, 'Yönetici satır içi betikleri CSP nonce taşır');

[$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
check(
    $status === 200
    && str_contains($body, 'assets/js/editor.js')
    && preg_match('/<script(?![^>]*\bsrc=)[^>]*>/i', $body) !== 1,
    'Editör harici JS kullanır ve satır içi betik içermez'
);

// ---- SEO analiz ucunda yöntem ve CSRF zorunluluğu ----
[$status, $body] = http_request('GET', $base . '/admin/seo/analyze?title=Test', null, $sessionCookie);
check(in_array($status, [404, 405], true), 'SEO analiz GET isteğini kabul etmez');

[$status, $body] = http_request('POST', $base . '/admin/seo/analyze', http_build_query([
    'title' => 'CSRF testi',
    'content' => '<p>CSRF testi içeriği</p>',
]), $sessionCookie);
check($status === 419, 'SEO analiz CSRF belirteci olmayan isteği reddeder (419)');

[$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
$analyzet = csrf_token($body);
[$status, $body] = http_request('POST', $base . '/admin/seo/analyze', http_build_query([
    'title' => 'Tamio CMS rehberi',
    'content' => '<p>Tamio CMS hakkında ayrıntılı bir rehber.</p>',
    'focus_keyword' => 'tamio',
    '_token' => $analyzet,
]), $sessionCookie);
$analysis = json_decode((string) $body, true);
check(
    $status === 200 && is_array($analysis) && isset($analysis['score']) && is_array($analysis['checks']),
    'SEO analiz geçerli CSRF ile JSON döner'
);

[$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
check(
    $status === 200 && str_contains($body, 'data-editor-key="post-new"') && str_contains($body, 'data-analyze-url'),
    'Editör veri nitelikleri (taslak anahtarı ve analiz ucu) doğru basılır'
);
check(
    str_contains($body, 'data-upload-url')
    && str_contains($body, 'data-media-list-url')
    && str_contains($body, 'id="link-dialog"')
    && str_contains($body, 'id="media-dialog"')
    && str_contains($body, 'class="publish-bar"')
    && str_contains($body, 'data-content-drop')
    && str_contains($body, 'data-featured-drop')
    && str_contains($body, 'id="publish-summary"')
    && str_contains($body, 'id="upload-progress"')
    && str_contains($body, 'id="content-wordcount"'),
    'Editör yeni arayüz elemanlarını basar (yükleme + kütüphane ucu, diyaloglar, yayın çubuğu, bırakma alanları, kelime sayacı)'
);

[$status, $body, $cookies, $location] = http_request('POST', $base . '/admin/posts', http_build_query([
    'title' => 'Zamanlanmış taslak',
    'slug' => 'zamanlanmis-taslak',
    'excerpt' => 'Yerel taslak testi',
    'content' => '<p>Yerel taslak için içerik.</p>',
    'status' => 'draft',
    '_token' => $analyzet,
]), $sessionCookie);
check(
    $status === 302 && is_string($location) && str_contains($location, '/edit?saved='),
    'Başarılı kayıt yönlendirmesi saved zaman damgası taşır'
);
if (is_string($location) && preg_match('#/admin/posts/(\d+)/edit#', $location, $savedMatch)) {
    [$status, $body] = http_request('GET', $base . $location, null, $sessionCookie);
    check(
        $status === 200 && preg_match('/data-saved-at="(\d{9,})"/', $body) === 1,
        'Düzenleme sayfası saved zaman damgasını editöre iletir'
    );
    check(
        !str_contains($body, 'style="display:inline;"'),
        'Sürüm panelinde gömülü <form> kullanılmaz (geçersiz HTML önlemi)'
    );
    if (str_contains($body, 'Sürüm geçmişi')) {
        check(
            str_contains($body, 'data-revision-restore'),
            'Sürüm geri yükleme düğmesi bağımsız form niteliğiyle basılır'
        );
    }
    $savedPostId = (int) $savedMatch[1];
    http_request('POST', $base . '/admin/posts/' . $savedPostId . '/delete', http_build_query([
        '_token' => csrf_token($body),
    ]), $sessionCookie);
}

// ---- Medya JSON yükleme ucu ----
[$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
$mediaToken = csrf_token($body);
[$status, $body] = http_request('POST', $base . '/admin/medya/yukle/json', http_build_query([
    '_token' => $mediaToken,
]), $sessionCookie);
$mediaJson = json_decode((string) $body, true);
check(
    $status === 422 && is_array($mediaJson) && ($mediaJson['ok'] ?? false) === false,
    'Medya JSON yükleme boş istekte 422 döner'
);

[$status, $body] = http_request('POST', $base . '/admin/medya/yukle/json', http_build_query([
    '_token' => 'yanlis-belirteci',
]), $sessionCookie);
check($status === 419, 'Medya JSON yükleme geçersiz CSRF belirtecini reddeder');

// ---- Medya kütüphane listesi (editör görsel seçici) ----
[$status, $body] = http_request('GET', $base . '/admin/medya/liste/json', null, $sessionCookie);
$listJson = json_decode((string) $body, true);
check(
    $status === 200 && is_array($listJson) && ($listJson['ok'] ?? false) === true
        && isset($listJson['items']) && is_array($listJson['items']),
    'Medya kütüphane listesi oturumla JSON döner'
);
[$status, $body] = http_request('GET', $base . '/admin/medya/liste/json');
check(in_array($status, [302, 401, 403], true), 'Medya kütüphane listesi oturum gerektirir');

// ---- Rate limiting duman testi ----
[$status, $body] = http_request('GET', $base . '/' . $slug, null, $sessionCookie);
$rlt = csrf_token($body);
$lastStatus = 0;
for ($i = 0; $i < 6; $i++) {
    [$status, $body, $c, $loc] = http_request('POST', $base . '/' . $slug . '/yorum', http_build_query([
        'author_name' => 'RL User ' . $i,
        'content' => 'Rate limit test yorumu ' . $i,
        '_token' => $rlt,
    ]), $sessionCookie);
    $lastStatus = $status;
}
check($lastStatus === 302, 'Rate limit aşıldığında da yönlendirme döner');

stop_process($serverProc);

@unlink($tmp . '/database.sqlite');
@unlink($tmp . '/seed.log');
@unlink($tmp . '/seed.err');
@unlink($tmp . '/server.log');
@unlink($tmp . '/server.err');
@rmdir($tmp . '/uploads');
@rmdir($tmp);

echo "\n";
if ($failures === 0) {
    echo "Tüm testler başarılı.\n";
    exit(0);
}
echo "{$failures} test başarısız.\n";
exit(1);
