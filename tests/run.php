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
$backupDir = $tmp . '/backups';
$backupsBefore = array_fill_keys(glob($backupDir . '/tamio-*.sqlite') ?: [], true);

$env = array_merge(getenv() ?: [], [
    'DB_PATH' => $dbPath,
    'APP_URL' => "http://127.0.0.1:{$port}",
    'APP_ENV' => 'local',
    'APP_DEBUG' => '1',
    'ADMIN_USERNAME' => 'admin',
    'ADMIN_PASSWORD' => 'GucluSifre!2026',
    'TAMIO_STORAGE_DIR' => $tmp,
    'ADMIN_EMAIL' => 'admin@example.com',
    'UPLOADS_DIR' => $uploads,
    'CRON_KEY' => 'gece-test-cron-anahtari-2026',
    'PHP_CLI_SERVER_WORKERS' => '4',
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

function http_request(string $method, string $url, ?string $body = null, string $cookie = '', string $extraHeaders = ''): array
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
    if ($extraHeaders !== '') {
        $request .= $extraHeaders;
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


function http_multipart(string $url, array $fields, string $fileField, string $fileName, string $fileContent, string $cookie): array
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
    foreach ($fields as $name => $value) {
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Disposition: form-data; name=\"" . $name . "\"\r\n\r\n";
        $body .= (string) $value . "\r\n";
    }
    $body .= "--{$boundary}\r\n";
    $body .= "Content-Disposition: form-data; name=\"" . $fileField . "\"; filename=\"" . $fileName . "\"\r\n";
    $body .= "Content-Type: image/png\r\n\r\n";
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
preg_match('/<script type="application\/ld\+json" nonce="([^"]+)"/', $body, $firstNonce);
[$status, $cachedHome] = http_request('GET', $base . '/');
preg_match('/<script type="application\/ld\+json" nonce="([^"]+)"/', $cachedHome, $secondNonce);
check($status === 200 && isset($firstNonce[1], $secondNonce[1]) && $firstNonce[1] !== $secondNonce[1], 'Public cache refreshes CSP nonces per request');
$cacheFilesBefore = count(glob($tmp . '/cache/pages/*.html') ?: []);
[$status] = http_request('GET', $base . '/?bilinmeyen_parametre=1');
check($status === 200 && count(glob($tmp . '/cache/pages/*.html') ?: []) === $cacheFilesBefore, 'Bilinmeyen parametreli istek sayfa önbelleğine yazılmaz');
[$status, $searchBody] = http_request('GET', $base . '/ara?q=PHP');
check($status === 200 && str_contains($searchBody, 'PHP'), 'Bilinen arama parametresiyle önbellek çalışır');

[$status, $body] = http_request('GET', $base . '/sitemap.xml');
check($status === 200 && str_contains($body, '<loc>'), 'sitemap.xml geçerli ve adres içerir');

[$status, $body] = http_request('GET', $base . '/robots.txt');
check($status === 200 && str_contains($body, 'User-agent') && str_contains($body, 'GPTBot'), 'robots.txt AI bot izinlerini içerir');

[$status, $body] = http_request('GET', $base . '/llms.txt');
check($status === 200 && str_contains($body, '.md'), 'llms.txt Markdown bağlantıları içerir');

[$status, $body] = http_request('GET', $base . '/php-ile-hafif-cms-nasil-kurulur.md');
check($status === 200 && str_contains($body, 'PHP ile Hafif'), 'Yazı Markdown çıktısı döner');

[$status, $body] = http_request('GET', $base . '/php-ile-hafif-cms-nasil-kurulur');
check($status === 200 && substr_count($body, 'rel="canonical"') === 1 && str_contains($body, 'BlogPosting'), 'Yazı sayfası tek canonical ve BlogPosting JSON-LD üretir');
[$status, $commentPageA, $commentCookieA] = http_request('GET', $base . '/php-ile-hafif-cms-nasil-kurulur');
[$status, $commentPageB, $commentCookieB] = http_request('GET', $base . '/php-ile-hafif-cms-nasil-kurulur');
check($status === 200 && $commentCookieA !== $commentCookieB && csrf_token($commentPageA) !== csrf_token($commentPageB), 'Public comment forms keep session-specific CSRF tokens');
[$status, $body] = http_request('GET', $base . '/llms-full.txt');
check($status === 200 && str_contains($body, 'PHP ile Hafif'), 'Tam LLM metni yayımlanmış yazı içeriğini içerir');

[$status, $body, $cookie] = http_request('GET', $base . '/admin/login');
$loginToken = csrf_token($body);
[$status, $body, $cookie, $location] = http_request('POST', $base . '/admin/login', http_build_query([
    'username' => 'admin',
    'password' => 'GucluSifre!2026',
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
$editorTitlePos = strpos($body, 'id="title"');
$editorContentPos = strpos($body, 'id="content"');
$editorPublishPos = strpos($body, 'class="publish-bar"');
$editorAiPos = strpos($body, 'ai-writer-panel');
check($editorTitlePos !== false && $editorContentPos !== false && $editorPublishPos !== false
    && $editorTitlePos < $editorPublishPos && $editorContentPos < $editorPublishPos,
    'Editörde başlık ve içerik yayın ayarlarından önce gelir');
check($editorAiPos === false || $editorAiPos > $editorContentPos, 'AI kutusu başlık ve içerikten sonra gelir');
check(str_contains($body, 'name="is_headline"'), 'Yazı formunda manşet seçeneği vardır');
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

[$status, $body] = http_request('GET', $base . '/admin/saglik/icerik', null, $sessionCookie);
check($status === 200 && str_contains($body, 'İçerik Sağlığı'), 'İçerik sağlık raporu açılır');
[$status, $body] = http_request('GET', $base . '/admin/saglik/medya', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Medya Erişilebilirliği'), 'Medya erişilebilirlik raporu açılır');
[$status, $body] = http_request('GET', $base . '/admin/baglantilar', null, $sessionCookie);
check($status === 200 && str_contains($body, 'cron ile yapılır'), 'Bağlantı denetimi kuyruğu arayüzü açılır');
[$status, $body] = http_request('GET', $base . '/admin/yedekler', null, $sessionCookie);
check($status === 200, 'Yedek yönetimi ekranı açılır');
[$status, $body] = http_request('GET', $base . '/admin/mesajlar', null, $sessionCookie);
check($status === 200 && str_contains($body, 'İletişim Mesajları'), 'İletişim mesajları ekranı açılır');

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
[$status, $body] = http_request('GET', $base . '/admin/menuler', null, $authorCookie);
check($status === 403, 'Author kullanıcısı menü yönetimi sayfasına erişemez (403)');
[$status, $body] = http_request('GET', $base . '/admin/pages', null, $authorCookie);
check($status === 403, 'Author kullanıcısı sayfalar yönetimine erişemez (403)');
[$status, $body] = http_request('GET', $base . '/admin/mesajlar', null, $authorCookie);
check($status === 403, 'Author kullanıcısı iletişim mesajlarına erişemez (403)');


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

[$status, $body] = http_request('GET', $base . '/admin/icerik', null, $sessionCookie);
$jsonImportToken = csrf_token($body);
$jsonImport = json_encode(['posts' => [
    [
        'type' => 'post',
        'title' => 'JSON İçe Aktarım Yazısı',
        'slug' => 'json-ice-aktarim-yazisi',
        'status' => 'draft',
        'content' => '<p>JSON içeriği.</p><script>alert(1)</script>',
    ],
    [
        'type' => 'page',
        'title' => 'JSON İçe Aktarım Sayfası',
        'slug' => 'json-ice-aktarim-sayfasi',
        'status' => 'draft',
        'content' => '<p>Sayfa içeriği.</p>',
    ],
]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
[$status, $body, $c, $loc] = http_upload($base . '/admin/icerik/ice-aktar', 'tamio-import.json', (string) $jsonImport, $jsonImportToken, $sessionCookie);
check($status === 200 && str_contains($body, 'JSON İçe Aktarım Yazısı'), 'JSON import displays a preview before saving');
[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/icerik/ice-aktar/onayla', http_build_query(['_token' => csrf_token($body)]), $sessionCookie);
check($status === 302 && str_contains((string) $loc, '/admin/posts'), 'JSON import saves after confirmation');
[$status, $body] = http_request('GET', $base . '/admin/icerik/disari-aktar', null, $sessionCookie);
check($status === 200 && str_contains($body, 'JSON İçe Aktarım Yazısı') && str_contains($body, 'JSON İçe Aktarım Sayfası') && !str_contains($body, '<script>alert(1)'), 'JSON içe aktarımı yazı ve sayfaları temizleyerek kaydeder');

[$status, $body] = http_request('GET', $base . '/admin/ara?q=' . rawurlencode('JSON İçe Aktarım Yazısı'), null, $sessionCookie);
check($status === 200 && str_contains($body, 'JSON İçe Aktarım Yazısı'), 'Yönetici araması içe aktarılan yazıyı bulur');

// ---- Paket 4: WordPress WXR içe aktarma (önizleme, parça, devam, kopya, 301, XXE, görsel) ----
$wxrPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=');
[$status, $body] = http_request('GET', $base . '/admin/medya', null, $sessionCookie);
$wxrMediaToken = csrf_token($body);
[$status, $body, $c, $loc] = http_multipart($base . '/admin/medya/yukle/json', ['_token' => $wxrMediaToken], 'featured_image', 'wxr-source.png', $wxrPng, $sessionCookie);
$wxrUpload = json_decode((string) $body, true);
$wxrImagePath = is_array($wxrUpload) ? (string) ($wxrUpload['path'] ?? '') : '';
check($status === 200 && str_starts_with($wxrImagePath, '/uploads/'), 'WXR testi için kaynak görsel yüklenir');
$wxrImageUrl = $base . $wxrImagePath;
$wxrEsc = htmlspecialchars($wxrImageUrl, ENT_QUOTES | ENT_XML1, 'UTF-8');
$wxrXml = '<?xml version="1.0" encoding="UTF-8"?>'
    . '<rss version="2.0" xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:wfw="http://wellformedweb.org/CommentAPI/" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:wp="http://wordpress.org/export/1.2/">'
    . '<channel><title>Eski Site</title><link>https://eski.example</link>'
    . '<wp:author><wp:author_login>jane</wp:author_login><wp:author_email>jane@example.com</wp:author_email><wp:author_display_name>Jane Doe</wp:author_display_name></wp:author>'
    . '<item><title>WXR Yazı</title><link>https://eski.example/2023/05/wxr-yazi/</link><dc:creator>jane</dc:creator><guid isPermaLink="false">https://eski.example/?p=101</guid>'
    . '<content:encoded><![CDATA[<p>Merhaba WXR</p><script>alert(1)</script><a href="javascript:alert(2)">tıkla</a><img src="' . $wxrEsc . '" alt="inline">]]></content:encoded>'
    . '<excerpt:encoded><![CDATA[WXR özet]]></excerpt:encoded>'
    . '<wp:post_id>101</wp:post_id><wp:post_date>2023-05-10 15:00:00</wp:post_date><wp:post_date_gmt>2023-05-10 12:00:00</wp:post_date_gmt><wp:post_name>wxr-yazi</wp:post_name><wp:status>publish</wp:status><wp:post_type>post</wp:post_type>'
    . '<category domain="category" nicename="kategori-bir"><![CDATA[Kategori Bir]]></category><category domain="post_tag" nicename="etiket-bir"><![CDATA[Etiket Bir]]></category>'
    . '<wp:postmeta><wp:meta_key>_thumbnail_id</wp:meta_key><wp:meta_value>500</wp:meta_value></wp:postmeta>'
    . '<wp:comment><wp:comment_id>1</wp:comment_id><wp:comment_author>Ziyaretçi</wp:comment_author><wp:comment_author_email>ziyaretci@example.com</wp:comment_author_email><wp:comment_content><![CDATA[İlk WXR yorumu]]></wp:comment_content><wp:comment_approved>1</wp:comment_approved><wp:comment_date_gmt>2023-05-11 08:00:00</wp:comment_date_gmt><wp:comment_parent>0</wp:comment_parent><wp:comment_type></wp:comment_type></wp:comment>'
    . '<wp:comment><wp:comment_id>2</wp:comment_id><wp:comment_author>Yanıtlayan</wp:comment_author><wp:comment_content><![CDATA[İkinci WXR yorumu]]></wp:comment_content><wp:comment_approved>0</wp:comment_approved><wp:comment_date_gmt>2023-05-12 09:00:00</wp:comment_date_gmt><wp:comment_parent>1</wp:comment_parent><wp:comment_type></wp:comment_type></wp:comment>'
    . '</item>'
    . '<item><title>WXR Sayfa</title><link>https://eski.example/eski-sayfa/</link><dc:creator>jane</dc:creator><content:encoded><![CDATA[<p>WXR sayfa içeriği</p>]]></content:encoded><wp:post_id>102</wp:post_id><wp:post_date_gmt>2023-04-01 10:00:00</wp:post_date_gmt><wp:post_name>wxr-sayfa</wp:post_name><wp:status>publish</wp:status><wp:post_type>page</wp:post_type></item>'
    . '<item><title>WXR Görsel</title><guid>https://eski.example/img.png</guid><wp:post_id>500</wp:post_id><wp:post_type>attachment</wp:post_type><wp:status>inherit</wp:status><wp:attachment_url>' . $wxrEsc . '</wp:attachment_url><wp:postmeta><wp:meta_key>_wp_attachment_image_alt</wp:meta_key><wp:meta_value>WXR görsel</wp:meta_value></wp:postmeta></item>'
    . '</channel></rss>';
[$status, $body] = http_request('GET', $base . '/admin/icerik', null, $sessionCookie);
$wxrToken = csrf_token($body);
[$status, $body, $c, $loc] = http_multipart($base . '/admin/icerik/wxr/onizleme', ['_token' => $wxrToken], 'wxr_file', 'deneme.xml', $wxrXml, $sessionCookie);
parse_str((string) parse_url((string) $loc, PHP_URL_QUERY), $wxrQuery);
$wxrJob = (string) ($wxrQuery['job'] ?? '');
check($status === 302 && str_contains((string) $loc, '/admin/icerik/wxr?job=') && $wxrJob !== '', 'WXR dosyası önizleme işi oluşturur');
[$status, $body] = http_request('GET', $base . '/admin/icerik/wxr?job=' . $wxrJob, null, $sessionCookie);
check($status === 200 && str_contains($body, 'WordPress (WXR) aktarımı: Önizleme') && str_contains($body, 'WXR Yazı') && str_contains($body, 'WXR Sayfa'), 'WXR önizlemesi içerik listesini gösterir');
$wxrProbe = new PDO('sqlite:' . $dbPath);
check((int) $wxrProbe->query("SELECT COUNT(*) FROM posts WHERE slug IN ('wxr-yazi', 'wxr-sayfa')")->fetchColumn() === 0, 'WXR önizlemesi veritabanına yazmaz');
$wxrProbe = null;
$wxrLockHandle = @fopen($tmp . '/imports/' . $wxrJob . '/.lock', 'c');
if (is_resource($wxrLockHandle) && flock($wxrLockHandle, LOCK_EX)) {
    $wxrBusyToken = csrf_token($body);
    http_request('POST', $base . '/admin/icerik/wxr/isle', http_build_query(['_token' => $wxrBusyToken, 'job' => $wxrJob]), $sessionCookie);
    [$status, $body] = http_request('GET', $base . '/admin/icerik/wxr?job=' . $wxrJob, null, $sessionCookie);
    check($status === 200 && str_contains($body, 'başka bir istekte işleniyor') && str_contains($body, 'WordPress (WXR) aktarımı: Önizleme'), 'WXR parçası aynı anda ikinci kez işlenmez');
    flock($wxrLockHandle, LOCK_UN);
    fclose($wxrLockHandle);
} else {
    check(false, 'WXR kilit dosyası açılamadı');
}
$wxrStepToken = csrf_token($body);
[$status, $loc, , $wxrLoc] = http_request('POST', $base . '/admin/icerik/wxr/isle', http_build_query(['_token' => $wxrStepToken, 'job' => $wxrJob]), $sessionCookie);
check($status === 302 && str_contains((string) $wxrLoc, '/admin/icerik/wxr?job=' . $wxrJob), 'WXR ilk parça işleme yönlendirir');
[$status, $body] = http_request('GET', $base . '/admin/icerik/wxr?job=' . $wxrJob, null, $sessionCookie);
check($status === 200 && str_contains($body, '2 / 3') && str_contains($body, 'Sonraki parçayı işle'), 'WXR parça parça işlenir ve kaldığı yerden devam düğmesi görünür');
$wxrStateAfterFirst = json_decode((string) @file_get_contents($tmp . '/imports/' . $wxrJob . '/state.json'), true);
check(is_array($wxrStateAfterFirst) && (int) ($wxrStateAfterFirst['chunk_size'] ?? 0) > 2, 'WXR parça boyutu hızlı işlenen parçadan sonra büyür');
check(str_contains($body, 'role="progressbar"') && str_contains($body, 'data-wxr-pause') && str_contains($body, 'data-wxr-form'), 'WXR ekranı ilerleme çubuğu, duraklat düğmesi ve otomatik ilerleme formu içerir');
[$status, $body] = http_request('GET', $base . '/admin/icerik', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Yarım kalan WXR aktarımı') && str_contains($body, 'deneme.xml'), 'Yarım kalan WXR aktarımı içerik sayfasından sürdürülebilir');
[$status, $body] = http_request('GET', $base . '/admin/icerik/wxr?job=' . $wxrJob, null, $sessionCookie);
$wxrStepToken = csrf_token($body);
http_request('POST', $base . '/admin/icerik/wxr/isle', http_build_query(['_token' => $wxrStepToken, 'job' => $wxrJob]), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/admin/icerik/wxr?job=' . $wxrJob, null, $sessionCookie);
check($status === 200 && str_contains($body, 'WordPress (WXR) aktarımı: Tamamlandı') && str_contains($body, 'Oluşturulan: 2'), 'WXR aktarımı ikinci parçada tamamlanır');
$wxrProbe = new PDO('sqlite:' . $dbPath);
$wxrPost = $wxrProbe->query("SELECT p.*, u.username AS author_username, c.name AS category_name FROM posts p LEFT JOIN users u ON u.id = p.author_id LEFT JOIN categories c ON c.id = p.category_id WHERE p.slug = 'wxr-yazi'")->fetch(PDO::FETCH_ASSOC);
$wxrPage = $wxrProbe->query("SELECT * FROM posts WHERE slug = 'wxr-sayfa'")->fetch(PDO::FETCH_ASSOC);
$wxrComments = $wxrProbe->query("SELECT * FROM comments WHERE post_id = " . (int) ($wxrPost['id'] ?? 0) . ' ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
$wxrRedirect1 = $wxrProbe->query("SELECT * FROM redirects WHERE old_path = '/2023/05/wxr-yazi'")->fetch(PDO::FETCH_ASSOC);
$wxrRedirect2 = $wxrProbe->query("SELECT * FROM redirects WHERE old_path = '/eski-sayfa'")->fetch(PDO::FETCH_ASSOC);
$wxrTag = $wxrProbe->query("SELECT t.name FROM tags t JOIN post_tags pt ON pt.tag_id = t.id WHERE pt.post_id = " . (int) ($wxrPost['id'] ?? 0))->fetchColumn();
$wxrProbe = null;
check(is_array($wxrPost) && $wxrPost['status'] === 'published' && $wxrPost['published_at'] === '2023-05-10 12:00:00' && $wxrPost['author_username'] === 'jane' && $wxrPost['category_name'] === 'Kategori Bir' && $wxrTag === 'Etiket Bir', 'WXR yazı, yazar, kategori, etiket ve tarih aktarılır');
$wxrContent = (string) ($wxrPost['content'] ?? '');
check(str_contains($wxrContent, 'Merhaba WXR') && !str_contains($wxrContent, '<script') && !str_contains($wxrContent, 'javascript:') && str_contains($wxrContent, '/uploads/'), 'WXR HTML temizlenir ve içerik görseli yüklenen medyaya bağlanır');
$wxrFeatured = (string) ($wxrPost['featured_image'] ?? '');
check(str_starts_with($wxrFeatured, '/uploads/') && is_file($uploads . substr($wxrFeatured, strlen('/uploads'))), 'WXR öne çıkan görseli HttpClient denetiminden geçip medyaya kaydedilir');
check(is_array($wxrPage) && $wxrPage['status'] === 'published' && $wxrPage['published_at'] === '2023-04-01 10:00:00', 'WXR sayfası tarihiyle aktarılır');
check(count($wxrComments) === 2 && $wxrComments[0]['status'] === 'approved' && $wxrComments[0]['created_at'] === '2023-05-11 08:00:00' && (int) $wxrComments[1]['parent_id'] === (int) $wxrComments[0]['id'] && $wxrComments[1]['status'] === 'pending', 'WXR yorumları onay durumu, tarih ve yanıt bağlantısıyla aktarılır');
check(is_array($wxrRedirect1) && $wxrRedirect1['new_path'] === '/wxr-yazi' && (int) $wxrRedirect1['status_code'] === 301 && is_array($wxrRedirect2) && $wxrRedirect2['new_path'] === '/wxr-sayfa', 'WXR eski adreslerden 301 yönlendirme oluşturur');
[$status, $body, , $wxrRedirectLocation] = http_request('GET', $base . '/2023/05/wxr-yazi');
check($status === 301 && str_contains((string) $wxrRedirectLocation, '/wxr-yazi'), 'WXR eski yazı adresi 301 ile yeni adrese gider');
[$status, $body, , $wxrRedirectLocation2] = http_request('GET', $base . '/eski-sayfa');
check($status === 301 && str_contains((string) $wxrRedirectLocation2, '/wxr-sayfa'), 'WXR eski sayfa adresi 301 ile yeni adrese gider');

// Aynı WXR dosyası yeniden yüklenince kopya oluşturmaz.
[$status, $body] = http_request('GET', $base . '/admin/icerik', null, $sessionCookie);
$wxrToken2 = csrf_token($body);
[$status, $body, $c, $loc] = http_multipart($base . '/admin/icerik/wxr/onizleme', ['_token' => $wxrToken2], 'wxr_file', 'deneme.xml', $wxrXml, $sessionCookie);
parse_str((string) parse_url((string) $loc, PHP_URL_QUERY), $wxrQuery2);
$wxrJob2 = (string) ($wxrQuery2['job'] ?? '');
[$status, $body] = http_request('GET', $base . '/admin/icerik/wxr?job=' . $wxrJob2, null, $sessionCookie);
for ($wxrRun = 0; $wxrRun < 4 && (str_contains($body, 'İçe aktarmayı başlat') || str_contains($body, 'Sonraki parçayı işle')); $wxrRun++) {
    $stepToken = csrf_token($body);
    http_request('POST', $base . '/admin/icerik/wxr/isle', http_build_query(['_token' => $stepToken, 'job' => $wxrJob2]), $sessionCookie);
    [$status, $body] = http_request('GET', $base . '/admin/icerik/wxr?job=' . $wxrJob2, null, $sessionCookie);
}
$wxrProbe = new PDO('sqlite:' . $dbPath);
$wxrPostCount = (int) $wxrProbe->query("SELECT COUNT(*) FROM posts WHERE source_url = 'https://eski.example/2023/05/wxr-yazi/'")->fetchColumn();
$wxrSlugCount = (int) $wxrProbe->query("SELECT COUNT(*) FROM posts WHERE slug LIKE 'wxr-yazi%'")->fetchColumn();
$wxrCommentCount = (int) $wxrProbe->query('SELECT COUNT(*) FROM comments WHERE post_id = ' . (int) ($wxrPost['id'] ?? 0))->fetchColumn();
$wxrProbe = null;
check($wxrPostCount === 1 && $wxrSlugCount === 1 && $wxrCommentCount === 2 && str_contains($body, 'Atlanan: 3'), 'WXR aynı dosya yeniden yüklenince kopya yazı ve yorum oluşturmaz');

// Derin ve ters sıralı yorum yanıt zinciri eksiksiz bağlanır.
$deepWxrXml = '<?xml version="1.0" encoding="UTF-8"?>'
    . '<rss version="2.0" xmlns:wp="http://wordpress.org/export/1.2/" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:dc="http://purl.org/dc/elements/1.1/"><channel><title>Derin</title><link>https://eski.example</link>'
    . '<item><title>Derin Yorum Yazısı</title><link>https://eski.example/derin-yorum/</link><dc:creator>admin</dc:creator><content:encoded><![CDATA[<p>Derin yorum</p>]]></content:encoded><wp:post_name>derin-yorum</wp:post_name><wp:status>publish</wp:status><wp:post_type>post</wp:post_type>'
    . '<wp:comment><wp:comment_id>13</wp:comment_id><wp:comment_author>Dort</wp:comment_author><wp:comment_content><![CDATA[Dort]]></wp:comment_content><wp:comment_approved>1</wp:comment_approved><wp:comment_parent>12</wp:comment_parent></wp:comment>'
    . '<wp:comment><wp:comment_id>12</wp:comment_id><wp:comment_author>Uc</wp:comment_author><wp:comment_content><![CDATA[Uc]]></wp:comment_content><wp:comment_approved>1</wp:comment_approved><wp:comment_parent>11</wp:comment_parent></wp:comment>'
    . '<wp:comment><wp:comment_id>11</wp:comment_id><wp:comment_author>Iki</wp:comment_author><wp:comment_content><![CDATA[Iki]]></wp:comment_content><wp:comment_approved>1</wp:comment_approved><wp:comment_parent>10</wp:comment_parent></wp:comment>'
    . '<wp:comment><wp:comment_id>10</wp:comment_id><wp:comment_author>Kok</wp:comment_author><wp:comment_content><![CDATA[Kok]]></wp:comment_content><wp:comment_approved>1</wp:comment_approved><wp:comment_parent>0</wp:comment_parent></wp:comment>'
    . '</item></channel></rss>';
[$status, $body] = http_request('GET', $base . '/admin/icerik', null, $sessionCookie);
$deepToken = csrf_token($body);
[$status, $body, $c, $loc] = http_multipart($base . '/admin/icerik/wxr/onizleme', ['_token' => $deepToken], 'wxr_file', 'derin.xml', $deepWxrXml, $sessionCookie);
parse_str((string) parse_url((string) $loc, PHP_URL_QUERY), $deepQuery);
$deepJob = (string) ($deepQuery['job'] ?? '');
[$status, $body] = http_request('GET', $base . '/admin/icerik/wxr?job=' . $deepJob, null, $sessionCookie);
for ($deepRun = 0; $deepRun < 3 && (str_contains($body, 'İçe aktarmayı başlat') || str_contains($body, 'Sonraki parçayı işle')); $deepRun++) {
    http_request('POST', $base . '/admin/icerik/wxr/isle', http_build_query(['_token' => csrf_token($body), 'job' => $deepJob]), $sessionCookie);
    [$status, $body] = http_request('GET', $base . '/admin/icerik/wxr?job=' . $deepJob, null, $sessionCookie);
}
$deepProbe = new PDO('sqlite:' . $dbPath);
$deepRows = $deepProbe->query("SELECT id, content, parent_id FROM comments WHERE post_id = (SELECT id FROM posts WHERE slug = 'derin-yorum') ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$deepProbe = null;
check(count($deepRows) === 4 && (int) ($deepRows[1]['parent_id'] ?? 0) === (int) ($deepRows[0]['id'] ?? -1) && (int) ($deepRows[2]['parent_id'] ?? 0) === (int) ($deepRows[1]['id'] ?? -1) && (int) ($deepRows[3]['parent_id'] ?? 0) === (int) ($deepRows[2]['id'] ?? -1), 'WXR derin yorum yanıtları doğru ebeveyne bağlanır');

// XXE reddedilir.
$wxrProbe = new PDO('sqlite:' . $dbPath);
$wxrCountBefore = (int) $wxrProbe->query('SELECT COUNT(*) FROM posts')->fetchColumn();
$wxrProbe = null;
$xxeXml = '<?xml version="1.0"?><!DOCTYPE rss [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><rss version="2.0" xmlns:wp="http://wordpress.org/export/1.2/" xmlns:content="http://purl.org/rss/1.0/modules/content/"><channel><title>XXE</title><item><title>&xxe;</title><link>https://eski.example/xxe/</link><content:encoded><![CDATA[<p>x</p>]]></content:encoded><wp:post_type>post</wp:post_type><wp:status>publish</wp:status></item></channel></rss>';
[$status, $body] = http_request('GET', $base . '/admin/icerik', null, $sessionCookie);
$xxeToken = csrf_token($body);
[$status, $body, $c, $loc] = http_multipart($base . '/admin/icerik/wxr/onizleme', ['_token' => $xxeToken], 'wxr_file', 'xxe.xml', $xxeXml, $sessionCookie);
check($status === 302 && str_contains((string) $loc, '/admin/icerik'), 'XXE içeren WXR dosyası reddedilir');
[$status, $body] = http_request('GET', $base . '/admin/icerik', null, $sessionCookie);
$wxrProbe = new PDO('sqlite:' . $dbPath);
$wxrCountAfter = (int) $wxrProbe->query('SELECT COUNT(*) FROM posts')->fetchColumn();
$wxrProbe = null;
check(str_contains($body, 'DOCTYPE') && str_contains($body, 'ENTITY') && $wxrCountAfter === $wxrCountBefore && !str_contains($body, 'root:'), 'XXE reddedilir, dosya içeriği sızmaz ve kayıt eklenmez');

// Güvenli olmayan görsel adresi (file://) içe aktarılmaz, site çökmez.
$ssrfXml = '<?xml version="1.0"?><rss version="2.0" xmlns:wp="http://wordpress.org/export/1.2/" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/" xmlns:dc="http://purl.org/dc/elements/1.1/"><channel><title>SSRF</title><link>https://eski.example</link><item><title>WXR Guvenli Gorsel</title><link>https://eski.example/guvenli-gorsel/</link><dc:creator>admin</dc:creator><content:encoded><![CDATA[<p>Görsel denemesi</p>]]></content:encoded><excerpt:encoded><![CDATA[Deneme]]></excerpt:encoded><wp:post_id>701</wp:post_id><wp:post_name>guvenli-gorsel</wp:post_name><wp:status>publish</wp:status><wp:post_type>post</wp:post_type><wp:postmeta><wp:meta_key>_thumbnail_id</wp:meta_key><wp:meta_value>700</wp:meta_value></wp:postmeta></item><item><title>Kotu Gorsel</title><wp:post_id>700</wp:post_id><wp:post_type>attachment</wp:post_type><wp:status>inherit</wp:status><wp:attachment_url>file:///etc/passwd</wp:attachment_url></item></channel></rss>';
[$status, $body] = http_request('GET', $base . '/admin/icerik', null, $sessionCookie);
$ssrfToken = csrf_token($body);
[$status, $body, $c, $loc] = http_multipart($base . '/admin/icerik/wxr/onizleme', ['_token' => $ssrfToken], 'wxr_file', 'ssrf.xml', $ssrfXml, $sessionCookie);
parse_str((string) parse_url((string) $loc, PHP_URL_QUERY), $ssrfQuery);
$ssrfJob = (string) ($ssrfQuery['job'] ?? '');
[$status, $body] = http_request('GET', $base . '/admin/icerik/wxr?job=' . $ssrfJob, null, $sessionCookie);
for ($ssrfRun = 0; $ssrfRun < 4 && (str_contains($body, 'İçe aktarmayı başlat') || str_contains($body, 'Sonraki parçayı işle')); $ssrfRun++) {
    http_request('POST', $base . '/admin/icerik/wxr/isle', http_build_query(['_token' => csrf_token($body), 'job' => $ssrfJob]), $sessionCookie);
    [$status, $body] = http_request('GET', $base . '/admin/icerik/wxr?job=' . $ssrfJob, null, $sessionCookie);
}
$wxrProbe = new PDO('sqlite:' . $dbPath);
$ssrfFeatured = (string) $wxrProbe->query("SELECT featured_image FROM posts WHERE slug = 'guvenli-gorsel'")->fetchColumn();
$wxrProbe = null;
check($ssrfJob !== '' && $ssrfFeatured === '', 'WXR güvenli olmayan görsel adresi (file://) indirilmez');

// WXR tek istekte JSON yanıtıyla ilerler (JavaScript otomatik ilerleme ucu).
$jsonWxrXml = '<?xml version="1.0"?><rss version="2.0" xmlns:wp="http://wordpress.org/export/1.2/" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:dc="http://purl.org/dc/elements/1.1/"><channel><title>JSON</title><link>https://eski.example</link><item><title>JSON WXR Yazısı</title><link>https://eski.example/json-wxr-yazi/</link><dc:creator>admin</dc:creator><content:encoded><![CDATA[<p>JSON ilerleme</p>]]></content:encoded><wp:post_name>json-wxr-yazi</wp:post_name><wp:status>publish</wp:status><wp:post_type>post</wp:post_type></item></channel></rss>';
[$status, $body] = http_request('GET', $base . '/admin/icerik', null, $sessionCookie);
$jsonWxrToken = csrf_token($body);
[$status, $body, $c, $loc] = http_multipart($base . '/admin/icerik/wxr/onizleme', ['_token' => $jsonWxrToken], 'wxr_file', 'json.xml', $jsonWxrXml, $sessionCookie);
parse_str((string) parse_url((string) $loc, PHP_URL_QUERY), $jsonWxrQuery);
$jsonWxrJob = (string) ($jsonWxrQuery['job'] ?? '');
[$status, $body] = http_request('GET', $base . '/admin/icerik/wxr?job=' . $jsonWxrJob, null, $sessionCookie);
$jsonWxrStepToken = csrf_token($body);
[$status, $body] = http_request('POST', $base . '/admin/icerik/wxr/isle', http_build_query(['_token' => $jsonWxrStepToken, 'job' => $jsonWxrJob]), $sessionCookie, "Accept: application/json\r\n");
$jsonWxrResult = json_decode((string) $body, true);
check($status === 200 && is_array($jsonWxrResult) && ($jsonWxrResult['ok'] ?? false) === true && ($jsonWxrResult['state']['stage'] ?? '') === 'done' && (int) ($jsonWxrResult['state']['processed'] ?? 0) === 1, 'WXR parça ucu JSON yanıtıyla tamamlanma durumunu döndürür');

// Görsel indirme sınırı 10 MB'dır: 2 MB üzerindeki geçerli görsel WXR ile içe aktarılır.
$limitDir = $uploads . '/limits';
if (!is_dir($limitDir)) {
    mkdir($limitDir, 0775, true);
}
$bigImageFile = $limitDir . '/big-noise.png';
if (function_exists('imagecreatetruecolor')) {
    $bigImage = imagecreatetruecolor(1000, 1000);
    mt_srand(20261230);
    for ($by = 0; $by < 1000; $by += 2) {
        for ($bx = 0; $bx < 1000; $bx += 2) {
            $color = imagecolorallocate($bigImage, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255));
            imagefilledrectangle($bigImage, $bx, $by, $bx + 1, $by + 1, $color);
        }
    }
    imagepng($bigImage, $bigImageFile, 0);
    imagedestroy($bigImage);
}
$bigImageSize = is_file($bigImageFile) ? (int) filesize($bigImageFile) : 0;
if ($bigImageSize > 2 * 1024 * 1024) {
    $bigUrl = htmlspecialchars($base . '/uploads/limits/big-noise.png', ENT_QUOTES | ENT_XML1, 'UTF-8');
    $bigWxrXml = '<?xml version="1.0"?><rss version="2.0" xmlns:wp="http://wordpress.org/export/1.2/" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:dc="http://purl.org/dc/elements/1.1/"><channel><title>Büyük</title><link>https://eski.example</link><item><title>Büyük Görselli Yazı</title><link>https://eski.example/buyuk-gorsel/</link><dc:creator>admin</dc:creator><content:encoded><![CDATA[<p>Büyük görsel</p>]]></content:encoded><wp:post_name>buyuk-gorsel</wp:post_name><wp:status>publish</wp:status><wp:post_type>post</wp:post_type><wp:postmeta><wp:meta_key>_thumbnail_id</wp:meta_key><wp:meta_value>900</wp:meta_value></wp:postmeta></item><item><title>Büyük Görsel</title><wp:post_id>900</wp:post_id><wp:post_type>attachment</wp:post_type><wp:status>inherit</wp:status><wp:attachment_url>' . $bigUrl . '</wp:attachment_url></item></channel></rss>';
    [$status, $body] = http_request('GET', $base . '/admin/icerik', null, $sessionCookie);
    $bigToken = csrf_token($body);
    [$status, $body, $c, $loc] = http_multipart($base . '/admin/icerik/wxr/onizleme', ['_token' => $bigToken], 'wxr_file', 'buyuk.xml', $bigWxrXml, $sessionCookie);
    parse_str((string) parse_url((string) $loc, PHP_URL_QUERY), $bigQuery);
    $bigJob = (string) ($bigQuery['job'] ?? '');
    [$status, $body] = http_request('GET', $base . '/admin/icerik/wxr?job=' . $bigJob, null, $sessionCookie);
    for ($bigRun = 0; $bigRun < 5 && (str_contains($body, 'İçe aktarmayı başlat') || str_contains($body, 'Sonraki parçayı işle')); $bigRun++) {
        http_request('POST', $base . '/admin/icerik/wxr/isle', http_build_query(['_token' => csrf_token($body), 'job' => $bigJob]), $sessionCookie);
        [$status, $body] = http_request('GET', $base . '/admin/icerik/wxr?job=' . $bigJob, null, $sessionCookie);
    }
    $bigProbe = new PDO('sqlite:' . $dbPath);
    $bigFeatured = (string) $bigProbe->query("SELECT featured_image FROM posts WHERE slug = 'buyuk-gorsel'")->fetchColumn();
    $bigProbe = null;
    check($bigImageSize > 2 * 1024 * 1024 && str_starts_with($bigFeatured, '/uploads/') && is_file($uploads . substr($bigFeatured, strlen('/uploads'))), 'WXR 2 MB üzerindeki görseli 10 MB sınırıyla indirip medyaya kaydeder');
} else {
    check(false, 'Büyük sınır testi görseli üretilemedi');
}
@unlink($bigImageFile);
@rmdir($limitDir);

// ---- Paket 5: Bileşenler (kenar çubuğu + alt alan, sıralama, temizleme) ----
[$status, $body] = http_request('GET', $base . '/admin/bilesenler', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Bileşenler') && str_contains($body, 'Kenar çubuğu') && str_contains($body, 'Alt alan'), 'Bileşenler sayfası açılır');
[$status, $body] = http_request('GET', $base . '/', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Kategoriler') && str_contains($body, 'Popüler Yazılar'), 'Özel bileşen yokken varsayılan kenar çubuğu görünümü korunur');
[$status, $body] = http_request('POST', $base . '/admin/bilesenler/ekle', http_build_query(['area' => 'sidebar', 'type' => 'text', 'title' => 'Yetkisiz', 'text' => 'x']), $sessionCookie);
check($status === 419, 'Bileşen eklemede CSRF koruması vardır');
[$status, $body] = http_request('GET', $base . '/admin/bilesenler', null, $sessionCookie);
$widgetToken = csrf_token($body);
[$status, $body] = http_request('POST', $base . '/admin/bilesenler/ekle', http_build_query(['_token' => $widgetToken, 'area' => 'sidebar', 'type' => 'text', 'title' => 'Özel Metin', 'text' => '<p>Merhaba bileşen</p><script>alert(9)</script>']), $sessionCookie);
check($status === 302, 'Kenar çubuğu metin bileşeni eklenir');
[$status, $body] = http_request('GET', $base . '/', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Özel Metin') && str_contains($body, 'Merhaba bileşen') && !str_contains($body, 'alert(9)') && !str_contains($body, 'Popüler Yazılar'), 'Özel bileşenler varsayılan kenar çubuğunun yerini alır ve metin temizlenir');
[$status, $body] = http_request('GET', $base . '/admin/bilesenler', null, $sessionCookie);
$widgetToken = csrf_token($body);
[$status, $body] = http_request('POST', $base . '/admin/bilesenler/ekle', http_build_query(['_token' => $widgetToken, 'area' => 'sidebar', 'type' => 'latest', 'title' => '', 'text' => '']), $sessionCookie);
$widgetProbe = new PDO('sqlite:' . $dbPath);
$widgetList = json_decode((string) $widgetProbe->query("SELECT value FROM settings WHERE key = 'widgets_sidebar'")->fetchColumn(), true);
$widgetProbe = null;
$latestWidgetId = '';
foreach ((array) $widgetList as $widgetItem) {
    if (is_array($widgetItem) && ($widgetItem['type'] ?? '') === 'latest') {
        $latestWidgetId = (string) ($widgetItem['id'] ?? '');
    }
}
[$status, $body] = http_request('GET', $base . '/admin/bilesenler', null, $sessionCookie);
$widgetToken = csrf_token($body);
http_request('POST', $base . '/admin/bilesenler/tasi', http_build_query(['_token' => $widgetToken, 'area' => 'sidebar', 'id' => $latestWidgetId, 'direction' => 'up']), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/', null, $sessionCookie);
$latestPos = strpos($body, 'Son Yazılar');
$textPos = strpos($body, 'Özel Metin');
check($latestWidgetId !== '' && $latestPos !== false && $textPos !== false && $latestPos < $textPos, 'Bileşen sırası panelden yukarı taşınınca ön yüze yansır');
[$status, $body] = http_request('GET', $base . '/admin/bilesenler', null, $sessionCookie);
$widgetToken = csrf_token($body);
http_request('POST', $base . '/admin/bilesenler/ekle', http_build_query(['_token' => $widgetToken, 'area' => 'footer', 'type' => 'text', 'title' => 'Alt Bileşen', 'text' => 'Alt metin']), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Alt Bileşen') && str_contains($body, 'Alt metin') && str_contains($body, 'footer-widgets'), 'Alt alan bileşeni ön yüz alt bilgide görünür');
[$status, $body] = http_request('GET', $base . '/admin/bilesenler', null, $authorCookie);
check($status === 403, 'Yazar bileşen yönetimine erişemez (403)');

// ---- Paket 6: Özel içerik türleri ve alanlar ----
[$status, $body] = http_request('GET', $base . '/admin/icerik-turleri', null, $sessionCookie);
check($status === 200 && str_contains($body, 'İçerik türleri') && str_contains($body, 'Yeni içerik türü'), 'İçerik türleri sayfası açılır');
$ctToken = csrf_token($body);
[$status, $body] = http_request('GET', $base . '/admin/icerik-turleri', null, $authorCookie);
check($status === 403, 'Yazar içerik türleri yönetimine erişemez (403)');
[$status, $body] = http_request('POST', $base . '/admin/icerik-turleri/ekle', http_build_query(['_token' => $ctToken, 'name' => 'Kitaplar', 'singular' => 'Kitap', 'slug' => 'kitap']), $sessionCookie);
check($status === 302, 'Özel içerik türü oluşturulur');
[$status, $body] = http_request('GET', $base . '/admin/icerik-turleri/alanlar?tur=kitap', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Kitaplar — alanlar'), 'İçerik türü alan sayfası açılır');
$ctToken = csrf_token($body);
$ctFieldDefs = [
    ['key' => 'yazar', 'label' => 'Yazar', 'type' => 'text', 'options' => '', 'required' => '1'],
    ['key' => 'sayfa', 'label' => 'Sayfa sayısı', 'type' => 'number', 'options' => '', 'required' => ''],
    ['key' => 'cikis', 'label' => 'Çıkış tarihi', 'type' => 'date', 'options' => '', 'required' => ''],
    ['key' => 'kapak', 'label' => 'Kapak', 'type' => 'image', 'options' => '', 'required' => ''],
    ['key' => 'baglanti', 'label' => 'Bağlantı', 'type' => 'url', 'options' => '', 'required' => ''],
    ['key' => 'durum', 'label' => 'Durum', 'type' => 'select', 'options' => 'Yeni, Eski', 'required' => '1'],
];
foreach ($ctFieldDefs as $ctFieldDef) {
    http_request('POST', $base . '/admin/icerik-turleri/alanlar/ekle', http_build_query(['_token' => $ctToken, 'tur' => 'kitap'] + $ctFieldDef), $sessionCookie);
}
[$status, $body] = http_request('GET', $base . '/admin/icerik-turleri/alanlar?tur=kitap', null, $sessionCookie);
check($status === 200 && str_contains($body, 'yazar') && str_contains($body, 'durum') && substr_count($body, 'table-action danger') >= 6, 'Metin, sayı, tarih, görsel, bağlantı ve seçim alanları tanımlanır');
[$status, $body] = http_request('GET', $base . '/admin/icerik-turleri/kayit?tur=kitap', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Yeni: Kitap') && str_contains($body, 'name="fields[yazar]"'), 'Özel içerik kayıt formu alanları gösterir');
$ctToken = csrf_token($body);
[$status, $body] = http_request('POST', $base . '/admin/icerik-turleri/kayit', http_build_query(['_token' => $ctToken, 'tur' => 'kitap', 'id' => '0', 'title' => 'Eksik Kayıt', 'content' => '<p>içerik</p>', 'status' => 'published', 'fields' => ['yazar' => '', 'sayfa' => 'abc', 'durum' => 'Yanlış']]), $sessionCookie);
check($status === 422 && str_contains($body, 'zorunludur') && str_contains($body, 'sayı olmalı') && str_contains($body, 'geçersiz seçim'), 'Zorunlu alan, sayı ve seçim doğrulaması çalışır');
[$status, $body] = http_request('GET', $base . '/admin/icerik-turleri/kayit?tur=kitap', null, $sessionCookie);
$ctToken = csrf_token($body);
[$status, $body] = http_request('POST', $base . '/admin/icerik-turleri/kayit', http_build_query(['_token' => $ctToken, 'tur' => 'kitap', 'id' => '0', 'title' => 'Kitap Örneği', 'slug' => 'kitap-ornegi', 'content' => '<p>Kitap açıklaması</p>', 'status' => 'published', 'fields' => ['yazar' => '<b>Yazar</b><script>alert(6)</script>', 'sayfa' => '320', 'cikis' => '2024-05-01', 'kapak' => '/uploads/kapak.png', 'baglanti' => 'https://example.com/kitap', 'durum' => 'Yeni']]), $sessionCookie);
check($status === 302, 'Özel içerik kaydı oluşturulur');
$ctProbe = new PDO('sqlite:' . $dbPath);
$ctEntry = $ctProbe->query("SELECT * FROM posts WHERE slug = 'kitap-ornegi'")->fetch(PDO::FETCH_ASSOC);
$ctValues = $ctProbe->query('SELECT field_key, value FROM post_fields WHERE post_id = ' . (int) ($ctEntry['id'] ?? 0))->fetchAll(PDO::FETCH_KEY_PAIR);
$ctProbe = null;
check(is_array($ctEntry) && $ctEntry['type'] === 'kitap' && $ctEntry['status'] === 'published' && ($ctValues['yazar'] ?? '') === 'Yazar' && ($ctValues['sayfa'] ?? '') === '320' && ($ctValues['cikis'] ?? '') === '2024-05-01' && ($ctValues['durum'] ?? '') === 'Yeni', 'Kayıt özel tür ve alan değerleriyle saklanır, metin alanı temizlenir');
[$status, $body] = http_request('GET', $base . '/tur/kitap', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Kitaplar') && str_contains($body, 'Kitap Örneği'), 'Özel içerik liste sayfası açılır');
[$status, $body] = http_request('GET', $base . '/kitap-ornegi', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Kitap Örneği') && str_contains($body, 'Yazar') && str_contains($body, '320') && str_contains($body, 'entry-fields') && !str_contains($body, 'alert(6)'), 'Özel içerik detay sayfası alanları güvenli gösterir');
[$status, $body] = http_request('GET', $base . '/sitemap.xml', null, $sessionCookie);
check($status === 200 && str_contains($body, '/kitap-ornegi') && str_contains($body, '/tur/kitap'), 'Özel içerik site haritasına eklenir');
[$status, $body] = http_request('GET', $base . '/ara?q=' . rawurlencode('Kitap Örneği'), null, $sessionCookie);
check($status === 200 && str_contains($body, 'Kitap Örneği'), 'Özel içerik aramada bulunur');
[$status, $body] = http_request('GET', $base . '/admin/icerik/disari-aktar', null, $sessionCookie);
check($status === 200 && str_contains($body, '"fields"') && str_contains($body, 'kitap-ornegi') && str_contains($body, '"yazar": "Yazar"'), 'Özel içerik alanlarıyla dışa aktarılır');
$ctProbe = new PDO('sqlite:' . $dbPath);
$ctUserId = (int) $ctProbe->query("SELECT id FROM users WHERE username = 'admin'")->fetchColumn();
$ctApiToken = 'gece-api-token-paket6';
$ctApiStmt = $ctProbe->prepare('INSERT INTO api_tokens (user_id, name, token_hash) VALUES (:uid, :name, :hash)');
$ctApiStmt->execute([':uid' => $ctUserId, ':name' => 'Paket 6 Test', ':hash' => hash('sha256', $ctApiToken)]);
$ctProbe = null;
[$status, $body] = http_request('GET', $base . '/api/icerik/kitap', null, '', "Authorization: Bearer {$ctApiToken}\r\n");
check($status === 200 && str_contains($body, 'Kitap Örneği') && str_contains($body, '"yazar":"Yazar"'), 'Özel içerik API üzerinden alanlarıyla döner');
$ctEditId = (int) ($ctEntry['id'] ?? 0);
$ctEditFields = ['yazar' => 'Yazar', 'sayfa' => '320', 'cikis' => '2024-05-01', 'kapak' => '/uploads/kapak.png', 'baglanti' => 'https://example.com/kitap', 'durum' => 'Yeni'];
[$status, $body] = http_request('GET', $base . '/admin/icerik-turleri/kayit?tur=kitap&id=' . $ctEditId, null, $sessionCookie);
$ctEditToken = csrf_token($body);
[$status, $body] = http_request('POST', $base . '/admin/icerik-turleri/kayit', http_build_query(['_token' => $ctEditToken, 'tur' => 'kitap', 'id' => $ctEditId, 'title' => 'Geçici Değişiklik', 'slug' => 'kitap-ornegi', 'content' => '<p>Yeni içerik</p>', 'status' => 'published', 'fields' => ['yazar' => ''] + $ctEditFields]), $sessionCookie);
check($status === 422 && str_contains($body, 'Geçici Değişiklik') && str_contains($body, 'Yeni içerik'), 'Özel içerik doğrulama hatası girilen değerleri korur');
[$status, $body] = http_request('GET', $base . '/admin/icerik-turleri/kayit?tur=kitap&id=' . $ctEditId, null, $sessionCookie);
$ctEditToken = csrf_token($body);
[$status, $body] = http_request('POST', $base . '/admin/icerik-turleri/kayit', http_build_query(['_token' => $ctEditToken, 'tur' => 'kitap', 'id' => $ctEditId, 'title' => 'Kitap Örneği', 'slug' => 'kitap-ornegi-yeni', 'content' => '<p>Kitap açıklaması</p>', 'status' => 'published', 'fields' => $ctEditFields]), $sessionCookie);
[$status, $body, , $ctSlugLocation] = http_request('GET', $base . '/kitap-ornegi', null, $sessionCookie);
check($status === 301 && str_contains((string) $ctSlugLocation, '/kitap-ornegi-yeni'), 'Özel içerik slug değişince eski adres 301 yönlendirir');
[$status, $body] = http_request('POST', $base . '/admin/icerik-turleri/sil', http_build_query(['_token' => $ctToken, 'slug' => 'kitap']), $sessionCookie);
check($status === 302, 'Kaydı olan türü silme denemesi yönlendirir');
[$status, $body] = http_request('GET', $base . '/admin/icerik-turleri/kayitlar?tur=kitap', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Kitap Örneği'), 'Kaydı olan içerik türü silinmez');
$ctToken = csrf_token($body);
[$status, $body] = http_request('POST', $base . '/admin/icerik-turleri/kayit/sil', http_build_query(['_token' => $ctToken, 'tur' => 'kitap', 'id' => (int) ($ctEntry['id'] ?? 0)]), $sessionCookie);
check($status === 302, 'Özel içerik kaydı silinir');
[$status, $body] = http_request('GET', $base . '/admin/icerik-turleri', null, $sessionCookie);
$ctToken = csrf_token($body);
[$status, $body] = http_request('POST', $base . '/admin/icerik-turleri/sil', http_build_query(['_token' => $ctToken, 'slug' => 'kitap']), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/admin/icerik-turleri', null, $sessionCookie);
check($status === 200 && !str_contains($body, '/tur/kitap'), 'Boşalan özel içerik türü silinir');

// ---- Paket 7: Yayın akışı (yazar > editör onayı, not, takvim, düzenleme uyarısı) ----
[$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $authorCookie);
$flowToken = csrf_token($body);
[$status, $body] = http_request('POST', $base . '/admin/posts', http_build_query(['_token' => $flowToken, 'title' => 'Akış Test Yazısı', 'slug' => 'akis-test-yazisi', 'content' => '<p>Akış içeriği</p>', 'status' => 'published']), $authorCookie);
$flowProbe = new PDO('sqlite:' . $dbPath);
$flowPost = $flowProbe->query("SELECT * FROM posts WHERE slug = 'akis-test-yazisi'")->fetch(PDO::FETCH_ASSOC);
$flowProbe = null;
check($status === 302 && is_array($flowPost) && $flowPost['status'] === 'pending' && empty($flowPost['published_at']), 'Yazarın yayınlama isteği editör onayına düşer');
$flowId = (int) ($flowPost['id'] ?? 0);
[$status, $body] = http_request('GET', $base . '/admin/posts/' . $flowId . '/edit', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Onayla ve yayınla') && str_contains($body, 'name="editor_note"'), 'Editör onay düğmesini ve not alanını görür');
$flowToken = csrf_token($body);
[$status, $body] = http_request('POST', $base . '/admin/posts/' . $flowId . '/onayla', http_build_query(['_token' => $flowToken]), $sessionCookie);
$flowProbe = new PDO('sqlite:' . $dbPath);
$flowStatus = (string) $flowProbe->query('SELECT status FROM posts WHERE id = ' . $flowId)->fetchColumn();
$flowProbe = null;
check($status === 302 && $flowStatus === 'published', 'Editör yazıyı onaylayıp yayınlar');
[$status, $body] = http_request('GET', $base . '/admin/posts/' . $flowId . '/edit', null, $sessionCookie);
$flowToken = csrf_token($body);
[$status, $body] = http_request('POST', $base . '/admin/posts/' . $flowId, http_build_query(['_token' => $flowToken, 'title' => 'Akış Test Yazısı', 'slug' => 'akis-test-yazisi', 'content' => '<p>Akış içeriği</p>', 'status' => 'published', 'editor_note' => 'Başlığı kısaltın.']), $sessionCookie);
check($status === 302, 'Editör notu kaydedilir');
http_request('GET', $base . '/admin/posts/' . $flowId . '/edit', null, $sessionCookie);
[$status, $body] = http_request('GET', $base . '/admin/posts/' . $flowId . '/edit', null, $authorCookie);
check($status === 200 && str_contains($body, 'Editör notu') && str_contains($body, 'Başlığı kısaltın.'), 'Yazar editör notunu görür');
check(str_contains($body, 'düzenliyor') && str_contains($body, 'admin'), 'İki kişi aynı yazıyı açınca düzenleme uyarısı gösterilir');
[$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
$flowToken = csrf_token($body);
[$status, $body] = http_request('POST', $base . '/admin/posts', http_build_query(['_token' => $flowToken, 'title' => 'Takvim Test Yazısı', 'slug' => 'takvim-test-yazisi', 'content' => '<p>Planlı içerik</p>', 'status' => 'published', 'published_at' => date('Y-m-d\TH:i', time() + 86400)]), $sessionCookie);
check($status === 302, 'Zamanlanmış yazı oluşturulur');
[$status, $body] = http_request('GET', $base . '/admin/posts/takvim', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Yayın takvimi') && str_contains($body, 'Takvim Test Yazısı'), 'Yayın takvimi zamanlanmış yazıyı gösterir');
check(preg_match('#<a class="nav-item active" href="[^"]*" title="Yayın takvimi"#', $body) === 1 && preg_match('#<a class="nav-item active" href="[^"]*" title="Yazılar"#', $body) !== 1, 'Takvim sayfasında yalnızca Yayın takvimi menüsü etkin görünür');
[$status, $body] = http_request('GET', $base . '/admin/posts/takvim', null, $authorCookie);
check($status === 403, 'Yazar yayın takvimine erişemez (403)');

// ---- Gece 2 / Paket 2: Görsel düzenleyici ----
[$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
check($status === 200 && preg_match('#class="editor-mode active"[^>]*data-editor-mode="visual"#', $body) === 1 && str_contains($body, 'id="content-visual"') && str_contains($body, 'contenteditable="true"') && str_contains($body, 'data-editor-mode="code"'), 'Görsel sekme varsayılan ve düzenlenebilir; Kod sekmesi korunur');
check(str_contains($body, 'data-block="table"') && str_contains($body, 'data-block="video"') && str_contains($body, 'data-cmd="undo"') && str_contains($body, 'data-cmd="redo"') && str_contains($body, 'data-insert="ol"'), 'Görsel editör araç çubuğu tablo, video, geri al/yinele ve numaralı liste içerir');
$visualOldContent = '<h2>Başlık</h2><p>Metin <strong>kalın</strong> <em>italik</em></p><table><thead><tr><th>Ad</th><th>Değer</th></tr></thead><tbody><tr><td>Bir</td><td>1</td></tr></tbody></table><pre><code>&lt;?php echo "merhaba"; ?&gt;</code></pre><iframe src="https://www.youtube.com/embed/abc123" title="Video" allowfullscreen></iframe>';
[$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
$visualToken = csrf_token($body);
[$status, $body, , $visualLoc] = http_request('POST', $base . '/admin/posts', http_build_query(['_token' => $visualToken, 'title' => 'Görsel Editör Testi', 'slug' => 'gorsel-editor-testi', 'content' => $visualOldContent, 'status' => 'draft']), $sessionCookie);
preg_match('#/admin/posts/(\d+)/edit#', (string) $visualLoc, $visualMatch);
$visualId = (int) ($visualMatch[1] ?? 0);
$visualProbe = new PDO('sqlite:' . $dbPath);
$visualFirst = (string) $visualProbe->query('SELECT content FROM posts WHERE id = ' . $visualId)->fetchColumn();
$visualProbe = null;
[$status, $editBody] = http_request('GET', $base . '/admin/posts/' . $visualId . '/edit', null, $sessionCookie);
$editToken = csrf_token($editBody);
check($status === 200 && $visualId > 0 && str_contains($editBody, 'id="content-visual"') && str_contains($editBody, '&lt;table&gt;'), 'Eski yazı görsel düzenleyicide tablo ve kod içeriğiyle açılır');
[$status] = http_request('POST', $base . '/admin/posts/' . $visualId, http_build_query(['_token' => $editToken, 'title' => 'Görsel Editör Testi', 'slug' => 'gorsel-editor-testi', 'content' => $visualFirst, 'status' => 'draft']), $sessionCookie);
$visualProbe = new PDO('sqlite:' . $dbPath);
$visualSecond = (string) $visualProbe->query('SELECT content FROM posts WHERE id = ' . $visualId)->fetchColumn();
$visualProbe = null;
check($status === 302 && $visualFirst !== '' && $visualFirst === $visualSecond && str_contains($visualSecond, '<table>') && str_contains($visualSecond, 'youtube.com/embed/abc123') && str_contains($visualSecond, '<pre><code>'), 'Eski yazı değiştirilmeden yeniden kaydedilince tablo, gömme ve kod içeriği aynen korunur');

// ---- Paket 8: Editör blokları (galeri, düğme, bilgi kutusu, sütun) ----
[$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
check($status === 200 && str_contains($body, 'data-block="gallery"') && str_contains($body, 'data-block="button"') && str_contains($body, 'data-block="info"') && str_contains($body, 'data-block="columns"') && str_contains($body, 'id="block-dialog"'), 'Editör araç çubuğu blok düğmelerini gösterir');
check(str_contains($body, 'data-allowed-classes=') && str_contains($body, 'data-is-editor="1"'), 'Editör önizlemesi blok sınıflarını ve yetki bilgisini alır');
$blocksHtml = '<p>Giriş</p><div class="gallery"><figure class="gallery-item"><img src="/uploads/a.jpg" alt="A"></figure></div><div class="info-box"><strong>Not</strong><p>Bilgi</p></div><div class="columns"><div class="column"><p>Sol</p></div><div class="column"><p>Sağ</p></div></div><p class="button-block"><a class="button" href="/iletisim">İletişim</a></p><div class="evil-class" onclick="alert(1)">x</div>';
$blockToken = csrf_token($body);
[$status, $body] = http_request('POST', $base . '/admin/posts', http_build_query(['_token' => $blockToken, 'title' => 'Blok Test Yazısı', 'slug' => 'blok-test-yazisi', 'content' => $blocksHtml, 'status' => 'published']), $sessionCookie);
check($status === 302, 'Bloklu yazı kaydedilir');
[$status, $body] = http_request('GET', $base . '/blok-test-yazisi');
check($status === 200 && str_contains($body, 'class="gallery"') && str_contains($body, 'class="info-box"') && str_contains($body, 'class="columns"') && str_contains($body, 'class="column"') && str_contains($body, 'class="button-block"') && str_contains($body, 'class="button"') && !str_contains($body, 'evil-class') && !str_contains($body, 'onclick'), 'Editör blokları güvenli sınıflarla görüntülenir');
$legacyHtml = '<p>Eski yazı içeriği aynen kalır.</p><figure><img src="/uploads/b.jpg" alt="B"><figcaption>Eski başlık</figcaption></figure>';
[$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
$blockToken = csrf_token($body);
[$status, $body] = http_request('POST', $base . '/admin/posts', http_build_query(['_token' => $blockToken, 'title' => 'Eski İçerik Testi', 'slug' => 'eski-icerik-testi', 'content' => $legacyHtml, 'status' => 'published']), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/eski-icerik-testi');
check($status === 200 && str_contains($body, '<p>Eski yazı içeriği aynen kalır.</p>') && str_contains($body, '<figure><img src="/uploads/b.jpg" alt="B" loading="lazy"><figcaption>Eski başlık</figcaption></figure>'), 'Eski yazı içeriği blok değişikliğinden etkilenmez');

// ---- Paket 9: Güvenlik regresyonları (yayın akışı yetki ve not koruma) ----
[$status, $body] = http_request('GET', $base . '/admin/posts/' . $flowId . '/edit', null, $authorCookie);
$flowToken = csrf_token($body);
[$status, $body] = http_request('POST', $base . '/admin/posts/' . $flowId, http_build_query(['_token' => $flowToken, 'title' => 'Akış Test Yazısı', 'slug' => 'akis-test-yazisi', 'content' => '<p>Akış içeriği</p>', 'status' => 'published', 'editor_note' => 'Yetkisiz not']), $authorCookie);
$flowProbe = new PDO('sqlite:' . $dbPath);
$flowRow = $flowProbe->query('SELECT status, editor_note FROM posts WHERE id = ' . $flowId)->fetch(PDO::FETCH_ASSOC);
$flowProbe = null;
check($status === 302 && ($flowRow['status'] ?? '') === 'pending' && ($flowRow['editor_note'] ?? '') === 'Başlığı kısaltın.', 'Yazar yayın durumunu ve editör notunu değiştiremez');
[$status, $body] = http_request('POST', $base . '/admin/posts/' . $flowId . '/onayla', http_build_query(['_token' => $flowToken]), $authorCookie);
check($status === 403, 'Yazar editör onay uç noktasına erişemez (403)');
[$status, $body] = http_request('POST', $base . '/admin/posts/' . $flowId . '/onayla', '', $sessionCookie);
check($status === 419, 'Onay isteği CSRF belirteci olmadan reddedilir (419)');
[$status, $body] = http_request('GET', $base . '/admin/medya', null, $sessionCookie);
$mediaNoteToken = csrf_token($body);
[$status, $body] = http_request('POST', $base . '/admin/medya/yaziya-ekle', http_build_query(['_token' => $mediaNoteToken, 'post_id' => $flowId, 'path' => $wxrImagePath, 'mode' => 'featured']), $sessionCookie);
$flowProbe = new PDO('sqlite:' . $dbPath);
$flowAfterMedia = $flowProbe->query('SELECT editor_note, featured_image, status FROM posts WHERE id = ' . $flowId)->fetch(PDO::FETCH_ASSOC);
$flowProbe = null;
check($status === 302 && ($flowAfterMedia['editor_note'] ?? '') === 'Başlığı kısaltın.' && ($flowAfterMedia['featured_image'] ?? '') === $wxrImagePath && ($flowAfterMedia['status'] ?? '') === 'pending', 'Medya ekleme editör notunu ve yayın durumunu korur');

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
$invalidAdToken = csrf_token(http_request('GET', $base . '/admin/reklamlar', null, $sessionCookie)[1]);
[$status] = http_request('POST', $base . '/admin/reklamlar', http_build_query([
    '_token' => $invalidAdToken,
    'adsense_publisher' => 'ca-pub-1234567890123456',
    'slot' => ['header' => 'invalid'],
]), $sessionCookie);
$adProbe = new PDO('sqlite:' . $dbPath);
$publisherAfterReject = $adProbe->query("SELECT value FROM settings WHERE key = 'adsense_publisher'")->fetchColumn();
$adProbe = null;
check($status === 302 && $publisherAfterReject === '', 'Invalid ad slot leaves publisher settings unchanged');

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

// ---- Paket 3: eklenti kancaları, tüm temalar, ayar sayfası, hata yalıtımı ----
$pluginRoot = $root . '/plugins';
$removeDir = static function (string $dir) use (&$removeDir): void {
    foreach (glob($dir . '/*') ?: [] as $item) {
        if (is_dir($item)) {
            $removeDir($item);
        } else {
            @unlink($item);
        }
    }
    @rmdir($dir);
};
$testPluginDir = $pluginRoot . '/zz-gece-test';
@mkdir($testPluginDir, 0775, true);
file_put_contents($testPluginDir . '/plugin.json', json_encode(['name' => 'Gece Test Eklentisi', 'version' => '1.0', 'description' => 'Test', 'api_version' => '1']));
file_put_contents($testPluginDir . '/plugin.php', <<<'PLUGIN'
<?php

declare(strict_types=1);

use App\Core\Plugin;
use App\Core\Settings;

$geceLog = static function (string $line): void {
    @file_put_contents(rtrim((string) config('storage_dir'), '/') . '/plugin-events.log', $line . "\n", FILE_APPEND);
};

Plugin::addAction('head', static function (): void {
    echo '<meta name="gece-test-head" content="1">' . "\n";
});
Plugin::addAction('before_content', static function (array $item): void {
    echo '<div class="gece-before">ONCE</div>';
});
Plugin::addAction('after_content', static function (array $item): void {
    echo '<div class="gece-after">SONRA</div>';
});
Plugin::addFilter('content', static function (string $content, array $item): string {
    return $content . '<span class="gece-filter">FILTRE</span>';
});
Plugin::addAction('footer', static function (): void {
    echo '<span class="gece-footer">ALT</span>';
});
Plugin::addAction('post_save', static function (int $id, array $data, bool $isNew) use ($geceLog): void {
    $geceLog('post_save:' . $id . ':' . ($isNew ? '1' : '0'));
});
Plugin::addAction('post_publish', static function (int $id, array $data) use ($geceLog): void {
    $geceLog('post_publish:' . $id);
});
Plugin::addAction('comment_created', static function (int $id, array $data) use ($geceLog): void {
    $geceLog('comment_created:' . $id);
});
Plugin::addAction('cron', static function () use ($geceLog): void {
    $geceLog('cron');
});
Plugin::addFilter('admin_menu', static function (array $menu): array {
    $menu[] = ['title' => 'Gece Test Menüsü', 'path' => '/admin/eklentiler/ayarlar', 'icon' => '★'];
    return $menu;
});
Plugin::addAction('plugin_settings', static function (): void {
    echo '<div class="gece-ayar">AYAR_FORMU</div>';
});
Plugin::addAction('plugin_settings_save', static function (array $input): void {
    Settings::set('gece_test_ayar', trim((string) ($input['gece_test_ayar'] ?? '')));
});
PLUGIN);
[$status, $body] = http_request('GET', $base . '/admin/eklentiler', null, $sessionCookie);
$pt = csrf_token($body);
http_request('POST', $base . '/admin/eklentiler/etkinlestir', http_build_query(['slug' => 'zz-gece-test', '_token' => $pt]), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/admin/eklentiler', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Gece Test Eklentisi') && str_contains($body, 'Gece Test Menüsü'), 'Eklenti etkinleşir ve panel menüsü kancası görünür');
[$status, $body] = http_request('GET', $base . '/admin/eklentiler/ayarlar', null, $sessionCookie);
$st = csrf_token($body);
check($status === 200 && str_contains($body, 'AYAR_FORMU'), 'Eklenti ayar sayfası kancası çalışır');
http_request('POST', $base . '/admin/eklentiler/ayarlar', http_build_query(['_token' => $st, 'gece_test_ayar' => 'YeniDeger']), $sessionCookie);
$probe = new PDO('sqlite:' . $dbPath);
check((string) $probe->query("SELECT value FROM settings WHERE key = 'gece_test_ayar'")->fetchColumn() === 'YeniDeger', 'Eklenti ayar kaydetme kancası çalışır');
$postSlug = (string) $probe->query("SELECT slug FROM posts WHERE type = 'post' AND status = 'published' AND deleted_at IS NULL LIMIT 1")->fetchColumn();
$pageSlug = (string) $probe->query("SELECT slug FROM posts WHERE type = 'page' AND status = 'published' AND deleted_at IS NULL LIMIT 1")->fetchColumn();
$probe = null;
foreach (['dergi', 'atlas', 'gazete', 'gece', 'minimal', 'renkli'] as $themeSlug) {
    [$status, $body] = http_request('GET', $base . '/admin/temalar', null, $sessionCookie);
    $tt = csrf_token($body);
    http_request('POST', $base . '/admin/temalar/aktif', http_build_query(['slug' => $themeSlug, '_token' => $tt]), $sessionCookie);
    [$status, $body] = http_request('GET', $base . '/' . $postSlug);
    check(
        $status === 200
        && str_contains($body, '<meta name="gece-test-head" content="1">')
        && str_contains($body, 'gece-before') && str_contains($body, 'gece-after')
        && str_contains($body, 'gece-filter') && str_contains($body, 'gece-footer'),
        'Eklenti kancaları ' . $themeSlug . ' temasında çalışır'
    );
}
[$status, $body] = http_request('GET', $base . '/' . $pageSlug);
check($status === 200 && str_contains($body, 'gece-before') && str_contains($body, 'gece-after') && str_contains($body, 'gece-filter'), 'Eklenti içerik kancaları sayfa şablonunda çalışır');
[$status, $body] = http_request('GET', $base . '/admin/temalar', null, $sessionCookie);
$tt = csrf_token($body);
http_request('POST', $base . '/admin/temalar/aktif', http_build_query(['slug' => 'default', '_token' => $tt]), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
$newPostToken = csrf_token($body);
[$status] = http_request('POST', $base . '/admin/posts', http_build_query([
    '_token' => $newPostToken,
    'title' => 'Eklenti Kanca Testi',
    'slug' => 'eklenti-kanca-testi',
    'excerpt' => 'Eklenti testi',
    'content' => '<p>Eklenti kanca icerigi.</p>',
    'status' => 'published',
]), $sessionCookie);
$eventLog = (string) @file_get_contents($tmp . '/plugin-events.log');
check($status === 302 && str_contains($eventLog, 'post_save:') && str_contains($eventLog, 'post_publish:'), 'Yazı kaydetme ve yayınlama kancaları çalışır');
[$status, $body, $commentSid] = http_request('GET', $base . '/eklenti-kanca-testi');
$ct = csrf_token($body);
[$status] = http_request('POST', $base . '/eklenti-kanca-testi/yorum', http_build_query([
    '_token' => $ct,
    'author_name' => 'Kanca Test',
    'author_email' => 'kanca@example.com',
    'content' => 'Kanca yorumu',
]), 'tamio_session=' . $commentSid);
$eventLog = (string) @file_get_contents($tmp . '/plugin-events.log');
check(str_contains($eventLog, 'comment_created:'), 'Yorum kancası çalışır');
[$status, $body] = http_request('GET', $base . '/cron/gece-test-cron-anahtari-2026');
$eventLog = (string) @file_get_contents($tmp . '/plugin-events.log');
check($status === 200 && str_contains($eventLog, "cron\n"), 'Zamanlanmış görev kancası çalışır');

// Yüklenirken hata veren eklenti devre dışı kalır, uyarı panelde görünür.
$badPluginDir = $pluginRoot . '/zz-gece-bozuk';
@mkdir($badPluginDir, 0775, true);
file_put_contents($badPluginDir . '/plugin.json', json_encode(['name' => 'Bozuk Eklenti', 'version' => '1.0', 'api_version' => '1']));
file_put_contents($badPluginDir . '/plugin.php', "<?php\nthrow new RuntimeException('Bozuk eklenti denemesi');\n");
[$status, $body] = http_request('GET', $base . '/admin/eklentiler', null, $sessionCookie);
$pt = csrf_token($body);
http_request('POST', $base . '/admin/eklentiler/etkinlestir', http_build_query(['slug' => 'zz-gece-bozuk', '_token' => $pt]), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/admin/eklentiler', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Eklenti devre dışı bırakıldı: zz-gece-bozuk') && str_contains($body, 'Bozuk eklenti denemesi'), 'Yüklenirken hata veren eklenti devre dışı kalır ve panelde uyarı verir');
[$status, $body] = http_request('GET', $base . '/');
$probe = new PDO('sqlite:' . $dbPath);
$activeNow = (string) $probe->query("SELECT value FROM settings WHERE key = 'active_plugins'")->fetchColumn();
$probe = null;
check($status === 200 && !str_contains($activeNow, 'zz-gece-bozuk'), 'Hatalı eklenti siteyi çökertmez ve etkin listeden çıkar');

// Çalışma anında kancada hata veren eklenti de yalıtılır.
$runtimeDir = $pluginRoot . '/zz-gece-runtime';
@mkdir($runtimeDir, 0775, true);
file_put_contents($runtimeDir . '/plugin.json', json_encode(['name' => 'Kanca Hatası', 'version' => '1.0', 'api_version' => '1']));
file_put_contents($runtimeDir . '/plugin.php', "<?php\nuse App\\Core\\Plugin;\nPlugin::addAction('head', static function (): void { throw new RuntimeException('Calisma aninda hata'); });\n");
[$status, $body] = http_request('GET', $base . '/admin/eklentiler', null, $sessionCookie);
$pt = csrf_token($body);
http_request('POST', $base . '/admin/eklentiler/etkinlestir', http_build_query(['slug' => 'zz-gece-runtime', '_token' => $pt]), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/' . $postSlug);
check($status === 200 && str_contains($body, '<title>'), 'Kancada hata veren eklenti ön yüzü çökertmez');
[$status, $body] = http_request('GET', $base . '/admin/eklentiler', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Eklenti devre dışı bırakıldı: zz-gece-runtime') && str_contains($body, 'Calisma aninda hata'), 'Kancada hata veren eklenti devre dışı kalır ve panelde uyarı verir');
$pt = csrf_token($body);
http_request('POST', $base . '/admin/eklentiler/uyari-kapat', http_build_query(['slug' => 'zz-gece-bozuk', '_token' => $pt]), $sessionCookie);
http_request('POST', $base . '/admin/eklentiler/uyari-kapat', http_build_query(['slug' => 'zz-gece-runtime', '_token' => $pt]), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/admin/eklentiler', null, $sessionCookie);
$et = csrf_token($body);
http_request('POST', $base . '/admin/eklentiler/devre-disi', http_build_query(['slug' => 'zz-gece-test', '_token' => $et]), $sessionCookie);
$probe = new PDO('sqlite:' . $dbPath);
$probe->exec("UPDATE settings SET value = '' WHERE key = 'active_plugins'");
$probe = null;
$removeDir($testPluginDir);
$removeDir($badPluginDir);
$removeDir($runtimeDir);
check(!is_dir($testPluginDir) && !is_dir($badPluginDir) && !is_dir($runtimeDir), 'Geçici test eklentileri temizlenir');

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
    if (preg_match('#href="([^"]*/onizleme/\d+/[a-f0-9]{64})"#', $body, $previewMatch) === 1) {
        [$previewStatus, $previewBody] = http_request('GET', $previewMatch[1]);
        check($previewStatus === 200 && str_contains($previewBody, 'Zamanlanmış taslak'), 'Signed preview link renders a draft');
    } else {
        check(false, 'Draft preview link contains a signed token');
    }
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


// ---- Medya değiştirme testi ----
$pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=');
[$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
$mediaToken = csrf_token($body);
$outsideUpload = $tmp . '/media-replace-sentinel.txt';
file_put_contents($outsideUpload, 'preserve');
[$status, $body, $c, $loc] = http_multipart($base . '/admin/medya/degistir', [
    '_token' => $mediaToken,
    'path' => '/uploads/../../media-replace-sentinel.txt',
], 'featured_image', 'untrusted.png', $pngBinary, $sessionCookie);
check($status === 302 && is_file($outsideUpload) && file_get_contents($outsideUpload) === 'preserve', 'Medya değiştirme yükleme dışındaki dosya yolunu reddeder');
@unlink($outsideUpload);
[$status, $body, $c, $loc] = http_multipart($base . '/admin/medya/yukle/json', ['_token' => $mediaToken], 'featured_image', 'media-old.png', $pngBinary, $sessionCookie);
$upload1 = json_decode((string) $body, true);
check($status === 200 && is_array($upload1) && ($upload1['ok'] ?? false) === true && isset($upload1['path']), 'Medya yükleme ilk görseli döner');
$oldPath = is_array($upload1) ? (string) ($upload1['path'] ?? '') : '';
[$status, $body, $c, $loc] = http_multipart($base . '/admin/medya/yukle/json', ['_token' => $mediaToken], 'featured_image', 'media-new.png', $pngBinary, $sessionCookie);
$upload2 = json_decode((string) $body, true);
check($status === 200 && is_array($upload2) && ($upload2['ok'] ?? false) === true && isset($upload2['path']), 'Medya yükleme ikinci görseli döner');
$newPath = is_array($upload2) ? (string) ($upload2['path'] ?? '') : '';
check($oldPath !== '' && $newPath !== '' && $oldPath !== $newPath, 'Yüklenen iki görselin yolu farklıdır');
$uploadedFilePath = $uploads . preg_replace('#^/uploads#', '', $oldPath);
check(is_file($uploadedFilePath), 'Test görseli geçici uploads klasörüne yazılır');
check($oldPath === '' || !is_file($root . '/public' . $oldPath), 'Test görseli public/uploads içine yazılmaz');

if ($oldPath !== '' && $newPath !== '') {
    [$status, $body, $c, $loc] = http_request('POST', $base . '/admin/posts', http_build_query([
        'title' => 'Medya Değiştirme Testi ' . time(),
        'slug' => '',
        'excerpt' => '',
        'content' => '<p>Medya değiştirme testi.</p>',
        'status' => 'draft',
        'featured_image_url' => $oldPath,
        '_token' => $mediaToken,
    ]), $sessionCookie);
    check($status === 302 && is_string($loc) && preg_match('#/admin/posts/(\d+)/edit#', $loc) === 1, 'Öne çıkan görselli taslak yazı oluşturulur');
    $mediaPostId = 0;
    if (is_string($loc) && preg_match('#/admin/posts/(\d+)/edit#', $loc, $mpm)) {
        $mediaPostId = (int) $mpm[1];
    }

    [$status, $body] = http_request('GET', $base . '/admin/medya', null, $sessionCookie);
    $replaceToken = csrf_token($body);
    [$status, $body, $c, $loc] = http_multipart($base . '/admin/medya/degistir', ['_token' => $replaceToken, 'path' => $oldPath], 'featured_image', 'media-new.png', $pngBinary, $sessionCookie);
    check($status === 302 && is_string($loc) && str_contains($loc, '/admin/medya'), 'Medya değiştirme isteği yönlendirir');
    [$status, $body] = http_request('GET', $base . '/admin/medya', null, $sessionCookie);
    check($status === 200 && str_contains($body, basename($newPath)) && !str_contains($body, basename($oldPath)), 'Eski görsel kütüphaneden kalkar ve yenisi kalır');

    if ($mediaPostId > 0) {
        [$status, $body] = http_request('GET', $base . '/admin/posts/' . $mediaPostId . '/edit', null, $sessionCookie);
        if (preg_match('/name="featured_image_url" value="([^"]*)"/', $body, $mm)) {
            $featuredAfter = $mm[1];
            check($status === 200 && $featuredAfter !== '' && $featuredAfter !== $oldPath && str_starts_with($featuredAfter, '/uploads/'), 'Yazıdaki öne çıkan görsel yeni yola güncellenir');
        } else {
            check(false, 'Yazıdaki öne çıkan görsel yeni yola güncellenir');
        }
        http_request('POST', $base . '/admin/posts/' . $mediaPostId . '/delete', http_build_query([
            '_token' => csrf_token($body),
        ]), $sessionCookie);
    }
}

// ---- Paket 3: medya filtreleri, kullanılmayanlar listesi ve kırpma ----
if (function_exists('imagecreatetruecolor')) {
    [$status, $body] = http_request('GET', $base . '/admin/medya', null, $sessionCookie);
    $cropToken = csrf_token($body);
    $cropImage = imagecreatetruecolor(40, 30);
    $cropBg = imagecolorallocate($cropImage, 200, 30, 30);
    imagefill($cropImage, 0, 0, $cropBg);
    ob_start();
    imagepng($cropImage);
    $cropPng = (string) ob_get_clean();
    [$status, $body, $c, $loc] = http_multipart($base . '/admin/medya/yukle/json', ['_token' => $cropToken], 'featured_image', 'crop-source.png', $cropPng, $sessionCookie);
    $cropUpload = json_decode((string) $body, true);
    $cropSrc = is_array($cropUpload) ? (string) ($cropUpload['path'] ?? '') : '';
    check($status === 200 && $cropSrc !== '' && is_file($uploads . preg_replace('#^/uploads#', '', $cropSrc)), 'Kırpma testi için 40×30 görsel geçici klasöre yüklenir');

    $cropBase = basename($cropSrc);
    [$status, $body] = http_request('GET', $base . '/admin/medya/liste/json?q=' . urlencode($cropBase), null, $sessionCookie);
    $cropList = json_decode((string) $body, true);
    check(
        $status === 200 && count($cropList['items'] ?? []) === 1 && ($cropList['items'][0]['path'] ?? '') === $cropSrc
            && (int) ($cropList['items'][0]['width'] ?? 0) === 40 && (int) ($cropList['items'][0]['height'] ?? 0) === 30,
        'Medya listesi arama filtresi ada göre eşleşen tek görseli döner'
    );
    $cropExt = strtolower(pathinfo($cropSrc, PATHINFO_EXTENSION));
    $otherType = $cropExt === 'jpg' ? 'png' : 'jpg';
    [$status, $body] = http_request('GET', $base . '/admin/medya/liste/json?q=' . urlencode($cropBase) . '&type=' . $cropExt, null, $sessionCookie);
    $cropSameList = json_decode((string) $body, true);
    [$status, $body] = http_request('GET', $base . '/admin/medya/liste/json?q=' . urlencode($cropBase) . '&type=' . $otherType, null, $sessionCookie);
    $cropOtherList = json_decode((string) $body, true);
    check(count($cropSameList['items'] ?? []) === 1 && count($cropOtherList['items'] ?? []) === 0, 'Medya listesi tür filtresi doğru türü içerir, diğer türü dışarıda bırakır');
    // Sunucu uygulama saat dilimini kullan; CLI ile sunucu farklı saat diliminde olabilir (gece yarısı testi).
    $p3Today = (new DateTimeImmutable('now', new DateTimeZone(getenv('APP_TIMEZONE') ?: 'Europe/Istanbul')))->format('Y-m-d');
    [$status, $body] = http_request('GET', $base . '/admin/medya/liste/json?type=' . $cropExt . '&from=' . $p3Today . '&to=' . $p3Today, null, $sessionCookie);
    $cropDateToday = json_decode((string) $body, true);
    $cropTodayPaths = array_column($cropDateToday['items'] ?? [], 'path');
    [$status, $body] = http_request('GET', $base . '/admin/medya/liste/json?q=' . urlencode($cropBase) . '&from=2099-01-01', null, $sessionCookie);
    $cropFuture = json_decode((string) $body, true);
    check(in_array($cropSrc, $cropTodayPaths, true) && count($cropFuture['items'] ?? []) === 0, 'Medya listesi tarih filtresi bugünü içerir, geleceği dışarıda bırakır');

    [$status, $body] = http_request('GET', $base . '/admin/medya?filtre=kullanilmayan', null, $sessionCookie);
    check(
        $status === 200 && str_contains($body, 'Kullanılmayanlar') && str_contains($body, $cropBase) && str_contains($body, 'Kullanılmıyor'),
        'Kullanılmayan görseller sayfası yeni yüklenen kullanılmayan görseli listeler'
    );
    check(is_file($uploads . preg_replace('#^/uploads#', '', $cropSrc)), 'Kullanılmayanlar sayfasını açmak görseli silmez (otomatik silme yok)');

    [$status, $body] = http_request('GET', $base . '/admin/medya/liste/json', null, $sessionCookie);
    $beforeCropList = json_decode((string) $body, true);
    $beforePaths = array_column($beforeCropList['items'] ?? [], 'path');
    [$status, $body, $c, $loc] = http_request('POST', $base . '/admin/medya/kirp', http_build_query([
        '_token' => $cropToken,
        'path' => $cropSrc,
        'x' => '0.25', 'y' => '0.25', 'w' => '0.5', 'h' => '0.5',
    ]), $sessionCookie);
    [$statusAfter, $bodyAfter] = http_request('GET', $base . '/admin/medya/liste/json', null, $sessionCookie);
    $afterCropList = json_decode((string) $bodyAfter, true);
    $newCropItems = array_values(array_filter($afterCropList['items'] ?? [], static fn (array $item): bool => !in_array($item['path'], $beforePaths, true)));
    $newCrop = $newCropItems[0] ?? null;
    check(
        $status === 302 && $statusAfter === 200 && count($newCropItems) === 1 && is_array($newCrop)
            && (int) ($newCrop['width'] ?? 0) === 20 && (int) ($newCrop['height'] ?? 0) === 15,
        'Görsel kırpma yeni bir 20×15 kopya üretir ve yönlendirir'
    );
    check(is_file($uploads . preg_replace('#^/uploads#', '', $cropSrc)), 'Kırpma özgün görseli silmez');
    [$status, $body] = http_request('GET', $base . '/admin/medya', null, $sessionCookie);
    check(str_contains($body, 'Görsel kırpıldı'), 'Kırpma sonrası başarı bildirimi gösterilir');

    [$status, $body] = http_request('GET', $base . '/admin/medya', null, $sessionCookie);
    $cropToken2 = csrf_token($body);
    $countBeforeInvalid = count($afterCropList['items'] ?? []);
    [$status, $body, $c, $loc] = http_request('POST', $base . '/admin/medya/kirp', http_build_query([
        '_token' => $cropToken2,
        'path' => $cropSrc,
        'x' => '0', 'y' => '0', 'w' => '0.01', 'h' => '0.5',
    ]), $sessionCookie);
    [$status2, $body2] = http_request('GET', $base . '/admin/medya', null, $sessionCookie);
    $afterInvalidList = json_decode((string) (http_request('GET', $base . '/admin/medya/liste/json', null, $sessionCookie)[1]), true);
    check(
        $status === 302 && $status2 === 200 && str_contains($body2, 'Geçersiz kırpma alanı')
            && count($afterInvalidList['items'] ?? []) === $countBeforeInvalid,
        'Geçersiz kırpma alanı (çok küçük) reddedilir ve yeni dosya üretmez'
    );

    $sentinelCrop = $uploads . '/../crop-sentinel.txt';
    file_put_contents($sentinelCrop, 'preserve');
    $beforeSentinelList = json_decode((string) (http_request('GET', $base . '/admin/medya/liste/json', null, $sessionCookie)[1]), true);
    [$status, $body, $c, $loc] = http_request('POST', $base . '/admin/medya/kirp', http_build_query([
        '_token' => $cropToken2,
        'path' => '/uploads/../crop-sentinel.txt',
        'x' => '0', 'y' => '0', 'w' => '0.5', 'h' => '0.5',
    ]), $sessionCookie);
    [$status2, $body2] = http_request('GET', $base . '/admin/medya', null, $sessionCookie);
    $afterSentinelList = json_decode((string) (http_request('GET', $base . '/admin/medya/liste/json', null, $sessionCookie)[1]), true);
    check(
        $status === 302 && str_contains($body2, 'Geçersiz görsel yolu')
            && file_get_contents($sentinelCrop) === 'preserve'
            && count($afterSentinelList['items'] ?? []) === count($beforeSentinelList['items'] ?? []),
        'Kırpma yükleme klasörü dışındaki dosyayı reddeder'
    );
    @unlink($sentinelCrop);

    $cropBeforeCsrf = json_decode((string) (http_request('GET', $base . '/admin/medya/liste/json', null, $sessionCookie)[1]), true);
    [$status, $body] = http_request('POST', $base . '/admin/medya/kirp', http_build_query([
        'path' => $cropSrc,
        'x' => '0', 'y' => '0', 'w' => '0.5', 'h' => '0.5',
    ]), $sessionCookie);
    $cropAfterCsrf = json_decode((string) (http_request('GET', $base . '/admin/medya/liste/json', null, $sessionCookie)[1]), true);
    check(
        $status === 419 && count($cropAfterCsrf['items'] ?? []) === count($cropBeforeCsrf['items'] ?? []),
        'Kırpma isteği geçersiz CSRF belirtecini reddeder'
    );

    if (is_array($newCrop) && isset($newCrop['path'])) {
        [$status, $body] = http_request('GET', $base . '/admin/medya', null, $sessionCookie);
        $delToken = csrf_token($body);
        http_request('POST', $base . '/admin/medya/sil', http_build_query(['_token' => $delToken, 'path' => $newCrop['path']]), $sessionCookie);
        http_request('POST', $base . '/admin/medya/sil', http_build_query(['_token' => $delToken, 'path' => $cropSrc]), $sessionCookie);
    }
}

// ---- Gece 2 / Paket 4: kullanıcı askıya alma, silme + devir, sıfırlama, oturum kapatma, profil ve yazar sayfası ----
$p4Suffix = (string) time();
$p4Name = 'p4yazar' . $p4Suffix;
[$status, $body] = http_request('GET', $base . '/admin/kullanicilar', null, $sessionCookie);
$p4Token = csrf_token($body);
check($status === 200 && str_contains($body, 'Askıya al') && str_contains($body, 'Sıfırlama bağlantısı gönder') && str_contains($body, 'Oturumları kapat'), 'Kullanıcılar sayfası yeni yönetim düğmelerini gösterir');
http_request('POST', $base . '/admin/kullanicilar', http_build_query([
    'username' => $p4Name,
    'email' => $p4Name . '@example.com',
    'password' => 'password123',
    'role' => 'author',
    '_token' => $p4Token,
]), $sessionCookie);
$p4Probe = new PDO('sqlite:' . $dbPath);
$p4User = $p4Probe->query("SELECT * FROM users WHERE username = '" . $p4Name . "'")->fetch(PDO::FETCH_ASSOC);
$p4Admin = $p4Probe->query("SELECT * FROM users WHERE username = 'admin'")->fetch(PDO::FETCH_ASSOC);
$p4Probe = null;
$p4Id = (int) ($p4User['id'] ?? 0);
$p4AdminId = (int) ($p4Admin['id'] ?? 0);
check($p4Id > 0 && $p4User['suspended_at'] === null, 'Paket 4 test kullanıcısı oluşturulur');
http_request('POST', $base . '/admin/kullanicilar', http_build_query([
    'username' => $p4Name . 'kopya',
    'email' => $p4Name . '@example.com',
    'password' => 'password123',
    'role' => 'author',
    '_token' => $p4Token,
]), $sessionCookie);
$p4Probe = new PDO('sqlite:' . $dbPath);
$p4DupEmail = (int) $p4Probe->query("SELECT COUNT(*) FROM users WHERE LOWER(email) = '" . strtolower($p4Name) . "@example.com'")->fetchColumn();
$p4DupUser = (int) $p4Probe->query("SELECT COUNT(*) FROM users WHERE username = '" . $p4Name . "kopya'")->fetchColumn();
$p4Probe = null;
check($p4DupEmail === 1 && $p4DupUser === 0, 'Aynı e-posta ile ikinci kullanıcı oluşturulmaz');

// Giriş ve profil güncelleme.
[$status, $body, $p4LoginCookie] = http_request('GET', $base . '/admin/login');
[$status, $body, $p4UserCookie, $loc] = http_request('POST', $base . '/admin/login', http_build_query([
    'username' => $p4Name,
    'password' => 'password123',
    '_token' => csrf_token($body),
]), 'tamio_session=' . $p4LoginCookie);
$p4UserSession = 'tamio_session=' . $p4UserCookie;
check($status === 302 && str_contains((string) $loc, '/admin'), 'Paket 4 kullanıcısı giriş yapar');
[$status, $body] = http_request('GET', $base . '/admin/hesap', null, $p4UserSession);
check($status === 200 && str_contains($body, 'name="display_name"') && str_contains($body, 'name="social_github"'), 'Hesap sayfası profil alanlarını gösterir');
$p4ProfileToken = csrf_token($body);
[$status, $body, , $loc] = http_request('POST', $base . '/admin/hesap/profil', http_build_query([
    '_token' => $p4ProfileToken,
    'display_name' => 'Deneme <b>Yazar</b>',
    'bio' => 'Kısa <i>bilgi</i> satırı',
    'avatar' => '/uploads/foto.png',
    'social_website' => 'https://ornek.example/',
    'social_github' => 'https://github.com/ornek',
    'social_x' => 'javascript:alert(1)',
]), $p4UserSession);
$p4Probe = new PDO('sqlite:' . $dbPath);
$p4AfterBad = $p4Probe->query('SELECT display_name, bio, social_links FROM users WHERE id = ' . $p4Id)->fetch(PDO::FETCH_ASSOC);
$p4Probe = null;
check($status === 302 && ($p4AfterBad['display_name'] ?? 'x') === '' && ($p4AfterBad['social_links'] ?? '') === '{}', 'Geçersiz sosyal bağlantı (javascript:) profil kaydını reddeder');
[$status, $body] = http_request('GET', $base . '/admin/hesap', null, $p4UserSession);
[$status, $body, , $loc] = http_request('POST', $base . '/admin/hesap/profil', http_build_query([
    '_token' => csrf_token($body),
    'display_name' => 'Deneme <b>Yazar</b>',
    'bio' => 'Kısa <i>bilgi</i> satırı',
    'avatar' => '/uploads/foto.png',
    'social_website' => 'https://ornek.example/',
    'social_github' => 'https://github.com/ornek',
    'social_x' => '',
]), $p4UserSession);
$p4Probe = new PDO('sqlite:' . $dbPath);
$p4AfterGood = $p4Probe->query('SELECT display_name, bio, avatar, social_links FROM users WHERE id = ' . $p4Id)->fetch(PDO::FETCH_ASSOC);
$p4Probe = null;
check($status === 302 && ($p4AfterGood['display_name'] ?? '') === 'Deneme Yazar' && ($p4AfterGood['bio'] ?? '') === 'Kısa bilgi satırı' && ($p4AfterGood['avatar'] ?? '') === '/uploads/foto.png' && str_contains((string) ($p4AfterGood['social_links'] ?? ''), 'github.com/ornek'), 'Profil alanları temizlenerek kaydedilir');
[$status, $body] = http_request('GET', $base . '/admin/hesap', null, $p4UserSession);
http_request('POST', $base . '/admin/hesap/profil', http_build_query([
    '_token' => csrf_token($body),
    'display_name' => 'Deneme Yazar',
    'bio' => 'Kısa bilgi satırı',
    'avatar' => '/uploads/%2e%2e/config.php',
    'social_website' => '',
    'social_github' => '',
]), $p4UserSession);
$p4Probe = new PDO('sqlite:' . $dbPath);
$p4AvatarAfter = (string) $p4Probe->query('SELECT avatar FROM users WHERE id = ' . $p4Id)->fetchColumn();
$p4Probe = null;
check($p4AvatarAfter === '/uploads/foto.png', 'Kodlanmış dizin kaçışı içeren fotoğraf adresi reddedilir');
[$status, $authorBody] = http_request('GET', $base . '/yazar/' . $p4Name);
check($status === 200 && str_contains($authorBody, 'Deneme Yazar') && str_contains($authorBody, 'Kısa bilgi satırı') && str_contains($authorBody, 'https://github.com/ornek') && !str_contains($authorBody, '<b>Yazar</b>') && !str_contains($authorBody, 'javascript:'), 'Ön yüz yazar sayfası profili güvenli biçimde gösterir');
[$status] = http_request('GET', $base . '/yazar/olmayan-yazar-' . $p4Suffix);
check($status === 404, 'Olmayan yazar sayfası 404 döner');

// Yazı yazar bağlantısı.
$p4PostSlug = 'paket4-yazar-yazisi-' . $p4Suffix;
[$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
http_request('POST', $base . '/admin/posts', http_build_query([
    'title' => 'Paket 4 Yazar Yazısı',
    'slug' => $p4PostSlug,
    'content' => '<p>Yazar bağlantısı testi.</p>',
    'status' => 'published',
    '_token' => csrf_token($body),
]), $sessionCookie);
[$status, $postBody] = http_request('GET', $base . '/' . $p4PostSlug);
check($status === 200 && str_contains($postBody, '/yazar/admin'), 'Yazı sayfası yazar sayfasına bağlantı verir');

// Askıya alma, giriş engeli ve geri açma.
[$status, $body] = http_request('POST', $base . '/admin/kullanicilar/askiya-al', http_build_query(['id' => $p4Id]), $sessionCookie);
check($status === 419, 'Askıya alma isteği CSRF belirteci olmadan reddedilir (419)');
[$status, $body] = http_request('GET', $base . '/admin/kullanicilar', null, $sessionCookie);
$p4Token = csrf_token($body);
[$status, $body, , $loc] = http_request('POST', $base . '/admin/kullanicilar/askiya-al', http_build_query(['id' => $p4Id, '_token' => $p4Token]), $sessionCookie);
$p4Probe = new PDO('sqlite:' . $dbPath);
$p4Suspended = $p4Probe->query('SELECT suspended_at, session_version FROM users WHERE id = ' . $p4Id)->fetch(PDO::FETCH_ASSOC);
$p4Probe = null;
check($status === 302 && !empty($p4Suspended['suspended_at']) && (int) $p4Suspended['session_version'] > 0, 'Kullanıcı askıya alınır ve oturum sürümü artırılır');
[$status] = http_request('GET', $base . '/admin', null, $p4UserSession);
check($status === 302, 'Askıya alınan kullanıcının eski oturumu kapatılır');
[$status, $body, $p4LoginCookie2] = http_request('GET', $base . '/admin/login');
[$status, $body, $p4CookieNew, $loc] = http_request('POST', $base . '/admin/login', http_build_query([
    'username' => $p4Name,
    'password' => 'password123',
    '_token' => csrf_token($body),
]), 'tamio_session=' . $p4LoginCookie2);
check($status === 302 && str_contains((string) $loc, '/admin/login'), 'Askıya alınan kullanıcı giriş yapamaz');
[$status] = http_request('GET', $base . '/yazar/' . $p4Name);
check($status === 404, 'Askıdaki kullanıcının yazar sayfası 404 döner');
[$status, $body] = http_request('GET', $base . '/admin/kullanicilar', null, $sessionCookie);
$p4Token = csrf_token($body);
http_request('POST', $base . '/admin/kullanicilar/geri-ac', http_build_query(['id' => $p4Id, '_token' => $p4Token]), $sessionCookie);
[$status, $body, $p4LoginCookie3] = http_request('GET', $base . '/admin/login');
[$status, $body, $p4CookieBack, $loc] = http_request('POST', $base . '/admin/login', http_build_query([
    'username' => $p4Name,
    'password' => 'password123',
    '_token' => csrf_token($body),
]), 'tamio_session=' . $p4LoginCookie3);
$p4BackSession = 'tamio_session=' . $p4CookieBack;
check($status === 302 && str_contains((string) $loc, '/admin'), 'Askısı kaldırılan kullanıcı yeniden giriş yapar');

// Oturumları kapatma.
[$status, $body] = http_request('GET', $base . '/admin/kullanicilar', null, $sessionCookie);
$p4Token = csrf_token($body);
[$status] = http_request('POST', $base . '/admin/kullanicilar/oturumlari-kapat', http_build_query(['id' => $p4Id, '_token' => $p4Token]), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/admin', null, $p4BackSession);
check($status === 302, 'Tüm oturumları kapatılan kullanıcının oturumu geçersiz olur');

// Sıfırlama bağlantısı.
[$status, $body] = http_request('GET', $base . '/admin/kullanicilar', null, $sessionCookie);
$p4Token = csrf_token($body);
[$status, $body, , $loc] = http_request('POST', $base . '/admin/kullanicilar/sifirla', http_build_query(['id' => $p4Id, '_token' => $p4Token]), $sessionCookie);
$p4Probe = new PDO('sqlite:' . $dbPath);
$p4Reset = $p4Probe->query('SELECT password_reset_token, password_reset_expires FROM users WHERE id = ' . $p4Id)->fetch(PDO::FETCH_ASSOC);
$p4Probe = null;
check($status === 302 && !empty($p4Reset['password_reset_token']) && !empty($p4Reset['password_reset_expires']), 'Yönetici kullanıcı için sıfırlama bağlantısı oluşturur');

// Son yönetici ve kendi hesabını koruma.
[$status, $body] = http_request('GET', $base . '/admin/kullanicilar', null, $sessionCookie);
$p4Token = csrf_token($body);
http_request('POST', $base . '/admin/kullanicilar/askiya-al', http_build_query(['id' => $p4AdminId, '_token' => $p4Token]), $sessionCookie);
http_request('POST', $base . '/admin/kullanicilar/sil', http_build_query(['id' => $p4AdminId, 'transfer_to' => $p4Id, '_token' => $p4Token]), $sessionCookie);
http_request('POST', $base . '/admin/kullanicilar/rol', http_build_query(['id' => $p4AdminId, 'role' => 'author', '_token' => $p4Token]), $sessionCookie);
$p4Probe = new PDO('sqlite:' . $dbPath);
$p4AdminAfter = $p4Probe->query('SELECT role, suspended_at FROM users WHERE id = ' . $p4AdminId)->fetch(PDO::FETCH_ASSOC);
$p4Probe = null;
check(($p4AdminAfter['role'] ?? '') === 'admin' && $p4AdminAfter['suspended_at'] === null, 'Son yönetici askıya alınamaz, silinemez ve rolü düşürülemez');
[$status, $body] = http_request('GET', $base . '/admin/kullanicilar', null, $sessionCookie);
$p4Token = csrf_token($body);
http_request('POST', $base . '/admin/kullanicilar/sil', http_build_query(['id' => $p4Id, '_token' => $p4Token]), $sessionCookie);
$p4Probe = new PDO('sqlite:' . $dbPath);
$p4StillThere = (int) $p4Probe->query('SELECT COUNT(*) FROM users WHERE id = ' . $p4Id)->fetchColumn();
$p4Probe = null;
check($p4StillThere === 1, 'Devir alıcısı seçilmeden kullanıcı silinmez');

// Silme ve yazı devri.
$p4Probe = new PDO('sqlite:' . $dbPath);
$p4Probe->exec('UPDATE posts SET author_id = ' . $p4Id . " WHERE slug = '" . $p4PostSlug . "'");
$p4PostId = (int) $p4Probe->query("SELECT id FROM posts WHERE slug = '" . $p4PostSlug . "'")->fetchColumn();
$p4Probe = null;
[$status, $body] = http_request('GET', $base . '/admin/kullanicilar', null, $sessionCookie);
$p4Token = csrf_token($body);
[$status, $body, , $loc] = http_request('POST', $base . '/admin/kullanicilar/sil', http_build_query(['id' => $p4Id, 'transfer_to' => $p4AdminId, '_token' => $p4Token]), $sessionCookie);
$p4Probe = new PDO('sqlite:' . $dbPath);
$p4UserGone = (int) $p4Probe->query('SELECT COUNT(*) FROM users WHERE id = ' . $p4Id)->fetchColumn();
$p4PostAuthor = (int) $p4Probe->query('SELECT author_id FROM posts WHERE id = ' . $p4PostId)->fetchColumn();
$p4Probe = null;
check($status === 302 && $p4UserGone === 0 && $p4PostAuthor === $p4AdminId, 'Kullanıcı silinir ve yazıları seçilen kullanıcıya devredilir');

// ---- Gece 2 / Paket 5: bülten (form, çift onay, tek tıkla ayrılma, KVKK metni, parça gönderim, hata kaydı, dışa aktarma, bileşen) ----
$p5Suffix = (string) time();
$p5Email1 = 'p5abone1-' . $p5Suffix . '@example.com';
$p5Email2 = 'p5abone2-' . $p5Suffix . '@example.com';
[$status, $body] = http_request('GET', $base . '/bulten', null, $sessionCookie);
check($status === 200 && str_contains($body, 'action="' . $base . '/bulten"') && str_contains($body, 'name="consent"') && str_contains($body, '/kvkk') && str_contains($body, 'KVKK'), 'Bülten sayfası KVKK onaylı kayıt formunu gösterir');
$p5Token = csrf_token($body);
[$status] = http_request('POST', $base . '/bulten', http_build_query(['email' => $p5Email1, 'consent' => '1']));
check($status === 419, 'Bülten kaydı CSRF belirteci olmadan reddedilir (419)');
[$status, $body, , $loc] = http_request('POST', $base . '/bulten', http_build_query(['_token' => $p5Token, 'email' => $p5Email1]), $sessionCookie);
$p5Probe = new PDO('sqlite:' . $dbPath);
$p5Stmt = $p5Probe->prepare('SELECT COUNT(*) FROM newsletter_subscribers WHERE email = :e');
$p5Stmt->execute([':e' => $p5Email1]);
$p5NoConsent = (int) $p5Stmt->fetchColumn();
$p5Probe = null;
check($status === 302 && $p5NoConsent === 0, 'KVKK onayı olmadan bülten kaydı oluşmaz');
[$status, $body] = http_request('GET', $base . '/bulten', null, $sessionCookie);
$p5Token = csrf_token($body);
[$status, $body, , $loc] = http_request('POST', $base . '/bulten', http_build_query(['_token' => $p5Token, 'email' => $p5Email1, 'consent' => '1']), $sessionCookie);
$p5Probe = new PDO('sqlite:' . $dbPath);
$p5Row1 = $p5Probe->query("SELECT * FROM newsletter_subscribers WHERE email = '" . $p5Email1 . "'")->fetch(PDO::FETCH_ASSOC);
$p5Probe = null;
check($status === 302 && is_array($p5Row1) && $p5Row1['status'] === 'pending' && $p5Row1['confirmed_at'] === null && $p5Row1['consent_text'] !== '' && $p5Row1['created_at'] !== '' && preg_match('/^[a-f0-9]{64}$/', (string) $p5Row1['token']) === 1, 'Bülten kaydı onay bekleyen abone, KVKK metni ve kayıt zamanıyla saklanır');
$p5Token1 = (string) ($p5Row1['token'] ?? '');
[$status, $body] = http_request('GET', $base . '/bulten/onayla?token=' . $p5Token1);
$p5Probe = new PDO('sqlite:' . $dbPath);
$p5AfterConfirm = $p5Probe->query("SELECT status, confirmed_at FROM newsletter_subscribers WHERE email = '" . $p5Email1 . "'")->fetch(PDO::FETCH_ASSOC);
$p5Probe = null;
check($status === 200 && str_contains($body, 'Abonelik onaylandı') && ($p5AfterConfirm['status'] ?? '') === 'confirmed' && !empty($p5AfterConfirm['confirmed_at']), 'Çift onay bağlantısı aboneliği onaylar');
[$status, $body] = http_request('GET', $base . '/bulten/onayla?token=' . str_repeat('a', 64));
check($status === 404, 'Geçersiz bülten onay bağlantısı 404 döner');

// İkinci abone: ayrılma testi.
[$status, $body] = http_request('GET', $base . '/bulten', null, $sessionCookie);
$p5Token = csrf_token($body);
http_request('POST', $base . '/bulten', http_build_query(['_token' => $p5Token, 'email' => $p5Email2, 'consent' => '1']), $sessionCookie);
$p5Probe = new PDO('sqlite:' . $dbPath);
$p5Row2 = $p5Probe->query("SELECT * FROM newsletter_subscribers WHERE email = '" . $p5Email2 . "'")->fetch(PDO::FETCH_ASSOC);
$p5Probe = null;
$p5Token2 = (string) ($p5Row2['token'] ?? '');
http_request('GET', $base . '/bulten/onayla?token=' . $p5Token2);
[$status, $body] = http_request('GET', $base . '/bulten/ayril?token=' . $p5Token2);
$p5Probe = new PDO('sqlite:' . $dbPath);
$p5AfterUnsub = $p5Probe->query("SELECT status, unsubscribed_at FROM newsletter_subscribers WHERE email = '" . $p5Email2 . "'")->fetch(PDO::FETCH_ASSOC);
$p5Probe = null;
check($status === 200 && str_contains($body, 'aboneliğiniz sona erdi') && ($p5AfterUnsub['status'] ?? '') === 'unsubscribed' && !empty($p5AfterUnsub['unsubscribed_at']), 'Tek tıkla ayrılma bağlantısı aboneliği sona erdirir');

// Parça parça gönderim için 25 onaylı abone hazırla.
$p5Probe = new PDO('sqlite:' . $dbPath);
$p5Insert = $p5Probe->prepare("INSERT INTO newsletter_subscribers (email, status, token, consent_text, ip, created_at, confirmed_at) VALUES (:email, 'confirmed', :token, 'Test onay metni', '127.0.0.1', :now, :now)");
for ($p5i = 1; $p5i <= 24; $p5i++) {
    $p5Insert->execute([
        ':email' => 'p5toplu' . $p5i . '-' . $p5Suffix . '@example.com',
        ':token' => bin2hex(random_bytes(32)),
        ':now' => date('Y-m-d H:i:s'),
    ]);
}
$p5Probe = null;

[$status, $body] = http_request('GET', $base . '/admin/bulten', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Bülten özeti') && str_contains($body, 'Aboneleri CSV olarak indir'), 'Bülten yönetim sayfası açılır');
$p5AdminToken = csrf_token($body);
$p5Consent = 'Test bülten onay metni ' . $p5Suffix;
[$status, $body, , $loc] = http_request('POST', $base . '/admin/bulten/ayarlar', http_build_query(['_token' => $p5AdminToken, 'consent_text' => $p5Consent]), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/bulten', null, $sessionCookie);
check($status === 200 && str_contains($body, $p5Consent), 'Bülten onay metni panelden güncellenir ve formda görünür');
[$status] = http_request('POST', $base . '/admin/bulten/kampanya', http_build_query(['subject' => 'CSRF', 'body' => 'x']), $sessionCookie);
check($status === 419, 'Kampanya oluşturma CSRF belirteci olmadan reddedilir (419)');
[$status, $body] = http_request('GET', $base . '/admin/bulten', null, $sessionCookie);
$p5AdminToken = csrf_token($body);
[$status, $body, , $loc] = http_request('POST', $base . '/admin/bulten/kampanya', http_build_query([
    '_token' => $p5AdminToken,
    'subject' => 'Paket 5 Bülten Testi ' . $p5Suffix,
    'body' => 'Merhaba aboneler, bu bir test bültenidir.',
]), $sessionCookie);
$p5Probe = new PDO('sqlite:' . $dbPath);
$p5Campaign = $p5Probe->query("SELECT * FROM newsletter_campaigns WHERE subject = 'Paket 5 Bülten Testi " . $p5Suffix . "'")->fetch(PDO::FETCH_ASSOC);
$p5Probe = null;
$p5CampaignId = (int) ($p5Campaign['id'] ?? 0);
check($status === 302 && $p5CampaignId > 0 && $p5Campaign['status'] === 'draft' && (int) $p5Campaign['total_count'] === 25, 'Bülten kampanyası taslak olarak onaylı abone sayısıyla oluşturulur');
[$status] = http_request('POST', $base . '/admin/bulten/gonder', http_build_query(['id' => $p5CampaignId]), $sessionCookie);
check($status === 419, 'Kampanya gönderimi CSRF belirteci olmadan reddedilir (419)');

[$status, $body] = http_request('GET', $base . '/admin/bulten', null, $sessionCookie);
$p5AdminToken = csrf_token($body);
[$status, $body, , $loc] = http_request('POST', $base . '/admin/bulten/gonder', http_build_query(['_token' => $p5AdminToken, 'id' => $p5CampaignId]), $sessionCookie);
$p5Probe = new PDO('sqlite:' . $dbPath);
$p5C1 = $p5Probe->query('SELECT * FROM newsletter_campaigns WHERE id = ' . $p5CampaignId)->fetch(PDO::FETCH_ASSOC);
$p5Probe = null;
check($status === 302 && $p5C1['status'] === 'sending' && (int) $p5C1['last_subscriber_id'] > 0 && ((int) $p5C1['sent_count'] + (int) $p5C1['failed_count']) === 20 && $p5C1['finished_at'] === null, 'Kampanya ilk parçada 20 aboneye gönderilir ve gönderiliyor durumunda kalır');
[$status, $body] = http_request('GET', $base . '/admin/bulten', null, $sessionCookie);
$p5AdminToken = csrf_token($body);
[$status, $body, , $loc] = http_request('POST', $base . '/admin/bulten/gonder', http_build_query(['_token' => $p5AdminToken, 'id' => $p5CampaignId]), $sessionCookie);
$p5Probe = new PDO('sqlite:' . $dbPath);
$p5C2 = $p5Probe->query('SELECT * FROM newsletter_campaigns WHERE id = ' . $p5CampaignId)->fetch(PDO::FETCH_ASSOC);
$p5Probe = null;
check($status === 302 && $p5C2['status'] === 'sent' && ((int) $p5C2['sent_count'] + (int) $p5C2['failed_count']) === 25 && !empty($p5C2['finished_at']), 'Kampanya ikinci parçada kalan abonelere gönderilip tamamlanır');
$p5Failed = (int) ($p5C2['failed_count'] ?? 0);
$p5ErrContent = is_file($tmp . '/newsletter-error.log') ? (string) file_get_contents($tmp . '/newsletter-error.log') : '';
check($p5Failed === 0 || (str_contains($p5ErrContent, 'campaign=' . $p5CampaignId) && str_contains($p5ErrContent, 'to=')), 'Başarısız bülten gönderimleri hata günlüğüne yazılır');

$p5Probe = new PDO('sqlite:' . $dbPath);
$p5CsvInsert = $p5Probe->prepare("INSERT INTO newsletter_subscribers (email, status, token, consent_text, ip, created_at, confirmed_at) VALUES (:email, 'confirmed', :token, '=SUM(A1)', '127.0.0.1', :now, :now)");
$p5CsvInsert->execute([
    ':email' => 'p5csv-' . $p5Suffix . '@example.com',
    ':token' => bin2hex(random_bytes(32)),
    ':now' => date('Y-m-d H:i:s'),
]);
$p5Probe = null;
[$status, $csvBody] = http_request('GET', $base . '/admin/bulten/disa-aktar', null, $sessionCookie);
check($status === 200 && str_contains($csvBody, 'eposta,durum,onay_metni') && str_contains($csvBody, $p5Email1) && str_contains($csvBody, 'bülten gönderimleri'), 'Aboneler CSV olarak dışa aktarılır');
check(str_contains($csvBody, "'=SUM(A1)"), 'Bülten CSV dışa aktarımı tablo formüllerini nötrleştirir');
$p5Probe = new PDO('sqlite:' . $dbPath);
$p5DelId = (int) $p5Probe->query("SELECT id FROM newsletter_subscribers WHERE email = '" . $p5Email2 . "'")->fetchColumn();
$p5Probe = null;
[$status, $body] = http_request('GET', $base . '/admin/bulten', null, $sessionCookie);
$p5AdminToken = csrf_token($body);
http_request('POST', $base . '/admin/bulten/abone-sil', http_build_query(['_token' => $p5AdminToken, 'id' => $p5DelId]), $sessionCookie);
$p5Probe = new PDO('sqlite:' . $dbPath);
$p5Gone = (int) $p5Probe->query('SELECT COUNT(*) FROM newsletter_subscribers WHERE id = ' . $p5DelId)->fetchColumn();
$p5Probe = null;
check($p5Gone === 0, 'Abone panelden silinir');

// Bileşen olarak bülten formu.
[$status, $body] = http_request('GET', $base . '/admin/bilesenler', null, $sessionCookie);
$p5AdminToken = csrf_token($body);
[$status, $body, , $loc] = http_request('POST', $base . '/admin/bilesenler/ekle', http_build_query([
    '_token' => $p5AdminToken, 'area' => 'sidebar', 'type' => 'newsletter', 'title' => 'Bülten Aboneliği', 'text' => '',
]), $sessionCookie);
foreach (glob($tmp . '/cache/pages/*.html') ?: [] as $p5CacheFile) {
    @unlink($p5CacheFile);
}
[$status, $body] = http_request('GET', $base . '/');
check($status === 200 && str_contains($body, 'widget-newsletter') && str_contains($body, 'Bülten Aboneliği') && str_contains($body, 'name="consent"') && str_contains($body, 'action="' . $base . '/bulten"'), 'Bülten kayıt formu bileşen olarak ön yüzde görünür');
check(count(glob($tmp . '/cache/pages/*.html') ?: []) === 0, 'Bülten bileşeni varken sayfalar oturuma bağlı formla önbelleğe yazılmaz');
$p5Probe = new PDO('sqlite:' . $dbPath);
$p5WidgetsJson = (string) $p5Probe->query("SELECT value FROM settings WHERE key = 'widgets_sidebar'")->fetchColumn();
$p5Probe = null;
$p5WidgetId = '';
foreach ((array) json_decode($p5WidgetsJson, true) as $p5Widget) {
    if (is_array($p5Widget) && ($p5Widget['type'] ?? '') === 'newsletter') {
        $p5WidgetId = (string) ($p5Widget['id'] ?? '');
    }
}
[$status, $body] = http_request('GET', $base . '/admin/bilesenler', null, $sessionCookie);
$p5AdminToken = csrf_token($body);
http_request('POST', $base . '/admin/bilesenler/sil', http_build_query(['_token' => $p5AdminToken, 'area' => 'sidebar', 'id' => $p5WidgetId]), $sessionCookie);

// ---- Gece 2 / Paket 6: anket ve test eklentileri (kısa kod, tekrar sınırı, sonuç grafiği, panel) ----
[$status, $body] = http_request('GET', $base . '/admin/eklentiler', null, $sessionCookie);
$p6Token = csrf_token($body);
check($status === 200 && str_contains($body, 'Anket') && str_contains($body, 'Test'), 'Anket ve Test eklentileri Eklentiler sayfasında listelenir');
http_request('POST', $base . '/admin/eklentiler/etkinlestir', http_build_query(['slug' => 'anket', '_token' => $p6Token]), $sessionCookie);
http_request('POST', $base . '/admin/eklentiler/etkinlestir', http_build_query(['slug' => 'test', '_token' => $p6Token]), $sessionCookie);
$p6Probe = new PDO('sqlite:' . $dbPath);
$p6Active = (string) $p6Probe->query("SELECT value FROM settings WHERE key = 'active_plugins'")->fetchColumn();
$p6Probe = null;
check(str_contains($p6Active, 'anket') && str_contains($p6Active, 'test'), 'Anket ve Test eklentileri etkinleştirilir');
[$status, $body] = http_request('GET', $base . '/admin/anket', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Yeni anket') && str_contains($body, 'Anketler'), 'Anket yönetim sayfası açılır');
check(str_contains($body, '/admin/anket') && str_contains($body, 'Anketler'), 'Anket eklentisi panel menüsüne eklenir');
[$status] = http_request('POST', $base . '/admin/anket/olustur', http_build_query(['question' => 'CSRF', 'options' => "A\nB"]), $sessionCookie);
check($status === 419, 'Anket oluşturma CSRF belirteci olmadan reddedilir (419)');
[$status, $body] = http_request('GET', $base . '/admin/anket', null, $sessionCookie);
$p6Token = csrf_token($body);
[$status, $body, , $loc] = http_request('POST', $base . '/admin/anket/olustur', http_build_query(['_token' => $p6Token, 'question' => 'En sevilen renk?', 'options' => "Kırmızı\nMavi\nYeşil"]), $sessionCookie);
$p6Probe = new PDO('sqlite:' . $dbPath);
$p6Poll = $p6Probe->query("SELECT * FROM anket_polls WHERE question = 'En sevilen renk?'")->fetch(PDO::FETCH_ASSOC);
$p6Probe = null;
$p6PollId = (int) ($p6Poll['id'] ?? 0);
check($status === 302 && $p6PollId > 0 && count((array) json_decode((string) ($p6Poll['options'] ?? '[]'), true)) === 3, 'Panelden anket oluşturulur');

$p6PollSlug = 'paket6-anket-yazisi-' . $p5Suffix;
[$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
http_request('POST', $base . '/admin/posts', http_build_query([
    '_token' => csrf_token($body),
    'title' => 'Paket 6 Anket Yazısı',
    'slug' => $p6PollSlug,
    'content' => '<p>Anket denemesi.</p>[anket=' . $p6PollId . ']',
    'status' => 'published',
]), $sessionCookie);
[$status, $body, $p6VoterCookie] = http_request('GET', $base . '/' . $p6PollSlug);
check($status === 200 && str_contains($body, 'id="anket-' . $p6PollId . '"') && str_contains($body, 'action="' . $base . '/anket/oy"') && str_contains($body, 'En sevilen renk?') && substr_count($body, 'name="option"') === 3, 'Anket kısa kodu yazıda oy formunu gösterir');
$p6VoterSession = 'tamio_session=' . $p6VoterCookie;
$p6VoteToken = csrf_token($body);
[$status] = http_request('POST', $base . '/anket/oy', http_build_query(['poll_id' => $p6PollId, 'option' => '0', 'return' => '/' . $p6PollSlug]));
check($status === 419, 'Anket oyu CSRF belirteci olmadan reddedilir (419)');
[$status, $body, , $loc] = http_request('POST', $base . '/anket/oy', http_build_query([
    '_token' => $p6VoteToken, 'poll_id' => $p6PollId, 'option' => '0', 'return' => '/' . $p6PollSlug,
]), $p6VoterSession);
$p6Probe = new PDO('sqlite:' . $dbPath);
$p6Votes = $p6Probe->query('SELECT option_index FROM anket_votes WHERE poll_id = ' . $p6PollId)->fetchAll(PDO::FETCH_COLUMN);
$p6Probe = null;
check($status === 302 && count($p6Votes) === 1 && (int) $p6Votes[0] === 0, 'Anket oyu kaydedilir');
[$status, $body] = http_request('GET', $base . '/' . $p6PollSlug, null, $p6VoterSession);
check($status === 200 && str_contains($body, 'Bu ankette oy kullandınız') && str_contains($body, 'anket-results') && str_contains($body, 'anket-bar-fill') && str_contains($body, 'width:100.0%') && str_contains($body, 'Toplam 1 oy'), 'Oy sonrası anket sonuç grafiği gösterilir');
[$status, $body] = http_request('GET', $base . '/' . $p6PollSlug, null, $p6VoterSession);
$p6VoteToken = csrf_token($body);
[$status, $body, , $loc] = http_request('POST', $base . '/anket/oy', http_build_query([
    '_token' => $p6VoteToken, 'poll_id' => $p6PollId, 'option' => '1', 'return' => '/' . $p6PollSlug,
]), $p6VoterSession);
$p6Probe = new PDO('sqlite:' . $dbPath);
$p6VoteCount = (int) $p6Probe->query('SELECT COUNT(*) FROM anket_votes WHERE poll_id = ' . $p6PollId)->fetchColumn();
$p6VoteOption = (int) $p6Probe->query('SELECT option_index FROM anket_votes WHERE poll_id = ' . $p6PollId)->fetchColumn();
$p6Probe = null;
check($status === 302 && $p6VoteCount === 1 && $p6VoteOption === 0, 'Aynı ziyaretçi ikinci kez oy veremez (tekrar oy sınırı)');
[$status, $body] = http_request('GET', $base . '/admin/anket', null, $sessionCookie);
check($status === 200 && str_contains($body, 'anket-admin-chart') && str_contains($body, 'Toplam 1 oy') && str_contains($body, '[anket=' . $p6PollId . ']'), 'Panel anket sonuç grafiğini ve kısa kodu gösterir');
[$status, $body, $p6EvilCookie] = http_request('GET', $base . '/' . $p6PollSlug, null, '', "User-Agent: TamioReturnTest\r\n");
$p6EvilToken = csrf_token($body);
[$status, $body, , $p6EvilLoc] = http_request('POST', $base . '/anket/oy', http_build_query([
    '_token' => $p6EvilToken, 'poll_id' => $p6PollId, 'option' => '2', 'return' => "/kotu\x01yol",
]), 'tamio_session=' . $p6EvilCookie, "User-Agent: TamioReturnTest\r\n");
check($status === 302 && !str_contains((string) $p6EvilLoc, 'kotu'), 'Anket dönüş adresindeki denetim karakteri engellenir');

// Test eklentisi.
[$status, $body] = http_request('GET', $base . '/admin/test', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Yeni test') && str_contains($body, 'Testler'), 'Test yönetim sayfası açılır');
[$status] = http_request('POST', $base . '/admin/test/olustur', http_build_query(['title' => 'CSRF', 'questions' => 'A | B | 1']), $sessionCookie);
check($status === 419, 'Test oluşturma CSRF belirteci olmadan reddedilir (419)');
$p6Token = csrf_token($body);
[$status, $body, , $loc] = http_request('POST', $base . '/admin/test/olustur', http_build_query([
    '_token' => $p6Token,
    'title' => 'Temel Matematik Testi',
    'questions' => "2 + 2 kaçtır? | 3 | 4 | 5 | 2\n1 + 1 kaçtır? | 1 | 2 | 3 | 2",
]), $sessionCookie);
$p6Probe = new PDO('sqlite:' . $dbPath);
$p6Quiz = $p6Probe->query("SELECT * FROM test_quizzes WHERE title = 'Temel Matematik Testi'")->fetch(PDO::FETCH_ASSOC);
$p6Probe = null;
$p6QuizId = (int) ($p6Quiz['id'] ?? 0);
check($status === 302 && $p6QuizId > 0 && count((array) json_decode((string) ($p6Quiz['questions'] ?? '[]'), true)) === 2, 'Panelden iki soruluk test oluşturulur');
$p6QuizSlug = 'paket6-test-yazisi-' . $p5Suffix;
[$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
http_request('POST', $base . '/admin/posts', http_build_query([
    '_token' => csrf_token($body),
    'title' => 'Paket 6 Test Yazısı',
    'slug' => $p6QuizSlug,
    'content' => '<p>Test denemesi.</p>[test=' . $p6QuizId . ']',
    'status' => 'published',
]), $sessionCookie);
[$status, $body, $p6QuizCookie] = http_request('GET', $base . '/' . $p6QuizSlug);
check($status === 200 && str_contains($body, 'id="test-' . $p6QuizId . '"') && substr_count($body, '<fieldset') === 2 && substr_count($body, 'name="answers[') === 6, 'Test kısa kodu yazıda soruları ve seçenekleri gösterir');
$p6QuizSession = 'tamio_session=' . $p6QuizCookie;
$p6QuizToken = csrf_token($body);
[$status] = http_request('POST', $base . '/test/coz', http_build_query(['quiz_id' => $p6QuizId, 'answers' => ['0' => '1', '1' => '1']]));
check($status === 419, 'Test gönderimi CSRF belirteci olmadan reddedilir (419)');
[$status, $body, , $loc] = http_request('POST', $base . '/test/coz', http_build_query([
    '_token' => $p6QuizToken, 'quiz_id' => $p6QuizId, 'return' => '/' . $p6QuizSlug,
    'answers' => ['0' => '0', '1' => '1'],
]), $p6QuizSession);
$p6Probe = new PDO('sqlite:' . $dbPath);
$p6Result = $p6Probe->query('SELECT * FROM test_results WHERE quiz_id = ' . $p6QuizId)->fetch(PDO::FETCH_ASSOC);
$p6Probe = null;
check($status === 302 && is_array($p6Result) && (int) $p6Result['score'] === 1 && (int) $p6Result['total'] === 2, 'Test yanıtları puanlanır (1 / 2)');
[$status, $body] = http_request('GET', $base . '/' . $p6QuizSlug, null, $p6QuizSession);
check($status === 200 && str_contains($body, 'Sonucunuz: <strong>1 / 2</strong>') && str_contains($body, 'test-results') && str_contains($body, 'test-bar-fill') && str_contains($body, 'doğru cevap') && str_contains($body, 'sizin cevabınız'), 'Test sonucu ve soru bazlı sonuç grafiği gösterilir');
$p6FirstToken = $p6QuizToken;
[$status, $body] = http_request('GET', $base . '/' . $p6QuizSlug, null, $p6QuizSession);
$p6QuizToken = csrf_token($body);
[$status, $body, , $loc] = http_request('POST', $base . '/test/coz', http_build_query([
    '_token' => $p6QuizToken, 'quiz_id' => $p6QuizId, 'return' => '/' . $p6QuizSlug,
    'answers' => ['0' => '1', '1' => '1'],
]), $p6QuizSession);
$p6Probe = new PDO('sqlite:' . $dbPath);
$p6ResultCount = (int) $p6Probe->query('SELECT COUNT(*) FROM test_results WHERE quiz_id = ' . $p6QuizId)->fetchColumn();
$p6Probe = null;
check($status === 302 && $p6ResultCount === 1, 'Aynı ziyaretçi testi ikinci kez çözemez (tekrar sınırı)');
[$status, $body] = http_request('GET', $base . '/admin/test', null, $sessionCookie);
check($status === 200 && str_contains($body, 'test-admin-chart') && str_contains($body, '1 çözüm') && str_contains($body, '[test=' . $p6QuizId . ']'), 'Panel test sonuç grafiğini ve kısa kodu gösterir');

// Kısa kod içeren sayfa önbelleğe yazılmaz.
$p6PageSlug = 'paket6-anket-sayfasi-' . $p5Suffix;
[$status, $body] = http_request('GET', $base . '/admin/pages/new', null, $sessionCookie);
http_request('POST', $base . '/admin/pages', http_build_query([
    '_token' => csrf_token($body),
    'title' => 'Paket 6 Anket Sayfası',
    'slug' => $p6PageSlug,
    'content' => '<p>Sayfa anketi.</p>[anket=' . $p6PollId . ']',
    'status' => 'published',
]), $sessionCookie);
foreach (glob($tmp . '/cache/pages/*.html') ?: [] as $p6CacheFile) {
    @unlink($p6CacheFile);
}
[$status, $body] = http_request('GET', $base . '/' . $p6PageSlug);
check($status === 200 && str_contains($body, 'id="anket-' . $p6PollId . '"') && count(glob($tmp . '/cache/pages/*.html') ?: []) === 0, 'Kısa kod içeren sayfa önbelleğe yazılmaz');

// Temizlik: eklentileri devre dışı bırak.
[$status, $body] = http_request('GET', $base . '/admin/eklentiler', null, $sessionCookie);
$p6Token = csrf_token($body);
http_request('POST', $base . '/admin/eklentiler/devre-disi', http_build_query(['slug' => 'anket', '_token' => $p6Token]), $sessionCookie);
http_request('POST', $base . '/admin/eklentiler/devre-disi', http_build_query(['slug' => 'test', '_token' => $p6Token]), $sessionCookie);

// ---- Tema özelleştirme: varsayılanlar tema paletinden gelir, kayıt yalnızca o temayı etkiler ----
[$status, $body] = http_request('GET', $base . '/admin/tema-ozellestir', null, $sessionCookie);
$themeToken = csrf_token($body);
check($status === 200 && str_contains($body, 'name="theme_brand_soft"') && str_contains($body, 'value="#287e65"'), 'Tema özelleştir varsayılanları etkin temanın paletinden gelir');
check(str_contains($body, '--brand-soft') && str_contains($body, 'data-theme-preview'), 'Tema özelleştir eksik değişkenleri ve canlı önizlemeyi gösterir');
[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/tema-ozellestir', http_build_query([
    'theme_brand' => '#123456',
    'theme_brand_dark' => '#102030',
    'theme_brand_soft' => '#fedcba',
    'theme_bg' => '#fafafa',
    'theme_surface' => '#ffffff',
    'theme_ink' => '#222222',
    'theme_muted' => '#777777',
    'theme_line' => '#dddddd',
    'theme_font' => 'sans',
    'theme_radius' => '12',
    '_token' => $themeToken,
]), $sessionCookie);
check($status === 302 && is_string($loc) && str_contains($loc, '/admin/tema-ozellestir'), 'Tema özelleştirme kaydı yönlendirir');
[$status, $body] = http_request('GET', $base . '/', null, $sessionCookie);
check($status === 200 && str_contains($body, '--brand: #123456') && str_contains($body, '--brand-soft: #fedcba') && str_contains($body, '--radius: 12px'), 'Tema CSS değişkenleri herkese açık sayfada görünür');
[$status, $body] = http_request('GET', $base . '/?theme_preview=gazete', null, $sessionCookie);
check($status === 200 && !str_contains($body, 'theme-custom-vars') && !str_contains($body, '--brand: #123456'), 'Tema özelleştirme yalnızca kaydedildiği temayı etkiler');
http_request('POST', $base . '/admin/tema-ozellestir', http_build_query([
    'theme_brand_soft' => 'red',
    '_token' => $themeToken,
]), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/', null, $sessionCookie);
check(str_contains($body, '--brand-soft: #fedcba'), 'Geçersiz renk değeri kaydedilmiş ayarı bozmaz');
[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/tema-ozellestir', http_build_query([
    'theme_brand' => '#123456',
    'theme_brand_soft' => '#fedcba',
    'reset_brand' => '1',
    'reset_brand_soft' => '1',
    'reset_radius' => '1',
    'theme_font' => 'sans',
    '_token' => $themeToken,
]), $sessionCookie);
$resetStatus = $status;
[$status, $body] = http_request('GET', $base . '/', null, $sessionCookie);
check($resetStatus === 302 && !str_contains($body, '--brand: #123456') && !str_contains($body, '--brand-soft: #fedcba') && !str_contains($body, '--radius: 12px'), 'Temaya dön seçeneği temanın kendi paletine döndürür');
// Atlas temasında özelleştirme varsayılanları ve kaydı çalışır.
http_request('POST', $base . '/admin/temalar/aktif', http_build_query(['slug' => 'atlas', '_token' => $themeToken]), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/admin/tema-ozellestir', null, $sessionCookie);
check($status === 200 && str_contains($body, 'value="#1f6f54"') && str_contains($body, 'Atlas'), 'Atlas teması özelleştirme varsayılanları kendi paletinden gelir');
$atlasToken = csrf_token($body);
[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/tema-ozellestir', http_build_query([
    'theme_brand' => '#0a5c3e',
    '_token' => $atlasToken,
]), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/', null, $sessionCookie);
check($status === 200 && str_contains($body, '--brand: #0a5c3e') && str_contains($body, '/themes/atlas/style.css'), 'Atlas temasında renk özelleştirmesi ön yüze uygulanır');
http_request('POST', $base . '/admin/tema-ozellestir', http_build_query([
    'reset_brand' => '1',
    '_token' => $atlasToken,
]), $sessionCookie);
http_request('POST', $base . '/admin/temalar/aktif', http_build_query(['slug' => 'default', '_token' => $atlasToken]), $sessionCookie);

// ---- Klasör tabanlı şablon temaları (WordPress tarzı) ----
$rmrf = static function (string $dir) use (&$rmrf): void {
    if (is_link($dir) || is_file($dir)) {
        @unlink($dir);
        return;
    }
    clearstatcache(true, $dir);
    if (!is_dir($dir)) {
        return;
    }
    foreach (@scandir($dir) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $rmrf($dir . '/' . $entry);
    }
    @rmdir($dir);
};
$themesDir = $root . '/public/themes';
[$status, $body] = http_request('GET', $base . '/admin/temalar', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Yeni tema oluştur') && str_contains($body, 'Tema yükle (zip)'), 'Temalar sayfası klasör teması araçlarını gösterir');
$themeSlug = 'test-tema-' . time();
$themeToken = csrf_token($body);
[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/temalar/yeni', http_build_query([
    'name' => $themeSlug,
    '_token' => $themeToken,
]), $sessionCookie);
$themeDir = $themesDir . '/' . $themeSlug;
check($status === 302 && is_string($loc) && str_contains($loc, '/admin/temalar/duzenle?tema=' . $themeSlug), 'Yeni klasör teması oluşturulur');
check(is_file($themeDir . '/style.css') && is_file($themeDir . '/theme.json') && is_file($themeDir . '/layout.php') && is_file($themeDir . '/templates/home.php'), 'Tema klasörü style.css, layout ve şablon kopyalarıyla oluşur');

[$status, $body] = http_request('GET', $base . '/admin/temalar/duzenle?tema=' . $themeSlug . '&dosya=layout.php', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Dosya düzenle') && str_contains($body, 'value="layout.php"') && str_contains($body, 'templates/home.php'), 'Tema dosya düzenleyici dosya listesini gösterir');
$fileToken = csrf_token($body);
$layoutOriginal = (string) file_get_contents($themeDir . '/layout.php');
[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/temalar/kaydet', http_build_query([
    'slug' => $themeSlug,
    'file' => 'layout.php',
    'content' => str_replace('</body>', '<!-- TEMA-LAYOUT-MARKER --></body>', $layoutOriginal),
    '_token' => $fileToken,
]), $sessionCookie);
check($status === 302 && str_contains((string) file_get_contents($themeDir . '/layout.php'), 'TEMA-LAYOUT-MARKER'), 'Tema layout dosyası panelden kaydedilir');
$homeOriginal = (string) file_get_contents($themeDir . '/templates/home.php');
[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/temalar/kaydet', http_build_query([
    'slug' => $themeSlug,
    'file' => 'templates/home.php',
    'content' => $homeOriginal . "\n<p class=\"theme-marker\">TEMA TESTI</p>\n",
    '_token' => $fileToken,
]), $sessionCookie);
check($status === 302 && str_contains((string) file_get_contents($themeDir . '/templates/home.php'), 'theme-marker'), 'Tema şablon dosyası panelden kaydedilir');

http_request('POST', $base . '/admin/temalar/kaydet', http_build_query([
    'slug' => $themeSlug,
    'file' => '../../config/config.php',
    'content' => 'HACK',
    '_token' => $fileToken,
]), $sessionCookie);
check(!str_contains((string) file_get_contents($root . '/config/config.php'), 'HACK'), 'Tema dosya düzenleyici path traversal reddeder');

[$status, $body] = http_request('GET', $base . '/', null, $sessionCookie);
check($status === 200 && !str_contains($body, 'TEMA-LAYOUT-MARKER') && !str_contains($body, 'theme-marker'), 'Kaydedilen tema etkin olmadan sitede görünmez');
[$status, $body] = http_request('GET', $base . '/?theme_preview=' . $themeSlug, null, $sessionCookie);
check($status === 200 && str_contains($body, 'TEMA-LAYOUT-MARKER') && str_contains($body, 'theme-marker') && str_contains($body, '/themes/' . $themeSlug . '/style.css'), 'Tema önizlemesi giriş yapmış yöneticiye şablonları gösterir');
[$status, $body] = http_request('GET', $base . '/?theme_preview=' . $themeSlug);
check($status === 200 && !str_contains($body, 'TEMA-LAYOUT-MARKER') && !str_contains($body, 'theme-marker'), 'Tema önizlemesi oturumsuz ziyaretçiye kapalıdır');

[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/temalar/aktif', http_build_query([
    'slug' => $themeSlug,
    '_token' => $fileToken,
]), $sessionCookie);
check($status === 302, 'Klasör teması etkinleştirilir');
[$status, $body] = http_request('GET', $base . '/');
check($status === 200 && str_contains($body, 'TEMA-LAYOUT-MARKER') && str_contains($body, 'theme-marker'), 'Etkin klasör teması ön yüzde kendi şablonlarını kullanır');

[$status, $body] = http_request('GET', $base . '/admin/temalar/duzenle?tema=' . $themeSlug . '&dosya=templates/home.php', null, $sessionCookie);
$revision = '';
if (preg_match('/name="revision" value="([^"]+)"/', $body, $rm)) {
    $revision = $rm[1];
}
$restoreToken = csrf_token($body);
[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/temalar/geri-al', http_build_query([
    'slug' => $themeSlug,
    'file' => 'templates/home.php',
    'revision' => $revision,
    '_token' => $restoreToken,
]), $sessionCookie);
check($revision !== '' && $status === 302 && !str_contains((string) file_get_contents($themeDir . '/templates/home.php'), 'theme-marker'), 'Tema dosyasının önceki sürümü geri yüklenir');
[$status, $body] = http_request('GET', $base . '/');
check($status === 200 && str_contains($body, 'TEMA-LAYOUT-MARKER') && !str_contains($body, 'theme-marker'), 'Geri alınan şablon ön yüzde hemen geçerli olur');

[$status, $body] = http_request('GET', $base . '/admin/tema-ozellestir', null, $sessionCookie);
$cssToken = csrf_token($body);
check(str_contains($body, 'name="theme_custom_css"'), 'Tema özelleştir sayfası ek CSS alanını gösterir');
$customizeFields = [
    'theme_brand' => '#123456',
    'theme_brand_dark' => '#102030',
    'theme_brand_soft' => '#fedcba',
    'theme_bg' => '#fafafa',
    'theme_surface' => '#ffffff',
    'theme_ink' => '#222222',
    'theme_muted' => '#777777',
    'theme_line' => '#dddddd',
    'theme_font' => 'sans',
    'theme_radius' => '12',
];
[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/tema-ozellestir', http_build_query($customizeFields + [
    'theme_custom_css' => '.tema-ek { color: #abcdef; }',
    '_token' => $cssToken,
]), $sessionCookie);
check($status === 302, 'Ek CSS kaydedilir');
[$status, $body] = http_request('GET', $base . '/');
check($status === 200 && str_contains($body, '<style id="theme-custom-css">') && str_contains($body, '.tema-ek { color: #abcdef; }'), 'Ek CSS ön yüzde yayımlanır');
[$status, $body] = http_request('GET', $base . '/?theme_preview=gece', null, $sessionCookie);
check($status === 200 && !str_contains($body, '.tema-ek { color: #abcdef; }') && !str_contains($body, 'theme-custom-vars'), 'Ek CSS ve renkler başka temanın önizlemesinde görünmez');
http_request('POST', $base . '/admin/tema-ozellestir', http_build_query($customizeFields + [
    'theme_custom_css' => '</style><script>alert(1)</script>',
    '_token' => $cssToken,
]), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/');
check(!str_contains($body, '<script>alert(1)</script>') && str_contains($body, '.tema-ek { color: #abcdef; }'), 'Ek CSS içinde </style> kabul edilmez');

$zipSlug = 'zip-tema-' . time();
$zipTmp = $tmp . '/' . $zipSlug . '.zip';
if (class_exists('ZipArchive')) {
    $zip = new ZipArchive();
    $zip->open($zipTmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString($zipSlug . '/style.css', "/*\nTheme Name: {$zipSlug}\nVersion: 2.0\n*/\n:root{--zip-test:1;}\n");
    $zip->addFromString($zipSlug . '/theme.json', json_encode(['name' => $zipSlug, 'version' => '2.0']));
    $zip->addFromString($zipSlug . '/templates/ozel.php', "<?php echo 'ZIP-TEMA-MARKER';\n");
    $zip->close();
    [$status, $body] = http_request('GET', $base . '/admin/temalar', null, $sessionCookie);
    $zipToken = csrf_token($body);
    [$status, $body, $c, $loc] = http_multipart($base . '/admin/temalar/ice-aktar', ['_token' => $zipToken, 'name' => ''], 'theme_zip', $zipSlug . '.zip', (string) file_get_contents($zipTmp), $sessionCookie);
    check($status === 302 && str_contains((string) $loc, '/admin/temalar/duzenle?tema=' . $zipSlug), 'Tema zip dosyası yüklenir');
    check(is_file($themesDir . '/' . $zipSlug . '/style.css') && is_file($themesDir . '/' . $zipSlug . '/theme.json') && is_file($themesDir . '/' . $zipSlug . '/templates/ozel.php') && !is_dir($themesDir . '/' . $zipSlug . '/' . $zipSlug), 'Zip içindeki tema klasörü doğru çıkarılır');
    $zipTraversalSlug = 'kotu-zip-' . time();
    $zipEvil = $tmp . '/' . $zipTraversalSlug . '.zip';
    $badZip = new ZipArchive();
    $badZip->open($zipEvil, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $badZip->addFromString($zipTraversalSlug . '/style.css', '/*\nTheme Name: ' . $zipTraversalSlug . '\n*/\n');
    $badZip->addFromString($zipTraversalSlug . '/../../evil.php', '<?php echo "evil";');
    $badZip->close();
    [$status, $body, $c, $loc] = http_multipart($base . '/admin/temalar/ice-aktar', ['_token' => $zipToken, 'name' => $zipTraversalSlug], 'theme_zip', 'kotu.zip', (string) file_get_contents($zipEvil), $sessionCookie);
    check($status === 302 && !is_file($themesDir . '/' . $zipTraversalSlug . '/style.css') && !is_file($root . '/public/evil.php'), 'Zip içindeki path traversal reddedilir');
    @unlink($zipEvil);
    @unlink($zipTmp);
} else {
    check(true, 'Zip eklentisi yok; zip testleri atlandı');
}

[$status, $body] = http_request('GET', $base . '/admin/temalar', null, $sessionCookie);
$dupToken = csrf_token($body);
[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/temalar/kopyala', http_build_query([
    'source' => $themeSlug,
    '_token' => $dupToken,
]), $sessionCookie);
$dupSlug = $themeSlug . '-kopya';
check($status === 302 && is_dir($themesDir . '/' . $dupSlug) && is_file($themesDir . '/' . $dupSlug . '/style.css'), 'Klasör teması kopyalanır');
http_request('POST', $base . '/admin/temalar/sil', http_build_query(['slug' => $themeSlug, '_token' => $dupToken]), $sessionCookie);
check(is_dir($themeDir), 'Etkin tema silinmez');
http_request('POST', $base . '/admin/temalar/aktif', http_build_query(['slug' => 'default', '_token' => $dupToken]), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/');
check($status === 200 && !str_contains($body, 'TEMA-LAYOUT-MARKER'), 'Varsayılan temaya dönünce çekirdek şablonlar kullanılır');
foreach ([$themeSlug, $dupSlug, $zipSlug] as $cleanupSlug) {
    http_request('POST', $base . '/admin/temalar/sil', http_build_query(['slug' => $cleanupSlug, '_token' => $dupToken]), $sessionCookie);
    $rmrf($themesDir . '/' . $cleanupSlug);
    $rmrf($tmp . '/theme-history/' . $cleanupSlug);
}
check(!is_dir($themeDir) && !is_dir($themesDir . '/' . $dupSlug), 'Test temaları silinir');

// ---- Tema hiyerarşisi, functions.php, parça ve üst tema (child theme) testleri ----
$parentSlug = 'ust-tema-' . time();
$childSlug = 'alt-tema-' . time();
$indexSlug = 'indeks-tema-' . time();
$parentDir = $themesDir . '/' . $parentSlug;
$childDir = $themesDir . '/' . $childSlug;
$indexDir = $themesDir . '/' . $indexSlug;
foreach ([$parentDir, $childDir, $indexDir] as $hDir) {
    mkdir($hDir . '/templates', 0775, true);
}
file_put_contents($parentDir . '/style.css', "/*\nTheme Name: Ust Tema\n*/\n:root{--ust:1;}\n");
file_put_contents($parentDir . '/theme.json', json_encode(['name' => 'Ust Tema', 'version' => '1.0.0']));
file_put_contents($parentDir . '/layout.php', <<<'PHP'
<?php declare(strict_types=1); ?><!DOCTYPE html>
<html lang="tr"><head><title>Ust</title><?php theme_head(); ?></head>
<body data-layout="UST-LAYOUT"><?= $content ?></body></html>
PHP);
file_put_contents($parentDir . '/functions.php', <<<'PHP'
<?php
declare(strict_types=1);
function ust_tema_marker(): string { return 'PARENT-FN'; }
PHP);
file_put_contents($parentDir . '/templates/home.php', "<?php declare(strict_types=1); ?><div>PARENT-HOME-MARKER <?= ust_tema_marker() ?> <?= function_exists('alt_tema_marker') ? alt_tema_marker() : 'NO-CHILD-FN' ?><?php theme_part('kutu'); ?></div>\n");
mkdir($parentDir . '/parts', 0775, true);
file_put_contents($parentDir . '/parts/kutu.php', "<?php declare(strict_types=1); ?><span>PART-MARKER</span>\n");

file_put_contents($childDir . '/style.css', "/*\nTheme Name: Alt Tema\n*/\n:root{--alt:1;}\n");
file_put_contents($childDir . '/theme.json', json_encode(['name' => 'Alt Tema', 'version' => '1.0.0', 'template' => $parentSlug]));
file_put_contents($childDir . '/functions.php', <<<'PHP'
<?php
declare(strict_types=1);
function alt_tema_marker(): string { return 'CHILD-FN'; }
PHP);

file_put_contents($indexDir . '/style.css', "/*\nTheme Name: Indeks Tema\n*/\n");
file_put_contents($indexDir . '/theme.json', json_encode(['name' => 'Indeks Tema']));
file_put_contents($indexDir . '/templates/index.php', "<?php declare(strict_types=1); ?><div>INDEX-FALLBACK-MARKER</div>\n");

[$status, $body] = http_request('GET', $base . '/admin/temalar', null, $sessionCookie);
$hThemeToken = csrf_token($body);
http_request('POST', $base . '/admin/temalar/aktif', http_build_query(['slug' => $childSlug, '_token' => $hThemeToken]), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/');
$parentCss = strpos($body, '/themes/' . $parentSlug . '/style.css');
$childCss = strpos($body, '/themes/' . $childSlug . '/style.css');
check(
    $status === 200
        && str_contains($body, 'PARENT-HOME-MARKER')
        && str_contains($body, 'PARENT-FN')
        && str_contains($body, 'CHILD-FN')
        && str_contains($body, 'PART-MARKER')
        && str_contains($body, 'UST-LAYOUT'),
    'Üst tema şablonları, layout, functions.php ve parts/ parçaları alt temada kullanılır'
);
check($parentCss !== false && $childCss !== false && $parentCss < $childCss, 'Üst tema stili alt temadan önce yüklenir');

foreach (glob($tmp . '/cache/pages/*.html') ?: [] as $cacheFile) {
    @unlink($cacheFile);
}
file_put_contents($childDir . '/templates/front-page.php', "<?php declare(strict_types=1); ?><div>FRONT-PAGE-MARKER</div>\n");
[$status, $body] = http_request('GET', $base . '/');
check($status === 200 && str_contains($body, 'FRONT-PAGE-MARKER') && !str_contains($body, 'PARENT-HOME-MARKER'), 'front-page.php şablonu home.php ve üst tema şablonundan önce gelir');

http_request('POST', $base . '/admin/temalar/aktif', http_build_query(['slug' => $indexSlug, '_token' => $hThemeToken]), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/');
check($status === 200 && str_contains($body, 'INDEX-FALLBACK-MARKER'), 'Tema şablonu yoksa index.php adayı kullanılır');
[$status, $body] = http_request('GET', $base . '/ara');
check($status === 200 && str_contains($body, 'INDEX-FALLBACK-MARKER'), 'search.php yoksa index.php adayı arama sayfasına düşer');

http_request('POST', $base . '/admin/temalar/aktif', http_build_query(['slug' => 'default', '_token' => $hThemeToken]), $sessionCookie);
foreach ([$parentSlug, $childSlug, $indexSlug] as $cleanupSlug) {
    $rmrf($themesDir . '/' . $cleanupSlug);
    $rmrf($tmp . '/theme-history/' . $cleanupSlug);
}
check(!is_dir($parentDir) && !is_dir($childDir) && !is_dir($indexDir), 'Hiyerarşi test temaları silinir');

// ---- Webhook kuyruğu ve yeniden deneme testi ----
// Ayrı bir alıcı sunucu kullanılır; tek iş parçacıklı yerleşik sunucu kendine istek atarken kilitlenir.
$hookDir = $tmp . '/hooks';
if (!is_dir($hookDir)) {
    mkdir($hookDir, 0777, true);
}
file_put_contents($hookDir . '/ok.php', "<?php http_response_code(200); echo 'ok';");
file_put_contents($hookDir . '/fail.php', "<?php http_response_code(500); echo 'fail';");
file_put_contents($hookDir . '/redirect.php', "<?php http_response_code(302); header('Location: /ok.php');");
$hookPort = 8098;
$hookCmd = escapeshellarg(PHP_BINARY) . ' -S 127.0.0.1:' . $hookPort . ' -t ' . escapeshellarg($hookDir);
$hookProc = proc_open($hookCmd, [
    0 => ['pipe', 'r'],
    1 => ['file', $tmp . '/hooks.log', 'w'],
    2 => ['file', $tmp . '/hooks.err', 'w'],
], $pipes, $root, $env);
if (is_resource($hookProc)) {
    fclose($pipes[0]);
}
$hookReady = false;
for ($i = 0; $i < 50; $i++) {
    [$hs] = http_request('GET', "http://127.0.0.1:{$hookPort}/ok.php");
    if ($hs !== 0) {
        $hookReady = true;
        break;
    }
    usleep(100000);
}
check($hookReady, 'Webhook alıcı sunucusu başlar');
$okUrl = "http://127.0.0.1:{$hookPort}/ok.php";
$failUrl = "http://127.0.0.1:{$hookPort}/fail.php";
$redirectUrl = "http://127.0.0.1:{$hookPort}/redirect.php";

[$status, $body] = http_request('GET', $base . '/admin/webhooks', null, $sessionCookie);
$whToken = csrf_token($body);
[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/webhooks', http_build_query([
    'url' => $okUrl,
    'event' => 'test.ping',
    'secret' => '',
    '_token' => $whToken,
]), $sessionCookie);
check($status === 302 && is_string($loc) && str_contains($loc, '/admin/webhooks'), 'Başarılı webhook adresi eklenir');

[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/webhooks', http_build_query([
    'url' => $redirectUrl,
    'event' => 'test.ping',
    'secret' => '',
    '_token' => $whToken,
]), $sessionCookie);
check($status === 302, 'Redirecting webhook endpoint is added');

[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/webhooks/test', http_build_query([
    '_token' => $whToken,
]), $sessionCookie);
check($status === 302 && is_string($loc) && str_contains($loc, '/admin/webhooks'), 'Webhook test ucu yönlendirir');
[$status, $body] = http_request('GET', $base . '/admin/webhooks', null, $sessionCookie);
check($status === 200 && str_contains($body, 'sent'), 'Başarılı webhook denemesi kuyrukta gönderildi durumundadır');

[$status, $body] = http_request('GET', $base . '/admin/webhooks', null, $sessionCookie);
$whToken2 = csrf_token($body);
[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/webhooks', http_build_query([
    'url' => $failUrl,
    'event' => 'post.created',
    'secret' => 'secret123',
    '_token' => $whToken2,
]), $sessionCookie);
check($status === 302 && is_string($loc) && str_contains($loc, '/admin/webhooks'), 'Başarısız webhook adresi eklenir');

[$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
$dispatchToken = csrf_token($body);
[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/posts', http_build_query([
    'title' => 'Webhook Kuyruk Testi ' . time(),
    'slug' => '',
    'excerpt' => '',
    'content' => '<p>Webhook kuyruk testi.</p>',
    'status' => 'draft',
    '_token' => $dispatchToken,
]), $sessionCookie);
check($status === 302, 'Taslak yazı oluşturulup post.created kuyruğa düşer');

[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/webhooks/isle', http_build_query([
    '_token' => $whToken2,
]), $sessionCookie);
check($status === 302 && is_string($loc) && str_contains($loc, '/admin/webhooks'), 'Webhook kuyruğu işleme ucu yönlendirir');
[$status, $body] = http_request('GET', $base . '/admin/webhooks', null, $sessionCookie);
check($status === 200 && str_contains($body, 'pending') && str_contains($body, 'post.created'), 'Başarısız webhook denemesi kuyrukta beklemede kalır');
$testDb = new PDO('sqlite:' . $dbPath);
$redirectQueue = $testDb->prepare('SELECT q.status FROM webhook_queue q JOIN webhooks w ON w.id = q.webhook_id WHERE w.url = :url AND q.event = :event ORDER BY q.id DESC LIMIT 1');
$redirectQueue->execute([':url' => $redirectUrl, ':event' => 'test.ping']);
check($redirectQueue->fetchColumn() === 'pending', 'Webhook redirect response remains queued for retry');
$redirectQueue = null;
$testDb->exec("INSERT INTO audit_log (username, action, target_type, detail) VALUES ('review', 'test', 'test', '=1+1')");
$testDb = null;
[$status, $body] = http_request('GET', $base . '/admin/denetim/disa-aktar', null, $sessionCookie);
check($status === 200 && str_contains($body, "'=1+1"), 'Audit CSV neutralizes spreadsheet formulas');
$testDb = new PDO('sqlite:' . $dbPath);
$hookLookup = $testDb->prepare('SELECT id FROM webhooks WHERE url = :url');
$hookLookup->execute([':url' => $failUrl]);
$failedHookId = (int) $hookLookup->fetchColumn();
$retryInsert = $testDb->prepare(
    "INSERT INTO webhook_queue (webhook_id, event, payload, attempts, status, last_error)
     VALUES (:webhook_id, 'post.created', '{}', 5, 'failed', 'delivery failed')"
);
$retryInsert->execute([':webhook_id' => $failedHookId]);
$retryId = (int) $testDb->lastInsertId();
[$status, $body] = http_request('GET', $base . '/admin/webhooks', null, $sessionCookie);
$retryToken = csrf_token($body);
[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/webhooks/yeniden-dene', http_build_query([
    'id' => $retryId,
    '_token' => $retryToken,
]), $sessionCookie);
check($status === 302 && str_contains((string) $loc, '/admin/webhooks'), 'Terminal webhook hatası yeniden kuyruğa alınır');
[$status, $body] = http_request('GET', $base . '/admin/webhooks', null, $sessionCookie);
check($status === 200 && str_contains($body, 'yeniden denemek için kuyruğa alındı') && str_contains($body, 'pending'), 'Webhook elle yeniden deneme sonucu panelde görünür');

if (is_resource($hookProc)) {
    stop_process($hookProc);
}
@unlink($hookDir . '/ok.php');
@unlink($hookDir . '/fail.php');
@unlink($hookDir . '/redirect.php');
@rmdir($hookDir);

// ---- Güvenlik düzeltmeleri regresyon testleri ----
// CSP frame-src temizleyici ile aynı gömme alan adlarını içerir.
$fp = @fsockopen('127.0.0.1', $port);
$cspResponse = '';
if (is_resource($fp)) {
    fwrite($fp, "GET / HTTP/1.1\r\nHost: 127.0.0.1\r\nConnection: close\r\n\r\n");
    while (!feof($fp)) {
        $cspResponse .= fgets($fp, 4096);
    }
    fclose($fp);
}
check(str_contains($cspResponse, 'frame-src') && str_contains($cspResponse, 'https://www.youtube.com') && str_contains($cspResponse, 'https://player.vimeo.com'), 'CSP frame-src izinli gömme alan adlarını içerir');

// iframe gömme: izinli alan adı kabul, benzer ad ve http reddedilir.
[$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
$embedToken = csrf_token($body);
$embedTitle = 'Gomme Test ' . time();
[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/posts', http_build_query([
    'title' => $embedTitle,
    'slug' => '',
    'excerpt' => '',
    'content' => '<iframe src="https://www.youtube.com/embed/abc" allow="fullscreen camera"></iframe><iframe src="https://youtube.com.ornek.com/embed/x"></iframe><iframe src="http://www.youtube.com/embed/http"></iframe>',
    'status' => 'draft',
    '_token' => $embedToken,
]), $sessionCookie);
check($status === 302, 'Gömme testi yazısı oluşturulur');
if (is_string($loc) && preg_match('#/admin/posts/(\d+)/edit#', $loc, $em)) {
    [$status, $body] = http_request('GET', $base . '/admin/posts/' . $em[1] . '/edit', null, $sessionCookie);
    check(str_contains($body, 'youtube.com/embed/abc'), 'İzinli iframe src korunur');
    check(!str_contains($body, 'youtube.com.ornek.com'), 'Benzer alan adlı iframe reddedilir');
    check(!str_contains($body, 'camera'), 'İzin listesinde olmayan allow değeri reddedilir');
    check(!str_contains($body, 'http://www.youtube.com/embed/http'), 'HTTP iframe src reddedilir');
    http_request('POST', $base . '/admin/posts/' . $em[1] . '/delete', http_build_query(['_token' => csrf_token($body)]), $sessionCookie);
} else {
    check(false, 'Gömme testi yazısı kimliği alınamadı');
}

// Medya MIME kontrolü: görsel olmayan içerik reddedilir.
[$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
$mediaToken = csrf_token($body);
[$status, $body, $c, $loc] = http_multipart($base . '/admin/medya/yukle/json', ['_token' => $mediaToken], 'featured_image', 'fake.png', 'this is not an image', $sessionCookie);
$mediaResp = json_decode((string) $body, true);
check($status === 422 && is_array($mediaResp) && ($mediaResp['ok'] ?? true) === false, 'Görsel olmayan dosya yükleme reddedilir');

// İletişim formu IP tabanlı hız sınırı.
[$status, $body] = http_request('GET', $base . '/iletisim', null, $sessionCookie);
$contactToken = csrf_token($body);
for ($i = 0; $i < 6; $i++) {
    http_request('POST', $base . '/iletisim', http_build_query([
        'name' => 'Iletisim Test ' . $i,
        'email' => 'iletisim' . $i . '@example.com',
        'message' => 'Mesaj ' . $i,
        '_token' => $contactToken,
    ]), $sessionCookie);
}
[$status, $body] = http_request('GET', $base . '/iletisim', null, $sessionCookie);
check(str_contains($body, 'Çok hızlı'), 'İletişim formu IP tabanlı hız sınırına takılır');

// Çerez banner'ı yalnızca zorunlu çerezleri anlatır ve onaysız AdSense betiği yüklemez.
[$status, $body] = http_request('GET', $base . '/');
check(str_contains($body, 'yalnızca oturum ve güvenlik için gerekli zorunlu çerezler'), 'Çerez banner metni zorunlu çerezleri anlatır');
check(!str_contains($body, 'adsbygoogle.js'), 'Onay verilmeden AdSense betiği yüklenmez');
check(str_contains($body, 'id="cookie-reject"') && str_contains($body, 'Reddet'), 'Çerez bannerında Reddet düğmesi vardır');
check(str_contains($body, 'id="site-nav-toggle"') && str_contains($body, 'id="site-nav"'), 'Mobil üst menü açılır menü düğmesiyle gelir');
$siteCss = (string) file_get_contents(dirname(__DIR__) . '/public/assets/css/site.css');
check(str_contains($siteCss, '.site-nav.is-open') && str_contains($siteCss, '.nav-toggle'), 'Mobil menü açılır menü stilleri tanımlıdır');
$minimalCss = (string) file_get_contents(dirname(__DIR__) . '/public/themes/minimal/style.css');
check(
    str_contains($siteCss, '.prose { max-width: 860px; margin-left: auto; margin-right: auto;')
        && str_contains($siteCss, '.post-header { max-width: 860px; margin: 0 auto 28px;')
        && str_contains($siteCss, '.post-featured { max-width: 860px; margin: 0 auto 32px;')
        && str_contains($siteCss, '.breadcrumbs, .post-header, .post-featured, .prose, .post-tags, .share-buttons, .comments, .related {')
        && $minimalCss !== '' && !str_contains($minimalCss, 'max-width: 66ch'),
    'Yazı sayfası okunaklı ölçüde ortalanmış sütunda gösterilir'
);
$defaultHomeTpl = (string) file_get_contents(dirname(__DIR__) . '/views/site/home.php');
$renkliCss = (string) file_get_contents(dirname(__DIR__) . '/public/themes/renkli/style.css');
check(
    !str_contains($defaultHomeTpl, 'class="hero"')
        && str_contains($defaultHomeTpl, 'class="sr-only">Son yazılar')
        && !str_contains((string) file_get_contents(dirname(__DIR__) . '/public/themes/dergi/templates/home.php'), 'setting(\'site_title\'')
        && !str_contains($renkliCss, 'linear-gradient')
        && !str_contains($renkliCss, '#7c3aed'),
    'Ana sayfa açılışı tekrarlanan marka başlığı yerine içeriği öne alır; Renkli teması mor gradyan kullanmaz'
);
$siteJs = (string) file_get_contents(dirname(__DIR__) . '/public/assets/js/site.js');
check(str_contains($siteJs, 'site-nav-toggle') && str_contains($siteJs, "classList.toggle('is-open')"), 'Mobil menü açılır menü betiği tanımlıdır');
$adminCss = (string) file_get_contents(dirname(__DIR__) . '/public/assets/css/admin.css');
check(str_contains($adminCss, '.admin-nav { display: flex; flex-direction: row; flex-wrap: wrap;')
    && str_contains($adminCss, 'overflow: visible; padding: 2px 0 7px; }')
    && str_contains($adminCss, '.nav-group, .nav-group-items { display: contents; }'),
    'Mobil panel menüsü öğeleri üst üste binmeden sarılır');
check(str_contains($adminCss, '.dashboard-table { min-width: 0; }')
    && !str_contains($adminCss, '.dashboard-table { min-width: 590px; }'),
    'Panel tablosu 390 px genişlikte yatay taşmaz');
check(str_contains($adminCss, '.theme-table-wrap { overflow-x: visible; }')
    && str_contains($adminCss, '.table-wrap > .themes-table { min-width: 0; }')
    && str_contains($adminCss, '.themes-table thead { display: none; }'),
    'Tema tablosu 390 px genişlikte kart düzenine geçer ve yatay taşmaz');
$gazeteLayout = (string) file_get_contents(dirname(__DIR__) . '/public/themes/gazete/layout.php');
$gazeteCss = (string) file_get_contents(dirname(__DIR__) . '/public/themes/gazete/style.css');
check(
    str_contains($gazeteLayout, 'class="site-nav gazete-nav"')
        && str_contains($gazeteLayout, '<div class="container">')
        && str_contains($gazeteCss, '.tpl-gazete .gazete-nav { margin: 0; padding: 9px 0;')
        && !str_contains($gazeteCss, '.tpl-gazete .site-nav { margin: 0; padding: 9px 28px;'),
    'Gazete masaüstü menü çizgisi içerikle hizalanır'
);

// Manşet yazısı ana sayfada en üstte görselle gösterilir.
[$status, $body] = http_request('GET', $base . '/admin/posts/new', null, $sessionCookie);
$headlineToken = csrf_token($body);
$headlineTitle = 'Manşet Test Yazısı ' . time();
[$status, $body, $c, $headlineLoc] = http_request('POST', $base . '/admin/posts', http_build_query([
    'title' => $headlineTitle,
    'slug' => '',
    'excerpt' => 'Manşet özeti',
    'content' => '<p>Manşet içeriği.</p>',
    'status' => 'published',
    'featured_image_url' => '/uploads/manset-test.jpg',
    'is_headline' => '1',
    '_token' => $headlineToken,
]), $sessionCookie);
check($status === 302, 'Manşet yazısı oluşturulur');
[$status, $body] = http_request('GET', $base . '/');
check(str_contains($body, 'class="headline-story"') && str_contains($body, $headlineTitle), 'Manşet yazısı ana sayfada en üstte gösterilir');
check(str_contains($body, 'manset-test.jpg'), 'Manşet yazısının görseli ana sayfada gösterilir');
$headlinePos = strpos($body, 'class="headline-story"');
$heroPos = strpos($body, 'class="hero');
check($headlinePos !== false && ($heroPos === false || $headlinePos < $heroPos), 'Manşet bloğu ana sayfa hero bölümünden önce gelir');

// public/themes altındaki tüm temalarda manşet, mobil menü ve Reddet düğmesi bulunur.
$allThemeDirs = glob($root . '/public/themes/*', GLOB_ONLYDIR) ?: [];
check($allThemeDirs !== [], 'public/themes altında taranacak tema klasörleri vardır');
foreach ($allThemeDirs as $allThemeDir) {
    $previewTheme = basename($allThemeDir);
    if (!is_file($allThemeDir . '/style.css')) {
        continue;
    }
    [$pStatus, $pBody] = http_request('GET', $base . '/?theme_preview=' . rawurlencode($previewTheme), null, $sessionCookie);
    check(
        $pStatus === 200
            && str_contains($pBody, 'class="headline-story"')
            && str_contains($pBody, $headlineTitle)
            && str_contains($pBody, 'id="site-nav-toggle"')
            && str_contains($pBody, 'aria-controls="site-nav"')
            && str_contains($pBody, 'id="site-nav"')
            && str_contains($pBody, 'id="cookie-reject"')
            && str_contains($pBody, 'Reddet')
            && str_contains($pBody, 'cookie_consent=0'),
        'Tema ' . $previewTheme . ' manşeti, mobil menü düğmesini ve çerezde Reddet seçeneğini içerir'
    );
}

// Manşet göstermeyen bir temada manşet yazısı ana sayfa listesinden kaybolmaz.
$noHeadlineSlug = 'mansetsiz-' . time();
$noHeadlineDir = $themesDir . '/' . $noHeadlineSlug;
mkdir($noHeadlineDir . '/templates', 0775, true);
file_put_contents($noHeadlineDir . '/style.css', "/*\nTheme Name: Mansetsiz\n*/\n");
file_put_contents($noHeadlineDir . '/theme.json', json_encode(['name' => 'Mansetsiz']));
file_put_contents($noHeadlineDir . '/layout.php', "<?php declare(strict_types=1); ?><!DOCTYPE html><html><head><title>Mansetsiz</title></head><body><?= \$content ?></body></html>");
file_put_contents($noHeadlineDir . '/templates/home.php', "<?php declare(strict_types=1); ?><main><?php foreach (\$posts as \$post) { echo '<a class=\"plain-post\">' . htmlspecialchars((string) \$post['title'], ENT_QUOTES, 'UTF-8') . '</a>'; } ?></main>");
[$nStatus, $nBody] = http_request('GET', $base . '/?theme_preview=' . $noHeadlineSlug, null, $sessionCookie);
check(
    $nStatus === 200
        && str_contains($nBody, 'plain-post')
        && str_contains($nBody, $headlineTitle)
        && !str_contains($nBody, 'class="headline-story"'),
    'Manşet göstermeyen temada manşet yazısı listeden kaybolmaz'
);
$rmrf($noHeadlineDir);
$rmrf($tmp . '/theme-history/' . $noHeadlineSlug);

if (preg_match('#/admin/posts/(\d+)/edit#', (string) $headlineLoc, $hm)) {
    [$status, $body] = http_request('GET', $base . '/admin/posts/' . $hm[1] . '/edit', null, $sessionCookie);
    $headlineDeleteToken = csrf_token($body);
    http_request('POST', $base . '/admin/posts/' . $hm[1] . '/delete', http_build_query(['_token' => $headlineDeleteToken]), $sessionCookie);
}

// Web kökü public'dir; storage dosyaları adresle açılamaz.
[$status] = http_request('GET', $base . '/storage/backups/test.sqlite');
check($status === 404, 'Storage dosyası web üzerinden açılamaz');
[$status] = http_request('GET', $base . '/.env');
check(in_array($status, [403, 404], true), '.env web üzerinden açılamaz');
[$status] = http_request('GET', $base . '/../storage/backups/test.sqlite');
check(in_array($status, [400, 403, 404], true), 'Path traversal ile storage erişilemez');
[$status] = http_request('GET', $base . '/./themes/dergi/layout.php');
check($status === 403, '/./ öneki ile tema PHP dosyası doğrudan çalıştırılamaz (403)');
[$status] = http_request('GET', $base . '/.htaccess');
check(in_array($status, [403, 404], true), 'Nokta dosyaları (.htaccess) doğrudan sunulamaz');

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

// ---- Güncelleme sayfası: sürüm bildirimi gösterilir, kendiliğinden kurulum yok ----
$updateProbe = new PDO('sqlite:' . $dbPath);
$updateProbe->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES ('update_check', :value)")->execute([
    ':value' => json_encode(['ok' => true, 'current' => '1.0.0', 'latest' => '9.9.9', 'update_available' => true, 'url' => 'https://github.com/trkcnky34/tamio/releases/tag/v9.9.9', 'published_at' => '', 'checked_at' => time(), 'error' => '']),
]);
$updateProbe = null;
[$status, $body] = http_request('GET', $base . '/admin/guncelleme', null, $sessionCookie);
check($status === 200 && str_contains($body, 'Tamio güncelleme') && str_contains($body, 'Yeni sürüm var') && str_contains($body, '9.9.9'), 'Güncelleme sayfası yeni sürüm bildirimini gösterir');
check(str_contains($body, 'enctype="multipart/form-data"') && str_contains($body, 'name="update_zip"') && str_contains($body, 'kendiliğinden indirilmez'), 'Güncelleme sayfası zip yükleme formunu ve otomatik kurulum olmadığını gösterir');
$updateProbe = new PDO('sqlite:' . $dbPath);
$updateProbe->exec("DELETE FROM settings WHERE key = 'update_check'");
$updateProbe = null;

// ---- E-posta ayarları: SMTP, maskeli şifre, test e-postası ve hata kaydı ----
$mailDir = $tmp . '/mail-test';
mkdir($mailDir, 0777, true);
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
check($smtpPort > 0, 'Panel testi için yerel sahte SMTP sunucusu başlar');
[$status, $body] = http_request('GET', $base . '/admin/ayarlar', null, $sessionCookie);
$settingsToken = csrf_token($body);
check($status === 200 && str_contains($body, 'E-posta (SMTP)') && str_contains($body, 'type="password" name="smtp_password"') && str_contains($body, 'Test e-postası gönder'), 'Ayarlar sayfası SMTP alanlarını ve test düğmesini gösterir');
[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/ayarlar', http_build_query([
    'site_title' => 'Test Sitesi',
    'contact_email' => 'test@example.com',
    'posts_per_page' => '9',
    'smtp_host' => '127.0.0.1',
    'smtp_port' => (string) $smtpPort,
    'smtp_encryption' => 'none',
    'smtp_user' => 'panelkullanici',
    'smtp_password' => 'PanelSmtpSifre!42',
    'smtp_from_email' => 'site@example.com',
    'smtp_from_name' => 'Tamio Panel',
    '_token' => $settingsToken,
]), $sessionCookie);
check($status === 302 && str_contains((string) $loc, '/admin/ayarlar'), 'SMTP ayarları kaydedilir');
[$status, $body] = http_request('GET', $base . '/admin/ayarlar', null, $sessionCookie);
check($status === 200 && !str_contains($body, 'PanelSmtpSifre!42') && str_contains($body, 'kayıtlı, değiştirmek için yazın'), 'SMTP şifresi panelde gösterilmez, maskeli alan kullanılır');
$mailTestToken = csrf_token($body);
[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/ayarlar/test-mail', http_build_query([
    'test_email' => 'alici@example.com',
    '_token' => $mailTestToken,
]), $sessionCookie);
check($status === 302 && str_contains((string) $loc, '/admin/ayarlar#eposta'), 'Test e-postası düğmesi ayarlar sayfasına döner');
$smtpMessage = is_file($smtpMessageFile) ? (string) file_get_contents($smtpMessageFile) : '';
check(str_contains($smtpMessage, 'Subject: Tamio SMTP testi') && str_contains($smtpMessage, 'alici@example.com'), 'Panelden gönderilen test e-postası sahte SMTP sunucusuna ulaşır');
[$status, $body] = http_request('GET', $base . '/admin/ayarlar', null, $sessionCookie);
check(str_contains($body, 'Test e-postası gönderildi'), 'Başarılı test e-postası panelde bildirilir');
$mailFailToken = csrf_token($body);
http_request('POST', $base . '/admin/ayarlar', http_build_query([
    'site_title' => 'Test Sitesi',
    'contact_email' => 'test@example.com',
    'posts_per_page' => '9',
    'smtp_host' => '127.0.0.1',
    'smtp_port' => '1',
    'smtp_encryption' => 'none',
    'smtp_user' => 'panelkullanici',
    'smtp_from_email' => 'site@example.com',
    'smtp_from_name' => 'Tamio Panel',
    '_token' => $mailFailToken,
]), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/admin/ayarlar', null, $sessionCookie);
$mailFailToken = csrf_token($body);
http_request('POST', $base . '/admin/ayarlar/test-mail', http_build_query([
    'test_email' => 'alici@example.com',
    '_token' => $mailFailToken,
]), $sessionCookie);
[$status, $body] = http_request('GET', $base . '/admin/ayarlar', null, $sessionCookie);
$mailLog = is_file($tmp . '/mail-error.log') ? (string) file_get_contents($tmp . '/mail-error.log') : '';
check(str_contains($body, 'Test e-postası gönderilemedi') && str_contains($body, 'Son e-posta hataları'), 'Başarısız test e-postası ve hata kaydı panelde görünür');
check(str_contains($mailLog, 'stage=smtp') && !str_contains($mailLog, 'PanelSmtpSifre!42'), 'E-posta hatası günlüğe yazılır, şifre yazılmaz');
if (is_resource($smtpProcess)) {
    proc_terminate($smtpProcess);
    proc_close($smtpProcess);
}

[$status, $body] = http_request('GET', $base . '/admin/yedekler', null, $sessionCookie);
$retryInsert = null;
$hookLookup = null;
$testDb = null;
$backupToken = csrf_token($body);
[$status, $body, $c, $loc] = http_request('POST', $base . '/admin/yedekler/olustur', http_build_query(['_token' => $backupToken]), $sessionCookie);
check($status === 302, 'Backup creation redirects after saving');
[$status, $body] = http_request('GET', $base . '/admin/yedekler', null, $sessionCookie);
$backupFile = '';
if (preg_match('/(tamio-manual-[a-z0-9-]+\\.sqlite)/i', $body, $backupMatch) === 1) { $backupFile = $backupMatch[1]; }
$restoreToken = csrf_token($body);
check($status === 200 && $backupFile !== '' && str_contains($body, 'Geçerli'), 'Backup is created and verified');
if ($backupFile !== '') {
    [$status, $body] = http_request('GET', $base . '/admin/yedekler/indir?file=' . rawurlencode($backupFile), null, $sessionCookie);
    check($status === 200 && str_starts_with($body, 'SQLite format 3'), 'Verified backup can be downloaded');
    $restoreProbe = new PDO('sqlite:' . $dbPath);
    $restoreProbe->exec("INSERT OR REPLACE INTO settings (key, value) VALUES ('restore_probe', 'after-backup')");
    $restoreProbe = null;
    [$status, $body, $c, $loc] = http_request('POST', $base . '/admin/yedekler/geri-yukle', http_build_query([
        'file' => $backupFile,
        'confirm' => '1',
        '_token' => $restoreToken,
    ]), $sessionCookie);
    check($status === 302 && str_contains((string) $loc, '/admin/login'), 'Restore logs out the current session');
    $restoreProbe = new PDO('sqlite:' . $dbPath);
    $probeCount = (int) $restoreProbe->query("SELECT COUNT(*) FROM settings WHERE key = 'restore_probe'")->fetchColumn();
    $restoreProbe = null;
    check($probeCount === 0, 'Restore reinstates the database snapshot');
}

stop_process($serverProc);
foreach (glob($backupDir . '/tamio-*.sqlite') ?: [] as $backupPath) {
    if (!isset($backupsBefore[$backupPath])) {
        @unlink($backupPath);
        @unlink($backupPath . '-wal');
        @unlink($backupPath . '-shm');
    }
}

@unlink($tmp . '/database.sqlite');
@unlink($tmp . '/seed.log');
@unlink($tmp . '/seed.err');
@unlink($tmp . '/server.log');
@unlink($tmp . '/server.err');
$rmrf($tmp);

echo "\n";
if ($failures === 0) {
    echo "Tüm testler başarılı.\n";
    exit(0);
}
echo "{$failures} test başarısız.\n";
exit(1);
