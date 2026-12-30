<?php

declare(strict_types=1);

/**
 * Kurulum sihirbazı uçtan uca testleri:
 * - temiz zip paketi ve boş klasöre kurulum
 * - giriş, yazı yayınlama, görsel yükleme
 * - ikinci kurulum denemesi, yanlış kod, deneme sınırı
 * - yazılamayan klasör, storage açıkken durdurma
 * - yarıda kalan kurulum, alt klasör, kök klasör (public olmayan)
 * - mevcut veritabanıyla güncelleme, terminal (seed.php), ayar önceliği, web cron
 */

$root = dirname(__DIR__);
require_once $root . '/src/Core/Database.php';
require_once $root . '/src/Core/Installer.php';
$work = sys_get_temp_dir() . '/tamio-installer-test-' . getmypid();
$currentVersion = trim((string) file_get_contents($root . '/VERSION'));
$zipPath = $root . '/dist/tamio-' . $currentVersion . '.zip';
$nextVersionParts = explode('.', $currentVersion);
$nextVersionParts[count($nextVersionParts) - 1] = (string) ((int) end($nextVersionParts) + 1);
$nextVersion = implode('.', $nextVersionParts);
$failures = 0;
$servers = [];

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

function rrmdir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($items as $item) {
        if ($item->isDir()) {
            @chmod($item->getPathname(), 0775);
            @rmdir($item->getPathname());
        } else {
            @unlink($item->getPathname());
        }
    }
    @chmod($dir, 0775);
    @rmdir($dir);
}

function clean_env(array $extra = []): array
{
    $env = getenv();
    if (!is_array($env)) {
        $env = [];
    }
    foreach ([
        'APP_URL', 'APP_ENV', 'APP_DEBUG', 'APP_TIMEZONE', 'DB_PATH', 'UPLOADS_DIR',
        'TAMIO_STORAGE_DIR', 'TAMIO_CONFIG_PATH', 'CRON_KEY', 'ADMIN_USERNAME',
        'ADMIN_PASSWORD', 'ADMIN_EMAIL', 'ACTIVE_THEME', 'DEMO_CONTENT', 'SITE_TITLE',
        'TRUST_PROXY', 'PHP_CLI_SERVER_WORKERS',
    ] as $key) {
        unset($env[$key]);
    }
    $clean = [];
    foreach ($env as $key => $value) {
        if (is_string($key) && is_string($value)) {
            $clean[$key] = $value;
        }
    }
    return array_merge($clean, $extra);
}

/**
 * @return array{0:int,1:string,2:string,3:string} [status, body, location, headers]
 */
function http(string $method, string $url, array|string|null $fields = null, ?string $jar = null, bool $multipart = false): array
{
    $ch = curl_init($url);
    $headers = [];
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_USERAGENT => 'TamioInstallerTest/1.0',
    ];
    if ($jar !== null) {
        $options[CURLOPT_COOKIEJAR] = $jar;
        $options[CURLOPT_COOKIEFILE] = $jar;
    }
    if ($method === 'POST') {
        $options[CURLOPT_POST] = true;
        if ($multipart) {
            $options[CURLOPT_POSTFIELDS] = $fields ?? [];
        } else {
            $options[CURLOPT_POSTFIELDS] = is_string($fields) ? $fields : http_build_query($fields ?? []);
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        }
    }
    if ($headers !== []) {
        $options[CURLOPT_HTTPHEADER] = $headers;
    }
    curl_setopt_array($ch, $options);
    $response = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    if (!is_string($response)) {
        return [0, '', '', ''];
    }
    $head = substr($response, 0, $headerSize);
    $body = substr($response, $headerSize);
    $location = '';
    if (preg_match('/^Location:\s*(.+)$/mi', $head, $match) === 1) {
        $location = trim($match[1]);
    }
    return [$status, $body, $location, $head];
}

function csrf(string $html): string
{
    if (preg_match('/name="_token" value="([^"]+)"/', $html, $match) === 1) {
        return html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    return '';
}

function start_server(string $docroot, ?string $router, int $port, array $env, string $work, string $name)
{
    global $servers;
    $cmd = escapeshellarg(PHP_BINARY) . ' -S 127.0.0.1:' . $port . ' -t ' . escapeshellarg($docroot);
    if ($router !== null) {
        $cmd .= ' ' . escapeshellarg($router);
    }
    $proc = proc_open($cmd, [
        0 => ['pipe', 'r'],
        1 => ['file', $work . '/' . $name . '.out', 'w'],
        2 => ['file', $work . '/' . $name . '.err', 'w'],
    ], $pipes, $docroot, $env);
    if (!is_resource($proc)) {
        return null;
    }
    fclose($pipes[0]);
    $servers[] = $proc;
    for ($i = 0; $i < 60; $i++) {
        $fp = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
        if (is_resource($fp)) {
            fclose($fp);
            return $proc;
        }
        usleep(100000);
    }
    return $proc;
}

function stop_server($proc): void
{
    if (!is_resource($proc)) {
        return;
    }
    @proc_terminate($proc);
    @proc_close($proc);
    usleep(250000);
}

function extract_zip(string $zipPath, string $target): bool
{
    if (!is_dir($target)) {
        mkdir($target, 0775, true);
    }
    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) {
        return false;
    }
    $ok = $zip->extractTo($target);
    $zip->close();
    return (bool) $ok;
}

function build_update_zip(string $source, string $target, string $version, array $overrides = []): bool
{
    $src = new ZipArchive();
    if ($src->open($source) !== true) {
        return false;
    }
    $dst = new ZipArchive();
    if ($dst->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        $src->close();
        return false;
    }
    for ($i = 0; $i < $src->numFiles; $i++) {
        $name = (string) $src->getNameIndex($i);
        if (str_ends_with($name, '/')) {
            continue;
        }
        if ($name === 'VERSION' || array_key_exists($name, $overrides)) {
            continue;
        }
        $content = $src->getFromIndex($i);
        if (is_string($content)) {
            $dst->addFromString($name, $content);
        }
    }
    $src->close();
    $dst->addFromString('VERSION', $version . "\n");
    foreach ($overrides as $name => $content) {
        $dst->addFromString($name, $content);
    }
    $dst->close();
    return true;
}

function sqlite_value(string $dbPath, string $sql)
{
    if (!is_file($dbPath)) {
        return null;
    }
    try {
        $pdo = new PDO('sqlite:' . $dbPath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        return $pdo->query($sql)->fetchColumn();
    } catch (Throwable) {
        return null;
    }
}

/**
 * Sihirbazı baştan sona çalıştırır. Hata olursa çıktıyı ve durum kodunu döner.
 *
 * @param array<string, mixed> $options
 * @return array{ok:bool, done:string, step:string, log:string}
 */
function run_wizard(string $base, string $siteDir, array $options = []): array
{
    $siteTitle = (string) ($options['site_title'] ?? 'Test Sitesi');
    $timezone = (string) ($options['timezone'] ?? 'Europe/Istanbul');
    $theme = (string) ($options['theme'] ?? 'default');
    $demo = (bool) ($options['demo_content'] ?? true);
    $username = (string) ($options['username'] ?? 'admin');
    $email = (string) ($options['email'] ?? 'admin@example.com');
    $password = (string) ($options['password'] ?? 'GucluSifre!2026');
    $jar = tempnam(sys_get_temp_dir(), 'tamio-cookie-');
    $log = [];

    [$status, $body] = http('GET', $base . '/install.php', null, $jar);
    $log[] = "step1 get: {$status}";
    $token = csrf($body);
    $keyFile = $siteDir . '/storage/install-key.txt';
    if (!is_file($keyFile) || $token === '') {
        return ['ok' => false, 'done' => '', 'step' => '1', 'log' => implode('; ', $log) . ' key/token yok'];
    }
    $key = trim((string) file_get_contents($keyFile));
    [$status, $body] = http('POST', $base . '/install.php?step=1', ['_token' => $token, 'install_key' => $key], $jar);
    $log[] = "step1 post: {$status}";
    if ($status !== 303) {
        return ['ok' => false, 'done' => $body, 'step' => '1', 'log' => implode('; ', $log)];
    }

    [$status, $body] = http('GET', $base . '/install.php?step=2', null, $jar);
    $token = csrf($body);
    $log[] = "step2 get: {$status}";
    [$status, $body] = http('POST', $base . '/install.php?step=2', [
        '_token' => $token,
        'site_title' => $siteTitle,
        'site_url' => $base,
        'timezone' => $timezone,
    ], $jar);
    $log[] = "step2 post: {$status}";
    if ($status !== 303) {
        return ['ok' => false, 'done' => $body, 'step' => '2', 'log' => implode('; ', $log)];
    }

    [$status, $body] = http('GET', $base . '/install.php?step=3', null, $jar);
    $token = csrf($body);
    $log[] = "step3 get: {$status}";
    [$status, $body] = http('POST', $base . '/install.php?step=3', [
        '_token' => $token,
        'admin_username' => $username,
        'admin_email' => $email,
        'admin_password' => $password,
        'admin_password_confirm' => $password,
    ], $jar);
    $log[] = "step3 post: {$status}";
    if ($status !== 303) {
        return ['ok' => false, 'done' => $body, 'step' => '3', 'log' => implode('; ', $log)];
    }

    [$status, $body] = http('GET', $base . '/install.php?step=4', null, $jar);
    $token = csrf($body);
    $log[] = "step4 get: {$status}";
    $fields = ['_token' => $token, 'theme' => $theme];
    if ($demo) {
        $fields['demo_content'] = '1';
    }
    [$status, $body, $location] = http('POST', $base . '/install.php?step=4', $fields, $jar);
    $log[] = "step4 post: {$status} {$location}";
    if ($status !== 303) {
        return ['ok' => false, 'done' => $body, 'step' => '4', 'log' => implode('; ', $log)];
    }
    [$status, $body] = http('GET', $base . '/install.php?step=done', null, $jar);
    $log[] = "done: {$status}";
    return ['ok' => $status === 200 && str_contains($body, 'Kurulum tamamlandı'), 'done' => $body, 'step' => 'done', 'log' => implode('; ', $log)];
}

function login_and_publish(string $base, string $password, string $title, string $slug): array
{
    $jar = tempnam(sys_get_temp_dir(), 'tamio-cookie-');
    $result = ['login' => false, 'publish' => false, 'upload' => false, 'upload_path' => '', 'post_status' => 0, 'post_body' => '', 'log' => ''];
    [$status, $body] = http('GET', $base . '/admin/login', null, $jar);
    $token = csrf($body);
    [$status, $body, $location] = http('POST', $base . '/admin/login', [
        '_token' => $token,
        'username' => 'admin',
        'password' => $password,
    ], $jar);
    $result['login'] = $status === 302 && str_contains($location, '/admin');
    $result['log'] .= "login {$status} {$location}; ";

    [$status, $body] = http('GET', $base . '/admin/posts/new', null, $jar);
    $token = csrf($body);
    [$status, $body, $location] = http('POST', $base . '/admin/posts', [
        '_token' => $token,
        'title' => $title,
        'slug' => $slug,
        'excerpt' => 'Kurulum testi özeti',
        'content' => '<p>Merhaba kurulum testi.</p>',
        'status' => 'published',
    ], $jar);
    $result['publish'] = $status === 302;
    $result['log'] .= "publish {$status} {$location}; ";

    [$status, $body] = http('GET', $base . '/' . $slug, null, $jar);
    $result['post_status'] = $status;
    $result['post_body'] = $body;

    [$status, $body] = http('GET', $base . '/admin/medya', null, $jar);
    $token = csrf($body);
    $pngFile = sys_get_temp_dir() . '/tamio-upload-' . getmypid() . '.png';
    if (function_exists('imagecreatetruecolor')) {
        $img = imagecreatetruecolor(8, 8);
        $bg = imagecolorallocate($img, 37, 107, 86);
        imagefill($img, 0, 0, $bg);
        imagepng($img, $pngFile);
    } else {
        file_put_contents($pngFile, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
    }
    [$status, $body] = http('POST', $base . '/admin/medya/yukle/json', [
        '_token' => $token,
        'featured_image' => new CURLFile($pngFile, 'image/png', 'test.png'),
    ], $jar, true);
    $json = json_decode($body, true);
    $result['upload'] = $status === 200 && is_array($json) && ($json['ok'] ?? false) === true && !empty($json['path']);
    $result['upload_path'] = is_array($json) ? (string) ($json['path'] ?? '') : '';
    $result['log'] .= "upload {$status} {$body}; ";
    @unlink($pngFile);
    return $result;
}

function log_clean(string $logFile, string $password): bool
{
    if (!is_file($logFile)) {
        return true;
    }
    $content = (string) file_get_contents($logFile);
    if ($password !== '' && str_contains($content, $password)) {
        return false;
    }
    return preg_match('/(PHP )?(Deprecated|Warning|Notice|Fatal error|Parse error)/i', $content) !== 1;
}

rrmdir($work);
mkdir($work, 0775, true);

// ---------------------------------------------------------------------------
// 1) Temiz zip paketi
// ---------------------------------------------------------------------------
$buildOut = [];
$buildCode = 0;
exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/bin/build-release.php') . ' 2>&1', $buildOut, $buildCode);
check($buildCode === 0 && is_file($zipPath), 'Dağıtım paketi oluşturulur: ' . basename($zipPath));
$zip = new ZipArchive();
$zipNames = [];
if ($zip->open($zipPath) === true) {
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = (string) $zip->getNameIndex($i);
        $zipNames[] = rtrim($name, '/');
    }
    $zip->close();
}
$zipHas = static fn (string $entry): bool => in_array($entry, $zipNames, true);
$zipForbidden = false;
foreach ($zipNames as $entry) {
    if (preg_match('#(^|/)(\.git|\.github|\.agents|tests)(/|$)#', $entry) === 1
        || $entry === '.env'
        || preg_match('#(^|/)\.DS_Store$#', $entry) === 1
        || preg_match('#(^|/)(storage/(database\.sqlite.*|backups|cache|theme-history|php-error\.log|install-key\.txt|install\.lock|config\.php)|tests/)#', $entry) === 1
        || preg_match('#\.(sqlite|sqlite-wal|sqlite-shm|log)$#', $entry) === 1
        || (str_starts_with($entry, 'public/uploads/') && $entry !== 'public/uploads/.htaccess' && $entry !== 'public/uploads')
    ) {
        $zipForbidden = true;
    }
}
check(!$zipForbidden, 'Zip paketinde .git, .github, .agents, tests, .env, veritabanı, yedek, günlük ve yüklenen görsel yoktur');
check(
    $zipHas('public/install.php') && $zipHas('database/demo-content.php') && $zipHas('src/Core/Installer.php')
    && $zipHas('storage/.htaccess') && $zipHas('public/uploads/.htaccess') && $zipHas('VERSION')
    && $zipHas('KURULUM.md') && $zipHas('.htaccess') && $zipHas('nginx.conf.example'),
    'Zip paketi gerekli kurulum dosyalarını içerir'
);

// ---------------------------------------------------------------------------
// 2) Boş klasöre kurulum: public belge kökü
// ---------------------------------------------------------------------------
$mainSite = $work . '/main';
check(extract_zip($zipPath, $mainSite), 'Zip boş klasöre çıkarılır');
$port = 8131;
$base = 'http://127.0.0.1:' . $port;
$mainBase = $base;
$mainServer = start_server($mainSite . '/public', $mainSite . '/public/router.php', $port, clean_env(['PHP_CLI_SERVER_WORKERS' => '4']), $work, 'main');
check(is_resource($mainServer), 'Ana test sunucusu başlar');

[$status, $body, $location] = http('GET', $base . '/');
check($status === 302 && str_contains($location, '/install.php'), 'Kurulmamış sitede ana sayfa sihirbaza yönlenir');
[$status, $body, $location] = http('GET', $base . '/admin');
check($status === 302 && str_contains($location, '/install.php'), 'Kurulmamış sitede /admin sihirbaza yönlenir');
[$status, $body, $location] = http('GET', $base . '/api/posts');
check($status === 302 && str_contains($location, '/install.php'), 'Kurulmamış sitede API adresi de sihirbaza yönlenir');
check(!is_file($mainSite . '/storage/database.sqlite'), 'Kurulumdan önce veritabanı dosyası oluşturulmaz');

$jar = tempnam(sys_get_temp_dir(), 'tamio-cookie-');
[$status, $body] = http('GET', $base . '/install.php', null, $jar);
check($status === 200 && str_contains($body, 'Gereksinimleri kontrol edin') && str_contains($body, 'storage/install-key.txt'), 'Sihirbaz gereksinim sayfasını ve kod dosyası yerini gösterir');
check(str_contains($body, 'Kurulum kodu') && str_contains($body, 'name="_token"'), 'Sihirbaz kurulum kodu ister ve CSRF alanı basar');
$keyFile = $mainSite . '/storage/install-key.txt';
check(is_file($keyFile) && trim((string) file_get_contents($keyFile)) !== '', 'storage/install-key.txt rastgele kodla oluşturulur');
$keyCode = trim((string) file_get_contents($keyFile));
check(!str_contains($body, $keyCode), 'Kurulum kodu sayfada gösterilmez');

// Yanlış kurulum kodu
$token = csrf($body);
[$status, $body] = http('POST', $base . '/install.php?step=1', ['_token' => $token, 'install_key' => 'YANLIS-KOD-1234'], $jar);
check($status === 200 && str_contains($body, 'Kurulum kodu yanlış') && str_contains($body, 'Kalan deneme: 4'), 'Yanlış kurulum kodu reddedilir ve kalan deneme yazılır');

// Doğru kodla devam
$token = csrf($body);
[$status, $body, $location] = http('POST', $base . '/install.php?step=1', ['_token' => $token, 'install_key' => $keyCode], $jar);
check($status === 303 && str_contains($location, 'step=2'), 'Doğru kurulum koduyla site bilgileri adımına geçilir');

// Site bilgileri
[$status, $body] = http('GET', $base . '/install.php?step=2', null, $jar);
check($status === 200 && str_contains($body, 'Site bilgileri') && str_contains($body, 'Saat dilimi'), 'Site bilgileri adımı açılır');
$token = csrf($body);
[$status, $body] = http('POST', $base . '/install.php?step=2', [
    '_token' => $token, 'site_title' => 'Test Sitesi', 'site_url' => 'ftp://yanlis', 'timezone' => 'Europe/Istanbul',
], $jar);
check($status === 200 && str_contains($body, 'Site adresi http:// veya https://'), 'Geçersiz site adresi reddedilir');
$token = csrf($body);
[$status, $body, $location] = http('POST', $base . '/install.php?step=2', [
    '_token' => $token, 'site_title' => 'Test Sitesi', 'site_url' => $base, 'timezone' => 'Europe/Istanbul',
], $jar);
check($status === 303 && str_contains($location, 'step=3'), 'Geçerli site bilgileri kaydedilir');

// Yönetici hesabı: zayıf şifre ve uyuşmayan şifre reddedilir
[$status, $body] = http('GET', $base . '/install.php?step=3', null, $jar);
check($status === 200 && str_contains($body, 'Yönetici hesabı'), 'Yönetici hesabı adımı açılır');
$token = csrf($body);
[$status, $body] = http('POST', $base . '/install.php?step=3', [
    '_token' => $token, 'admin_username' => 'admin', 'admin_email' => 'admin@example.com',
    'admin_password' => 'admin123', 'admin_password_confirm' => 'admin123',
], $jar);
check($status === 200 && str_contains($body, 'Şifre en az 10 karakter'), 'Zayıf yönetici şifresi reddedilir');
$token = csrf($body);
[$status, $body] = http('POST', $base . '/install.php?step=3', [
    '_token' => $token, 'admin_username' => 'admin', 'admin_email' => 'admin@example.com',
    'admin_password' => 'GucluSifre!2026', 'admin_password_confirm' => 'BaskaSifre!2026',
], $jar);
check($status === 200 && str_contains($body, 'Şifreler birbiriyle eşleşmiyor'), 'Şifre tekrarı uyuşmazsa reddedilir');
check(!str_contains($body, 'GucluSifre!2026'), 'Şifre hata sayfasında ekrana yazılmaz');
$token = csrf($body);
[$status, $body, $location] = http('POST', $base . '/install.php?step=3', [
    '_token' => $token, 'admin_username' => 'admin', 'admin_email' => 'admin@example.com',
    'admin_password' => 'GucluSifre!2026', 'admin_password_confirm' => 'GucluSifre!2026',
], $jar);
check($status === 303 && str_contains($location, 'step=4'), 'Güçlü şifreyle yönetici hesabı kaydedilir');

// Tema ve demo içerik
[$status, $body] = http('GET', $base . '/install.php?step=4', null, $jar);
check($status === 200 && str_contains($body, 'Tema ve demo içerik') && str_contains($body, 'dergi') && str_contains($body, 'demo_content'), 'Tema seçimi ve demo içerik seçeneği gösterilir');
check(str_contains($body, 'atlas') && str_contains($body, 'Atlas'), 'Tema seçiminde Atlas teması da listelenir');
$token = csrf($body);
[$status, $body, $location] = http('POST', $base . '/install.php?step=4', [
    '_token' => $token, 'theme' => 'dergi', 'demo_content' => '1',
], $jar);
check($status === 303 && str_contains($location, 'step=done'), 'Kurulum tamamlanır ve bitti adımına yönlenir');
[$status, $body] = http('GET', $base . '/install.php?step=done', null, $jar);
check($status === 200 && str_contains($body, 'Kurulum tamamlandı') && str_contains($body, '/admin/login') && str_contains($body, '/cron/'), 'Bitti ekranı site, yönetim ve cron adresini gösterir');
check(!str_contains($body, 'GucluSifre!2026'), 'Şifre kurulum bitti ekranında yazılmaz');

$configFile = $mainSite . '/storage/config.php';
check(is_file($configFile), 'Ayarlar storage/config.php dosyasına yazılır');
$savedConfig = is_file($configFile) ? require $configFile : [];
check(is_array($savedConfig) && ($savedConfig['app_url'] ?? '') === $base && ($savedConfig['timezone'] ?? '') === 'Europe/Istanbul', 'config.php site adresini ve saat dilimini içerir');
check(is_array($savedConfig) && strlen((string) ($savedConfig['cron_key'] ?? '')) >= 32, 'config.php gizli cron anahtarını içerir');
check(is_file($mainSite . '/storage/install.lock'), 'Kurulum kilidi oluşturulur');
check(!is_file($mainSite . '/storage/install-key.txt'), 'Kurulum kodu dosyası kurulumdan sonra silinir');
check(is_file($mainSite . '/storage/database.sqlite'), 'Veritabanı storage/database.sqlite dosyasına yazılır');
check((glob($mainSite . '/storage/database.sqlite.installing-*') ?: []) === [], 'Geçici kurulum dosyası kalmaz');
check(!is_file($mainSite . '/public/storage/config.php'), 'Ayarlar web kökü altında değildir');
check((int) sqlite_value($mainSite . '/storage/database.sqlite', "SELECT COUNT(*) FROM users") === 1, 'Yönetici kullanıcı veritabanına eklenir');
$hash = (string) sqlite_value($mainSite . '/storage/database.sqlite', "SELECT password_hash FROM users WHERE username = 'admin'");
check(password_verify('GucluSifre!2026', $hash) && !str_contains($hash, 'GucluSifre!2026'), 'Yönetici şifresi özetle saklanır');
check((string) sqlite_value($mainSite . '/storage/database.sqlite', "SELECT value FROM settings WHERE key = 'active_theme'") === 'dergi', 'Seçilen tema etkin tema olarak kaydedilir');
check((int) sqlite_value($mainSite . '/storage/database.sqlite', "SELECT COUNT(*) FROM posts") === 7, 'Demo içerik eklenir (4 yazı + 3 sayfa)');
check((int) sqlite_value($mainSite . '/storage/database.sqlite', "SELECT COUNT(*) FROM posts WHERE is_headline = 1 AND type = 'post'") === 1, 'Demo içerikte bir manşet yazısı işaretlenir');

// İkinci kurulum ve kilit silinmesi
[$status, $body] = http('GET', $base . '/install.php');
check($status === 200 && str_contains($body, 'Tamio zaten kurulu') && !str_contains($body, 'name="install_key"'), 'Kurulumdan sonra sihirbaz kapalıdır');
check(!is_file($mainSite . '/storage/install-key.txt'), 'Kurulum sonrası kod dosyası yok');
unlink($mainSite . '/storage/install.lock');
[$status, $body] = http('GET', $base . '/install.php');
check($status === 200 && str_contains($body, 'Tamio zaten kurulu'), 'Kilit silinse bile veritabanında kullanıcı varsa sihirbaz çalışmaz');
[$status, $body] = http('GET', $base . '/');
check($status === 200 && str_contains($body, 'Test Sitesi'), 'Kilit silinince site normal çalışmaya devam eder');
[$status, $body] = http('POST', $base . '/install.php?step=1', ['install_key' => $keyCode]);
check(str_contains($body, 'Tamio zaten kurulu'), 'Kurulu sitede sihirbaz gönderimi veri değiştirmez');
check((int) sqlite_value($mainSite . '/storage/database.sqlite', "SELECT COUNT(*) FROM users") === 1, 'İkinci kurulum denemesi kullanıcıları çoğaltmaz');

// Giriş, yazı yayınlama, görsel yükleme
$flow = login_and_publish($base, 'GucluSifre!2026', 'Kurulum Testi Yazısı', 'kurulum-testi-yazisi');
check($flow['login'], 'Kurulumdan sonra yönetici girişi çalışır');
check($flow['publish'] && $flow['post_status'] === 200 && str_contains($flow['post_body'], 'Kurulum Testi Yazısı'), 'Yönetim panelinden yazı yayınlanır ve ön yüzde görünür');
check($flow['upload'] && str_starts_with($flow['upload_path'], '/uploads/'), 'Medya kütüphanesine görsel yüklenir');
$uploadFile = $mainSite . '/public' . $flow['upload_path'];
check($flow['upload_path'] !== '' && is_file($uploadFile), 'Yüklenen görsel public/uploads klasörüne kaydedilir');
check(log_clean($mainSite . '/storage/php-error.log', 'GucluSifre!2026'), 'Ana kurulum günlüğünde uyarı ve şifre yoktur');

// ---------------------------------------------------------------------------
// 2b) Panelden zip güncelleme: yedek, bakım modu, bütünlük, geri dönüş, korunan dosyalar
// ---------------------------------------------------------------------------
$updateJar = tempnam(sys_get_temp_dir(), 'tamio-update-cookie-');
[$status, $body] = http('GET', $base . '/admin/login', null, $updateJar);
$ut = csrf($body);
[$status, $body, $location] = http('POST', $base . '/admin/login', ['_token' => $ut, 'username' => 'admin', 'password' => 'GucluSifre!2026'], $updateJar);
check($status === 302 && str_contains($location, '/admin'), 'Güncelleme testi için panele giriş yapılır');
[$status, $body] = http('GET', $base . '/admin/guncelleme', null, $updateJar);
$updateToken = csrf($body);
check($status === 200 && str_contains($body, 'Zip dosyasından güncelle') && str_contains($body, 'GitHub sürümlerini denetle'), 'Güncelleme sayfası zip yükleme ve sürüm denetimi gösterir');

// Kullanıcı verileri: yapılandırma, yükleme, özel tema ve özel eklenti değişikliği korunmalı.
file_put_contents($mainSite . '/storage/config.php', "\n// KORUNAN-AYAR\n", FILE_APPEND);
file_put_contents($mainSite . '/public/uploads/kullanici-dosyasi.txt', 'KULLANICI-GORSEL');
@mkdir($mainSite . '/public/themes/kullanici-tema', 0775, true);
file_put_contents($mainSite . '/public/themes/kullanici-tema/style.css', "/*\nTheme Name: Kullanici\n*/\n/* KULLANICI-TEMA */\n");
file_put_contents($mainSite . '/plugins/hello/plugin.php', "\n// KULLANICI-EKLENTI\n", FILE_APPEND);

$siteCssSource = (string) file_get_contents($root . '/public/assets/css/site.css');
$updateZip = $work . '/update-' . $nextVersion . '.zip';
$built = build_update_zip($zipPath, $updateZip, $nextVersion, [
    'public/assets/css/site.css' => $siteCssSource . "\n/* GUNCELLEME-TESTI */\n",
    'plugins/hello/plugin.php' => "<?php\n// YENI-SURUM-EKLENTI\n",
    'public/themes/kullanici-tema/style.css' => "/* KOTU-GUNCELLEME */\n",
]);
check($built && is_file($updateZip), 'Güncelleme testi zip paketi hazırlanır');
[$status, $body, $location] = http('POST', $base . '/admin/guncelleme/yukle', [
    '_token' => $updateToken,
    'update_zip' => new CURLFile($updateZip, 'application/zip', 'tamio-' . $nextVersion . '.zip'),
], $updateJar, true);
check($status === 302 && str_contains($location, '/admin/guncelleme'), 'Zip güncellemesi yönlendirir');
[$status, $body] = http('GET', $base . '/admin/guncelleme', null, $updateJar);
check(str_contains($body, 'Güncelleme tamamlandı: ' . $currentVersion . ' → ' . $nextVersion), 'Başarılı güncelleme panelde bildirilir');
check(trim((string) file_get_contents($mainSite . '/VERSION')) === $nextVersion, 'Güncelleme sonrası VERSION yeni sürüme döner');
check(str_contains((string) file_get_contents($mainSite . '/public/assets/css/site.css'), 'GUNCELLEME-TESTI'), 'Güncelleme uygulama dosyalarını günceller');
check(str_contains((string) file_get_contents($mainSite . '/storage/config.php'), 'KORUNAN-AYAR'), 'Güncelleme storage/config.php yapılandırmasını korur');
check((string) @file_get_contents($mainSite . '/public/uploads/kullanici-dosyasi.txt') === 'KULLANICI-GORSEL' && is_file($uploadFile), 'Güncelleme yüklenen görselleri korur');
check(str_contains((string) file_get_contents($mainSite . '/public/themes/kullanici-tema/style.css'), 'KULLANICI-TEMA'), 'Güncelleme kullanıcının temasını korur');
check(str_contains((string) file_get_contents($mainSite . '/plugins/hello/plugin.php'), 'KULLANICI-EKLENTI') && !str_contains((string) file_get_contents($mainSite . '/plugins/hello/plugin.php'), 'YENI-SURUM-EKLENTI'), 'Güncelleme mevcut eklenti dosyasını korur');
check(!is_file($mainSite . '/storage/maintenance.flag'), 'Başarılı güncellemeden sonra bakım modu kapanır');
check((glob($mainSite . '/storage/backups/tamio-pre-update-*.sqlite') ?: []) !== [], 'Güncelleme öncesi veritabanı yedeği alınır');
check((glob($mainSite . '/storage/backups/tamio-code-pre-update-*.zip') ?: []) !== [], 'Güncelleme öncesi kod yedeği alınır');

// Bozuk zip: hiçbir dosya değişmez, bakım modu kapanır.
$badZip = $work . '/bozuk.zip';
file_put_contents($badZip, str_repeat('bu bir zip degil ', 4));
[$status, $body] = http('GET', $base . '/admin/guncelleme', null, $updateJar);
$uploadToken = csrf($body);
[$status, $body, $location] = http('POST', $base . '/admin/guncelleme/yukle', [
    '_token' => $uploadToken,
    'update_zip' => new CURLFile($badZip, 'application/zip', 'bozuk.zip'),
], $updateJar, true);
[$status, $body] = http('GET', $base . '/admin/guncelleme', null, $updateJar);
check(str_contains($body, 'Güncelleme yapılamadı') && str_contains($body, 'bozuk'), 'Bozuk zip reddedilir ve hata panelde görünür');
check(trim((string) file_get_contents($mainSite . '/VERSION')) === $nextVersion && !is_file($mainSite . '/storage/maintenance.flag'), 'Bozuk zip mevcut sürümü değiştirmez ve bakım modu bırakmaz');

// Zip içinde yol kaçışı reddedilir.
$evilZip = $work . '/kacis.zip';
$ez = new ZipArchive();
if ($ez->open($evilZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
    $ez->addFromString('../kacis.txt', 'kotu');
    $ez->addFromString('VERSION', "2.0.0\n");
    $ez->close();
}
[$status, $body] = http('GET', $base . '/admin/guncelleme', null, $updateJar);
$evilToken = csrf($body);
http('POST', $base . '/admin/guncelleme/yukle', [
    '_token' => $evilToken,
    'update_zip' => new CURLFile($evilZip, 'application/zip', 'kacis.zip'),
], $updateJar, true);
check(!is_file($mainSite . '/kacis.txt') && !is_file(dirname($mainSite) . '/kacis.txt') && trim((string) file_get_contents($mainSite . '/VERSION')) === $nextVersion, 'Zip içindeki yol kaçışı reddedilir');

// Yarıda kesilme: etkin güncellemede site bakım modunda; süreç ölünce otomatik geri alma.
@mkdir($mainSite . '/storage/updates/test-crash/backup/public', 0775, true);
$lockFp = fopen($mainSite . '/storage/updates/update.lock', 'c+');
flock($lockFp, LOCK_EX);
file_put_contents($mainSite . '/storage/maintenance.flag', json_encode(['update_id' => 'test-active', 'started_at' => date('c')]));
[$status, $body] = http('GET', $base . '/');
check($status === 503 && str_contains($body, 'Kısa bir bakım var'), 'Güncelleme sırasında ziyaretçiler bakım sayfası görür');
flock($lockFp, LOCK_UN);
fclose($lockFp);
[$status, $body] = http('GET', $base . '/');
check($status === 200 && !is_file($mainSite . '/storage/maintenance.flag'), 'Etkin olmayan bakım işareti sonraki istekte temizlenir');
$rollbackTarget = $mainSite . '/public/rollback-testi.txt';
$rollbackNew = $mainSite . '/public/yarim-yeni.txt';
file_put_contents($rollbackTarget, 'eski-icerik');
file_put_contents($mainSite . '/storage/updates/test-crash/backup/public/rollback-testi.txt', 'eski-icerik');
file_put_contents($mainSite . '/storage/updates/test-crash/journal.json', json_encode(['id' => 'test-crash', 'files' => [
    ['path' => 'public/rollback-testi.txt', 'existed' => true],
    ['path' => 'public/yarim-yeni.txt', 'existed' => false],
]]));
file_put_contents($rollbackTarget, 'yarim-icerik');
file_put_contents($rollbackNew, 'yarim-yeni');
file_put_contents($mainSite . '/storage/maintenance.flag', json_encode(['update_id' => 'test-crash', 'started_at' => date('c')]));
[$status, $body] = http('GET', $base . '/');
check($status === 200 && (string) @file_get_contents($rollbackTarget) === 'eski-icerik' && !is_file($rollbackNew) && !is_file($mainSite . '/storage/maintenance.flag'), 'Yarım kalan güncelleme otomatik geri alınır');
@unlink($rollbackTarget);

// Web cron gizli anahtar adresi
$cronKey = (string) ($savedConfig['cron_key'] ?? '');
[$status, $body] = http('GET', $base . '/cron/yanlis-anahtar');
check($status === 404, 'Yanlış cron anahtarı 404 döner');
[$status, $body] = http('GET', $base . '/cron/' . $cronKey);
check($status === 200 && str_contains($body, 'Cron completed.'), 'Gizli anahtarlı web cron adresi çalışır');

// ---------------------------------------------------------------------------
// 3) Deneme sınırı (sınıf düzeyi hızlı kontrol)
// ---------------------------------------------------------------------------
$unitStorage = $work . '/unit-storage';
mkdir($unitStorage, 0775, true);
putenv('TAMIO_STORAGE_DIR=' . $unitStorage);
$unitInstaller = new App\Core\Installer($root, ['db_path' => $unitStorage . '/database.sqlite']);
$unitInstaller->ensureInstallKey();
for ($i = 0; $i < App\Core\Installer::MAX_KEY_ATTEMPTS; $i++) {
    $unitInstaller->recordKeyFailure('127.0.0.1');
}
$unitStatus = $unitInstaller->keyAttemptStatus('127.0.0.1');
check(!$unitStatus['allowed'] && $unitStatus['wait'] > 0, 'Kurulum kodu için deneme sınırı uygulanır');
$unitInstaller->clearKeyFailures('127.0.0.1');
check($unitInstaller->keyAttemptStatus('127.0.0.1')['allowed'], 'Başarılı girişten sonra deneme sayacı sıfırlanır');
putenv('TAMIO_STORAGE_DIR');

// ---------------------------------------------------------------------------
// 4) Mevcut veritabanıyla güncelleme (kilit ve config yok)
// ---------------------------------------------------------------------------
$updateSite = $work . '/update';
check(extract_zip($zipPath, $updateSite), 'Güncelleme testi için zip çıkarılır');
copy($mainSite . '/storage/database.sqlite', $updateSite . '/storage/database.sqlite');
$port = 8132;
$base = 'http://127.0.0.1:' . $port;
$updateServer = start_server($updateSite . '/public', $updateSite . '/public/router.php', $port, clean_env(['PHP_CLI_SERVER_WORKERS' => '4']), $work, 'update');
check(is_resource($updateServer), 'Güncelleme testi sunucusu başlar');
[$status, $body] = http('GET', $base . '/');
check($status === 200 && str_contains($body, 'Test Sitesi'), 'Mevcut veritabanı olan site sihirbaza düşmez ve veri kaybetmez');
[$status, $body] = http('GET', $base . '/kurulum-testi-yazisi');
check($status === 200 && str_contains($body, 'Kurulum Testi Yazısı'), 'Güncellemede yayınlanmış yazı korunur');
[$status, $body] = http('GET', $base . '/install.php');
check($status === 200 && str_contains($body, 'Tamio zaten kurulu'), 'Güncellemede sihirbaz açılmaz');
check((int) sqlite_value($updateSite . '/storage/database.sqlite', "SELECT COUNT(*) FROM users") === 1, 'Güncellemede kullanıcı verisi korunur');

// ---------------------------------------------------------------------------
// 5) Yarıda kalan kurulumun güvenle yeniden başlatılması
// ---------------------------------------------------------------------------
$interruptSite = $work . '/interrupt';
check(extract_zip($zipPath, $interruptSite), 'Yarıda kalan kurulum testi için zip çıkarılır');
$partialPdo = new PDO('sqlite:' . $interruptSite . '/storage/database.sqlite');
$partialPdo->exec((string) file_get_contents($root . '/database/schema.sql'));
$partialPdo = null;
file_put_contents($interruptSite . '/storage/config.php', "<?php\nreturn ['app_url' => 'http://127.0.0.1:8133', 'timezone' => 'Europe/Istanbul'];\n");
file_put_contents($interruptSite . '/storage/database.sqlite.installing-dead', 'yarim');
$port = 8133;
$base = 'http://127.0.0.1:' . $port;
$interruptServer = start_server($interruptSite . '/public', $interruptSite . '/public/router.php', $port, clean_env(['PHP_CLI_SERVER_WORKERS' => '4']), $work, 'interrupt');
check(is_resource($interruptServer), 'Yarıda kalan kurulum testi sunucusu başlar');
[$status, $body, $location] = http('GET', $base . '/');
check($status === 302 && str_contains($location, '/install.php'), 'Kullanıcısız yarım veritabanı kurulu sayılmaz, sihirbaza yönlenir');
// Oturumu yarıda bırak: birinci tarayıcı 2. adıma kadar gelsin, sonra yeni tarayıcıyla baştan kur.
$jarA = tempnam(sys_get_temp_dir(), 'tamio-cookie-');
[$status, $body] = http('GET', $base . '/install.php', null, $jarA);
$tokenA = csrf($body);
$keyA = trim((string) file_get_contents($interruptSite . '/storage/install-key.txt'));
[$status, $body] = http('POST', $base . '/install.php?step=1', ['_token' => $tokenA, 'install_key' => $keyA], $jarA);
$tokenA = csrf($body);
http('POST', $base . '/install.php?step=2', ['_token' => $tokenA, 'site_title' => 'Yarım', 'site_url' => $base, 'timezone' => 'Europe/Istanbul'], $jarA);
// Yeni oturumla baştan kurulum.
$flow = run_wizard($base, $interruptSite, ['site_title' => 'Yarim Site', 'theme' => 'minimal', 'demo_content' => false]);
check($flow['ok'], 'Yarıda kalan kurulum baştan güvenle tamamlanır: ' . $flow['log']);
check(is_file($interruptSite . '/storage/database.sqlite') && (int) sqlite_value($interruptSite . '/storage/database.sqlite', "SELECT COUNT(*) FROM users") === 1, 'Yarıda kalan kurulum sonrası tek yönetici oluşur');
check(!is_file($interruptSite . '/storage/database.sqlite.installing-dead'), 'Yarım kalan geçici kurulum dosyası temizlenir');
check(is_file($interruptSite . '/storage/install.lock') && !is_file($interruptSite . '/storage/install-key.txt'), 'Yarıda kalan kurulum sonrası kilit oluşur, kod dosyası silinir');
$interruptConfig = require $interruptSite . '/storage/config.php';
check(($interruptConfig['app_url'] ?? '') === $base && strlen((string) ($interruptConfig['cron_key'] ?? '')) >= 32, 'Yarım kalan config.php eksiksiz yeni ayarlarla değiştirilir');
check((int) sqlite_value($interruptSite . '/storage/database.sqlite', "SELECT COUNT(*) FROM posts") === 0, 'Demo içerik istenmediğinde yazı eklenmez');
check((string) sqlite_value($interruptSite . '/storage/database.sqlite', "SELECT value FROM settings WHERE key = 'active_theme'") === 'minimal', 'Seçilen minimal tema kaydedilir');
[$status, $body] = http('GET', $base . '/');
check($status === 200 && str_contains($body, 'Yarim Site'), 'Yarım kalan kurulumdan sonra site açılır');
stop_server($interruptServer);

// ---------------------------------------------------------------------------
// 6) Yazılamayan klasör
// ---------------------------------------------------------------------------
$nowriteSite = $work . '/nowrite';
check(extract_zip($zipPath, $nowriteSite), 'Yazılamayan klasör testi için zip çıkarılır');
chmod($nowriteSite . '/storage', 0555);
$port = 8134;
$base = 'http://127.0.0.1:' . $port;
$nowriteServer = start_server($nowriteSite . '/public', $nowriteSite . '/public/router.php', $port, clean_env(['PHP_CLI_SERVER_WORKERS' => '4']), $work, 'nowrite');
check(is_resource($nowriteServer), 'Yazılamayan klasör testi sunucusu başlar');
[$status, $body, $location] = http('GET', $base . '/');
check($status === 302 && str_contains($location, '/install.php'), 'Yazılamayan storage klasöründe de sihirbaza yönlenir');
[$status, $body] = http('GET', $base . '/install.php');
check($status === 200 && str_contains($body, 'storage klasörü yazma izni') && str_contains($body, 'Eksik'), 'Yazma izni eksikliği gereksinimlerde gösterilir');
check(str_contains($body, 'storage klasörüne yazılamıyor') && str_contains($body, '775'), 'Yazma izni için sade Türkçe çözüm anlatılır');
check(!str_contains($body, 'name="install_key"'), 'Eksik gereksinim varken kurulum formu açılmaz');
check(!is_file($nowriteSite . '/storage/database.sqlite') && !is_file($nowriteSite . '/storage/install.lock'), 'Yazılamayan klasörde veritabanı ve kilit oluşmaz');
chmod($nowriteSite . '/storage', 0775);
stop_server($nowriteServer);

// ---------------------------------------------------------------------------
// 7) Kök klasörde (public belge kökü değil) koruma testi + kurulum
// ---------------------------------------------------------------------------
$routerFile = $work . '/root-router.php';
file_put_contents($routerFile, <<<'PHP'
<?php
$root = (string) getenv('TEST_APP_ROOT');
$base = (string) (getenv('TEST_BASE_PATH') ?: '');
$expose = getenv('TEST_EXPOSE_STORAGE') === '1';
$uri = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
if ($base !== '') {
    if (!str_starts_with($uri, $base)) {
        http_response_code(404);
        exit('Not found');
    }
    $rel = substr($uri, strlen($base));
    if ($rel === '') {
        $rel = '/';
    }
} else {
    $rel = $uri;
}
if (str_contains($rel, '..') || str_contains($rel, "\0")) {
    http_response_code(400);
    exit('Bad request');
}
if ($expose && str_starts_with($rel, '/storage/')) {
    $file = $root . $rel;
    if (is_file($file)) {
        header('Content-Type: text/plain');
        readfile($file);
        return true;
    }
    http_response_code(404);
    return true;
}
if (preg_match('#^/(storage|src|database|config)(/|$)#', $rel) === 1) {
    http_response_code(403);
    exit('Forbidden');
}
$public = $root . '/public';
$script = null;
if ($rel === '/install.php') {
    $script = '/install.php';
} elseif ($rel === '/' || !is_file($public . $rel)) {
    $script = '/index.php';
}
if ($script !== null) {
    $_SERVER['SCRIPT_NAME'] = $base . $script;
    $_SERVER['SCRIPT_FILENAME'] = $public . $script;
    $_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
    require $public . $script;
    return true;
}
$file = $public . $rel;
if (is_file($file)) {
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $types = ['css' => 'text/css', 'js' => 'application/javascript', 'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'woff2' => 'font/woff2'];
    if (isset($types[$ext])) {
        header('Content-Type: ' . $types[$ext]);
    }
    readfile($file);
    return true;
}
http_response_code(404);
echo 'Not found';
return true;
PHP);
$rootSite = $work . '/rootdoc';
check(extract_zip($zipPath, $rootSite), 'Kök klasör testi için zip çıkarılır');
$port = 8135;
$base = 'http://127.0.0.1:' . $port;
$rootEnvExposed = clean_env([
    'PHP_CLI_SERVER_WORKERS' => '4',
    'TEST_APP_ROOT' => $rootSite,
    'TEST_BASE_PATH' => '',
    'TEST_EXPOSE_STORAGE' => '1',
]);
$rootServer = start_server($rootSite, $routerFile, $port, $rootEnvExposed, $work, 'root-exposed');
check(is_resource($rootServer), 'Kök klasör (storage açık) test sunucusu başlar');
[$status, $body] = http('GET', $base . '/install.php');
check($status === 200 && str_contains($body, 'Kurulum durduruldu: storage klasörü web\'den açılabiliyor'), 'storage web\'den açılabiliyorsa sihirbaz kurulumu durdurur');
check(str_contains($body, 'public') && str_contains($body, 'nginx.conf.example'), 'Koruma açığı için çözüm açıklanır');
check(!str_contains($body, 'name="install_key"') && !is_file($rootSite . '/storage/install.lock'), 'Koruma açığında kurulum formu açılmaz ve kilit oluşmaz');
stop_server($rootServer);

$port = 8138;
$base = 'http://127.0.0.1:' . $port;
$rootEnvSafe = clean_env([
    'PHP_CLI_SERVER_WORKERS' => '4',
    'TEST_APP_ROOT' => $rootSite,
    'TEST_BASE_PATH' => '',
    'TEST_EXPOSE_STORAGE' => '0',
]);
$rootServer = start_server($rootSite, $routerFile, $port, $rootEnvSafe, $work, 'root-safe');
check(is_resource($rootServer), 'Kök klasör (korumalı) test sunucusu başlar');
[$status, $body, $location] = http('GET', $base . '/');
check($status === 302 && $location === $base . '/install.php', 'Kök klasörde /install.php adresine doğru yönlenir');
$flow = run_wizard($base, $rootSite, ['site_title' => 'Kok Site', 'theme' => 'default', 'demo_content' => true]);
check($flow['ok'], 'Kök klasörde (public olmayan) kurulum tamamlanır: ' . $flow['log']);
$rootConfig = require $rootSite . '/storage/config.php';
check(($rootConfig['app_url'] ?? '') === $base, 'Kök klasör kurulumunda site adresi kaydedilir');
[$status, $body] = http('GET', $base . '/');
check($status === 200 && str_contains($body, 'Kok Site'), 'Kök klasörde kurulumdan sonra site açılır');
[$status, $body] = http('GET', $base . '/storage/config.php');
check($status === 403, 'Kök klasörde storage dışarıdan açılamaz');
$rootHtaccess = (string) file_get_contents($rootSite . '/.htaccess');
check(str_contains($rootHtaccess, 'RewriteRule ^(.*)$ public/$1') && str_contains($rootHtaccess, 'Require all denied'), 'Kök .htaccess istekleri public klasörüne yönlendirir ve hassas dosyaları engeller');
check(is_file($rootSite . '/storage/.htaccess') && is_file($rootSite . '/src/.htaccess') && is_file($rootSite . '/database/.htaccess') && is_file($rootSite . '/config/.htaccess'), 'storage, src, database ve config klasörlerinde erişim engeli vardır');
stop_server($rootServer);

// ---------------------------------------------------------------------------
// 8) Alt klasörde kurulum
// ---------------------------------------------------------------------------
$subParent = $work . '/subsite';
$subSite = $subParent . '/tamio';
mkdir($subParent, 0775, true);
check(extract_zip($zipPath, $subSite), 'Alt klasör testi için zip çıkarılır');
$port = 8136;
$base = 'http://127.0.0.1:' . $port . '/tamio';
$subEnv = clean_env([
    'PHP_CLI_SERVER_WORKERS' => '4',
    'TEST_APP_ROOT' => $subSite,
    'TEST_BASE_PATH' => '/tamio',
    'TEST_EXPOSE_STORAGE' => '0',
]);
$subServer = start_server($subParent, $routerFile, $port, $subEnv, $work, 'subfolder');
check(is_resource($subServer), 'Alt klasör test sunucusu başlar');
[$status, $body, $location] = http('GET', $base . '/');
check($status === 302 && $location === $base . '/install.php', 'Alt klasörde ana adres /tamio/install.php adresine yönlenir');
[$status, $body] = http('GET', $base . '/install.php');
check($status === 200 && str_contains($body, 'Gereksinimleri kontrol edin'), 'Alt klasörde sihirbaz açılır');
$flow = run_wizard($base, $subSite, ['site_title' => 'Alt Site', 'theme' => 'minimal', 'demo_content' => false]);
check($flow['ok'], 'Alt klasörde kurulum tamamlanır: ' . $flow['log']);
$subConfig = require $subSite . '/storage/config.php';
check(($subConfig['app_url'] ?? '') === $base, 'Alt klasör adresi config.php dosyasına yazılır');
[$status, $body] = http('GET', $base . '/');
check($status === 200 && str_contains($body, 'Alt Site'), 'Alt klasörde kurulumdan sonra site açılır');
[$status] = http('GET', $base . '/assets/css/site.css');
check($status === 200, 'Alt klasörde tema/varlık dosyaları yüklenir');
[$status] = http('GET', $base . '/storage/config.php');
check($status === 403, 'Alt klasörde storage dışarıdan açılamaz');
stop_server($subServer);

// ---------------------------------------------------------------------------
// 9) Terminal kurulumu (seed.php) ve şifre zorunluluğu
// ---------------------------------------------------------------------------
$cliSite = $work . '/cli';
check(extract_zip($zipPath, $cliSite), 'Terminal kurulum testi için zip çıkarılır');
$runCli = static function (string $siteDir, array $extraEnv): array {
    $proc = proc_open(
        escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($siteDir . '/database/seed.php'),
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        $siteDir,
        clean_env($extraEnv)
    );
    if (!is_resource($proc)) {
        return [1, '', 'başlatılamadı'];
    }
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return [proc_close($proc), (string) $out, (string) $err];
};
[$code, $out, $err] = $runCli($cliSite, [
    'APP_URL' => 'http://127.0.0.1:8137',
    'ADMIN_PASSWORD' => 'GucluSifre!2026',
    'DEMO_CONTENT' => '0',
]);
check($code === 0 && str_contains($out, 'Kurulum tamamlandı'), 'Terminalden seed.php ile kurulum çalışır: ' . trim($err));
check(!str_contains($out . $err, 'GucluSifre!2026'), 'Terminal kurulumu şifreyi ekrana yazmaz');
check(is_file($cliSite . '/storage/config.php') && is_file($cliSite . '/storage/install.lock') && is_file($cliSite . '/storage/database.sqlite'), 'Terminal kurulumu config, kilit ve veritabanı oluşturur');
$cliConfig = require $cliSite . '/storage/config.php';
check(($cliConfig['app_url'] ?? '') === 'http://127.0.0.1:8137' && strlen((string) ($cliConfig['cron_key'] ?? '')) >= 32, 'Terminal kurulumu config.php dosyasını yazar');
[$code, $out, $err] = $runCli($cliSite, ['ADMIN_PASSWORD' => 'GucluSifre!2026']);
check($code === 0 && str_contains($out, 'Kurulum zaten yapılmış'), 'Kurulu sitede seed.php veriye dokunmadan çıkar');
check((int) sqlite_value($cliSite . '/storage/database.sqlite', "SELECT COUNT(*) FROM users") === 1, 'seed.php ikinci çalıştırmada kullanıcı eklemez');
check(log_clean($cliSite . '/storage/php-error.log', 'GucluSifre!2026'), 'Terminal kurulum günlüğünde uyarı ve şifre yoktur');

$cliWeak = $work . '/cliweak';
extract_zip($zipPath, $cliWeak);
[$code, $out, $err] = $runCli($cliWeak, ['ADMIN_PASSWORD' => 'admin123']);
check($code !== 0 && (str_contains($out . $err, 'Şifre en az 10 karakter') || str_contains($out . $err, 'büyük harf')), 'Terminal kurulumu zayıf şifreyi reddeder');
check(!is_file($cliWeak . '/storage/database.sqlite') && !is_file($cliWeak . '/storage/install.lock'), 'Reddedilen terminal kurulumu veritabanı/kilit bırakmaz');

$cliNoPass = $work . '/clinopass';
extract_zip($zipPath, $cliNoPass);
[$code, $out, $err] = $runCli($cliNoPass, []);
check($code !== 0 && str_contains($out . $err, 'ADMIN_PASSWORD'), 'Terminal kurulumu ADMIN_PASSWORD olmadan çalışmaz');

// ---------------------------------------------------------------------------
// 10) Ayar önceliği: ortam değişkeni > storage/config.php > varsayılan
// ---------------------------------------------------------------------------
$configScript = '$GLOBALS["config"] = require ' . var_export($mainSite . '/config/config.php', true) . ';'
    . 'echo json_encode(["base_url" => $GLOBALS["config"]["base_url"] ?? null, "timezone" => $GLOBALS["config"]["timezone"] ?? null, "debug" => $GLOBALS["config"]["debug"] ?? null]);';
$proc = proc_open(
    escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($configScript),
    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
    $pipes,
    $mainSite,
    clean_env(['APP_URL' => 'https://env.example', 'APP_TIMEZONE' => 'UTC', 'APP_DEBUG' => '1'])
);
fclose($pipes[0]);
$envJson = json_decode((string) stream_get_contents($pipes[1]), true);
fclose($pipes[1]);
fclose($pipes[2]);
proc_close($proc);
check(is_array($envJson) && $envJson['base_url'] === 'https://env.example' && $envJson['timezone'] === 'UTC' && $envJson['debug'] === true, 'Ortam değişkeni storage/config.php değerlerinden önce gelir');

$proc = proc_open(
    escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($configScript),
    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
    $pipes,
    $mainSite,
    clean_env()
);
fclose($pipes[0]);
$fileJson = json_decode((string) stream_get_contents($pipes[1]), true);
fclose($pipes[1]);
fclose($pipes[2]);
proc_close($proc);
check(is_array($fileJson) && $fileJson['base_url'] === $mainBase && $fileJson['timezone'] === 'Europe/Istanbul', 'Ortam değişkeni yoksa storage/config.php değerleri kullanılır');

// ---------------------------------------------------------------------------
// Toparlanma
// ---------------------------------------------------------------------------
stop_server($mainServer);
stop_server($updateServer);
foreach ($servers as $server) {
    stop_server($server);
}
rrmdir($work);

echo $failures === 0 ? "\nTüm kurulum testleri başarılı.\n" : "\n{$failures} test başarısız.\n";
exit($failures === 0 ? 0 : 1);
