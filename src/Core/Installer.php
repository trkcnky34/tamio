<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeZone;
use PDO;
use Throwable;

/**
 * Ortak kurulum sınıfı: web sihirbazı (public/install.php) ve terminal (database/seed.php) aynı sınıfı kullanır.
 *
 * Kurulum yarıda kalırsa hedef veritabanına dokunulmaz; yeni veritabanı geçici bir dosyaya yazılır,
 * tüm adımlar bitince tek seferde yerine taşınır. Böylece yarım kalan kurulum güvenle baştan başlatılabilir.
 */
final class Installer
{
    public const MIN_PHP = '8.1.0';
    public const MAX_KEY_ATTEMPTS = 5;
    public const KEY_WINDOW_SECONDS = 900;

    private string $root;
    /** @var array<string, mixed> */
    private array $config;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(string $root, array $config = [])
    {
        $this->root = rtrim($root, '/');
        $this->config = $config !== [] ? $config : (array) ($GLOBALS['config'] ?? []);
    }

    public function root(): string
    {
        return $this->root;
    }

    public function storageDir(): string
    {
        $env = getenv('TAMIO_STORAGE_DIR');
        if ($env !== false && $env !== '') {
            return rtrim($env, '/');
        }
        return $this->root . '/storage';
    }

    public function configPath(): string
    {
        $env = getenv('TAMIO_CONFIG_PATH');
        if ($env !== false && $env !== '') {
            return $env;
        }
        return $this->storageDir() . '/config.php';
    }

    public function lockPath(): string
    {
        return $this->storageDir() . '/install.lock';
    }

    public function keyPath(): string
    {
        return $this->storageDir() . '/install-key.txt';
    }

    public function attemptsPath(): string
    {
        return $this->storageDir() . '/install-attempts.json';
    }

    public function dbPath(): string
    {
        $path = (string) ($this->config['db_path'] ?? '');
        return $path !== '' ? $path : $this->storageDir() . '/database.sqlite';
    }

    public function uploadDir(): string
    {
        $path = (string) ($this->config['upload_dir'] ?? '');
        return $path !== '' ? $path : $this->root . '/public/uploads';
    }

    /**
     * Kurulu mu? Kilit dosyası varsa ya da veritabanında en az bir kullanıcı varsa kurulu sayılır.
     * Kilit silinse bile kullanıcı varsa sihirbaz çalışmaz; eski kurulumlar güncellemede sihirbaza düşmez.
     */
    public function isInstalled(): bool
    {
        if (is_file($this->lockPath())) {
            return true;
        }
        $db = $this->dbPath();
        if (!is_file($db)) {
            return false;
        }
        try {
            $pdo = new PDO('sqlite:' . $db, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
            return $count > 0;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @return list<array{key:string,label:string,ok:bool,detail:string,fix:string}>
     */
    public function requirements(): array
    {
        $storage = $this->storageDir();
        if (!is_dir($storage)) {
            @mkdir($storage, 0775, true);
        }
        $uploads = $this->uploadDir();
        if (!is_dir($uploads)) {
            @mkdir($uploads, 0775, true);
        }

        $list = [];
        $phpOk = version_compare(PHP_VERSION, self::MIN_PHP, '>=');
        $list[] = [
            'key' => 'php',
            'label' => 'PHP sürümü',
            'ok' => $phpOk,
            'detail' => $phpOk
                ? 'PHP ' . PHP_VERSION . ' çalışıyor.'
                : 'Sunucuda PHP ' . PHP_VERSION . ' çalışıyor. En az PHP ' . self::MIN_PHP . ' gerekir.',
            'fix' => 'Hosting panelinizde (örneğin cPanel > MultiPHP Manager) alan adı için PHP 8.1 veya üzeri bir sürüm seçin. Eski sürüm listede yoksa hosting sağlayıcınızdan PHP sürümünü yükseltmesini isteyin.',
        ];

        $pdoSqlite = extension_loaded('pdo_sqlite');
        $list[] = [
            'key' => 'pdo_sqlite',
            'label' => 'pdo_sqlite eklentisi',
            'ok' => $pdoSqlite,
            'detail' => $pdoSqlite ? 'SQLite veritabanı sürücüsü hazır.' : 'Veritabanı için pdo_sqlite eklentisi bulunamadı.',
            'fix' => 'Hosting panelinizin PHP Eklentileri (Extensions / PHP Selector) bölümünden pdo_sqlite seçeneğini açıp kaydedin. Bulamazsanız hosting sağlayıcınızdan etkinleştirmesini isteyin.',
        ];

        $fts5 = false;
        if ($pdoSqlite) {
            try {
                $probe = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                $probe->exec('CREATE VIRTUAL TABLE probe_fts USING fts5(content)');
                $fts5 = true;
            } catch (Throwable) {
                $fts5 = false;
            }
        }
        $list[] = [
            'key' => 'fts5',
            'label' => 'SQLite FTS5 tam metin arama',
            'ok' => $fts5,
            'detail' => $fts5
                ? 'Tam metin arama desteği hazır.'
                : ($pdoSqlite ? 'SQLite FTS5 tam metin arama desteği yok.' : 'pdo_sqlite olmadığı için sınanamadı.'),
            'fix' => 'Bu özellik sunucudaki SQLite kütüphanesine bağlıdır. Hosting sağlayıcınıza başvurup SQLite\'ın FTS5 desteğiyle derlenmiş olmasını isteyin. Bazı hostinglerde PHP sürümünü değiştirmek yeterli olur.',
        ];

        $list[] = [
            'key' => 'gd',
            'label' => 'GD görsel eklentisi',
            'ok' => extension_loaded('gd'),
            'detail' => extension_loaded('gd') ? 'Görsel yükleme ve boyutlandırma hazır.' : 'Görselleri işlemek için gd eklentisi bulunamadı.',
            'fix' => 'Hosting panelinin PHP Eklentileri bölümünden gd seçeneğini açın. Görsel yüklemek için bu eklenti zorunludur.',
        ];

        $list[] = [
            'key' => 'mbstring',
            'label' => 'mbstring eklentisi',
            'ok' => extension_loaded('mbstring'),
            'detail' => extension_loaded('mbstring') ? 'Türkçe karakter desteği hazır.' : 'Türkçe karakterler için mbstring eklentisi bulunamadı.',
            'fix' => 'Hosting panelinin PHP Eklentileri bölümünden mbstring seçeneğini açın.',
        ];

        $list[] = [
            'key' => 'dom',
            'label' => 'DOM / XML eklentisi',
            'ok' => extension_loaded('dom'),
            'detail' => extension_loaded('dom') ? 'İçerik temizleme ve XML desteği hazır.' : 'İçerik güvenliği için dom eklentisi bulunamadı.',
            'fix' => 'Hosting panelinin PHP Eklentileri bölümünden dom (ve xml) seçeneğini açın.',
        ];

        $list[] = [
            'key' => 'curl',
            'label' => 'cURL eklentisi',
            'ok' => extension_loaded('curl'),
            'detail' => extension_loaded('curl') ? 'Dış bağlantılar için cURL hazır.' : 'Dış bağlantılar ve bot için curl eklentisi bulunamadı.',
            'fix' => 'Hosting panelinin PHP Eklentileri bölümünden curl seçeneğini açın.',
        ];

        $storageOk = is_dir($storage) && is_writable($storage);
        $list[] = [
            'key' => 'storage_write',
            'label' => 'storage klasörü yazma izni',
            'ok' => $storageOk,
            'detail' => $storageOk
                ? 'storage klasörüne yazılabiliyor.'
                : 'storage klasörüne yazılamıyor. Veritabanı ve ayarlar buraya kaydedilecek.',
            'fix' => 'Hosting dosya yöneticisinden (File Manager) storage klasörüne sağ tıklayıp izinlerini 775 yapın. Gerekirse sahibini hosting kullanıcınız yapın. Komut satırı varsa: chmod 775 storage',
        ];

        $uploadsOk = is_dir($uploads) && is_writable($uploads);
        $list[] = [
            'key' => 'uploads_write',
            'label' => 'public/uploads klasörü yazma izni',
            'ok' => $uploadsOk,
            'detail' => $uploadsOk
                ? 'public/uploads klasörüne yazılabiliyor.'
                : 'public/uploads klasörüne yazılamıyor. Yüklenen görseller buraya kaydedilecek.',
            'fix' => 'Hosting dosya yöneticisinden public/uploads klasörüne sağ tıklayıp izinlerini 775 yapın. Komut satırı varsa: chmod 775 public/uploads',
        ];

        return $list;
    }

    /**
     * @param list<array{key:string,label:string,ok:bool,detail:string,fix:string}> $requirements
     */
    public function requirementsOk(array $requirements): bool
    {
        foreach ($requirements as $requirement) {
            if (!(bool) $requirement['ok']) {
                return false;
            }
        }
        return true;
    }

    /**
     * storage/install-key.txt dosyasını yoksa oluşturur ve kodunu döner.
     * Kod yalnızca dosyadan okunur; sihirbaz ekranında gösterilmez.
     */
    public function ensureInstallKey(): ?string
    {
        $path = $this->keyPath();
        if (is_file($path)) {
            $existing = trim((string) @file_get_contents($path));
            if ($existing !== '') {
                return $existing;
            }
        }
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (!is_dir($dir) || !is_writable($dir)) {
            return null;
        }
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $parts = [];
        for ($part = 0; $part < 3; $part++) {
            $chunk = '';
            for ($i = 0; $i < 4; $i++) {
                $chunk .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $parts[] = $chunk;
        }
        $key = implode('-', $parts);
        if (@file_put_contents($path, $key . "\n", LOCK_EX) === false) {
            return null;
        }
        @chmod($path, 0600);
        return $key;
    }

    public function verifyInstallKey(string $input): bool
    {
        $path = $this->keyPath();
        if (!is_file($path)) {
            return false;
        }
        $expected = $this->normalizeKey((string) @file_get_contents($path));
        $given = $this->normalizeKey($input);
        return $expected !== '' && $given !== '' && hash_equals($expected, $given);
    }

    private function normalizeKey(string $value): string
    {
        return (string) preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($value)));
    }

    public function deleteInstallKey(): void
    {
        if (is_file($this->keyPath())) {
            @unlink($this->keyPath());
        }
    }

    /**
     * @return array{allowed:bool, wait:int, remaining:int}
     */
    public function keyAttemptStatus(string $ip): array
    {
        $attempts = $this->readAttempts();
        $bucket = $this->attemptBucket($attempts, $this->ipKey($ip));
        if ($bucket === null) {
            return ['allowed' => true, 'wait' => 0, 'remaining' => self::MAX_KEY_ATTEMPTS];
        }
        $remaining = max(0, self::MAX_KEY_ATTEMPTS - (int) $bucket['count']);
        return [
            'allowed' => $remaining > 0,
            'wait' => max(0, (int) $bucket['reset'] - time()),
            'remaining' => $remaining,
        ];
    }

    public function recordKeyFailure(string $ip): void
    {
        $attempts = $this->readAttempts();
        $key = $this->ipKey($ip);
        $bucket = $this->attemptBucket($attempts, $key);
        if ($bucket === null) {
            $attempts[$key] = ['count' => 1, 'reset' => time() + self::KEY_WINDOW_SECONDS];
        } else {
            $attempts[$key] = ['count' => (int) $bucket['count'] + 1, 'reset' => (int) $bucket['reset']];
        }
        $this->writeAttempts($attempts);
    }

    public function clearKeyFailures(string $ip): void
    {
        $attempts = $this->readAttempts();
        unset($attempts[$this->ipKey($ip)]);
        $this->writeAttempts($attempts);
    }

    private function ipKey(string $ip): string
    {
        $ip = trim($ip);
        return hash('sha256', $ip === '' ? 'unknown' : $ip);
    }

    /**
     * @param array<string, array{count:int, reset:int}> $attempts
     * @return array{count:int, reset:int}|null
     */
    private function attemptBucket(array $attempts, string $key): ?array
    {
        $bucket = $attempts[$key] ?? null;
        if (!is_array($bucket)) {
            return null;
        }
        if ((int) ($bucket['reset'] ?? 0) <= time()) {
            return null;
        }
        return ['count' => (int) ($bucket['count'] ?? 0), 'reset' => (int) ($bucket['reset'] ?? 0)];
    }

    /**
     * @return array<string, array{count:int, reset:int}>
     */
    private function readAttempts(): array
    {
        $path = $this->attemptsPath();
        if (!is_file($path)) {
            return [];
        }
        $data = json_decode((string) @file_get_contents($path), true);
        if (!is_array($data)) {
            return [];
        }
        $result = [];
        foreach ($data as $key => $bucket) {
            if (!is_string($key) || !is_array($bucket) || !isset($bucket['count'], $bucket['reset'])) {
                continue;
            }
            if ((int) $bucket['reset'] <= time()) {
                continue;
            }
            $result[$key] = ['count' => (int) $bucket['count'], 'reset' => (int) $bucket['reset']];
        }
        return $result;
    }

    /**
     * @param array<string, array{count:int, reset:int}> $attempts
     */
    private function writeAttempts(array $attempts): void
    {
        $path = $this->attemptsPath();
        $dir = dirname($path);
        if (!is_dir($dir) || !is_writable($dir)) {
            return;
        }
        $json = json_encode($attempts, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if ($json === false) {
            return;
        }
        @file_put_contents($path, $json . "\n", LOCK_EX);
        @chmod($path, 0600);
    }

    /**
     * Sihirbazın kendi koruma testi: storage içine geçici bir dosya yazıp HTTP ile açmayı dener.
     * Dosya web'den 200 ile okunabiliyorsa 'exposed' döner ve kurulum durdurulur.
     *
     * @return 'safe'|'exposed'|'unknown'
     */
    public function checkStorageProtection(string $baseUrl): string
    {
        $dir = $this->storageDir();
        if (!is_dir($dir) || !is_writable($dir)) {
            return 'unknown';
        }
        $token = bin2hex(random_bytes(16));
        $name = '.install-probe-' . bin2hex(random_bytes(4)) . '.txt';
        $path = $dir . '/' . $name;
        if (@file_put_contents($path, $token) === false) {
            return 'unknown';
        }
        $url = rtrim($baseUrl, '/') . '/storage/' . $name;
        $status = 0;
        $body = null;
        try {
            if (function_exists('curl_init')) {
                $curl = curl_init($url);
                if ($curl !== false) {
                    curl_setopt_array($curl, [
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_FOLLOWLOCATION => false,
                        CURLOPT_CONNECTTIMEOUT => 3,
                        CURLOPT_TIMEOUT => 4,
                        CURLOPT_USERAGENT => 'TamioInstaller/1.0',
                    ]);
                    $result = curl_exec($curl);
                    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
                    if (is_string($result)) {
                        $body = $result;
                    }
                }
            } else {
                $context = stream_context_create([
                    'http' => [
                        'method' => 'GET',
                        'timeout' => 4,
                        'follow_location' => 0,
                        'ignore_errors' => true,
                        'header' => "User-Agent: TamioInstaller/1.0\r\n",
                    ],
                ]);
                $result = @file_get_contents($url, false, $context, 0, 4096);
                if (is_string($result)) {
                    $body = $result;
                }
                $headers = $http_response_header ?? [];
                if (isset($headers[0]) && preg_match('#^HTTP/\S+\s+(\d{3})#', (string) $headers[0], $match) === 1) {
                    $status = (int) $match[1];
                }
            }
        } catch (Throwable) {
            $status = 0;
        }
        @unlink($path);

        if ($status === 200 && is_string($body) && str_contains($body, $token)) {
            return 'exposed';
        }
        return $status >= 100 ? 'safe' : 'unknown';
    }

    /**
     * @return list<array{slug:string,name:string,description:string}>
     */
    public function availableThemes(): array
    {
        $themes = [[
            'slug' => 'default',
            'name' => 'Varsayılan',
            'description' => 'Tamio\'nun sade varsayılan görünümü.',
        ]];
        $dir = $this->root . '/public/themes';
        if (!is_dir($dir)) {
            return $themes;
        }
        $entries = scandir($dir) ?: [];
        sort($entries, SORT_STRING);
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..' || $entry === 'default') {
                continue;
            }
            if ($entry[0] === '.' || preg_match('/^[a-z0-9-]+$/', $entry) !== 1) {
                continue;
            }
            $folder = $dir . '/' . $entry;
            if (!is_dir($folder) || !is_file($folder . '/style.css')) {
                continue;
            }
            $name = ucfirst($entry);
            $description = '';
            $metaFile = $folder . '/theme.json';
            if (is_file($metaFile)) {
                $meta = json_decode((string) @file_get_contents($metaFile), true);
                if (is_array($meta)) {
                    if (isset($meta['name']) && is_string($meta['name']) && trim($meta['name']) !== '') {
                        $name = trim($meta['name']);
                    }
                    if (isset($meta['description']) && is_string($meta['description'])) {
                        $description = trim($meta['description']);
                    }
                }
            }
            $themes[] = ['slug' => $entry, 'name' => $name, 'description' => $description];
        }
        return $themes;
    }

    /**
     * @param array<string, mixed> $input
     * @return array{values: array{site_title:string,site_url:string,timezone:string}, errors: list<string>}
     */
    public function validateSiteInput(array $input): array
    {
        $errors = [];
        $title = trim((string) ($input['site_title'] ?? ''));
        if ($title === '' || mb_strlen($title, 'UTF-8') > 100) {
            $errors[] = 'Site adı zorunludur ve en fazla 100 karakter olabilir.';
        }
        $rawUrl = trim((string) ($input['site_url'] ?? ''));
        $url = $this->normalizeSiteUrl($rawUrl);
        if ($url === null) {
            $errors[] = 'Site adresi http:// veya https:// ile başlamalı ve geçerli bir alan adı içermelidir. Alt klasördeyse adresi klasörle birlikte yazın (örnek: https://ornek.com/tamio).';
        }
        $timezone = trim((string) ($input['timezone'] ?? ''));
        $zones = DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC);
        if (!in_array($timezone, $zones, true)) {
            $errors[] = 'Lütfen listeden bir saat dilimi seçin.';
            $timezone = '';
        }
        return [
            'values' => ['site_title' => $title, 'site_url' => $url ?? $rawUrl, 'timezone' => $timezone],
            'errors' => $errors,
        ];
    }

    public function normalizeSiteUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '' || strlen($url) > 255 || preg_match('/[\s\x00-\x1f\x7f]/', $url) === 1) {
            return null;
        }
        $parts = parse_url($url);
        if (!is_array($parts)) {
            return null;
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return null;
        }
        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            return null;
        }
        if (preg_match('/^[a-z0-9.\-:\[\]]+$/', $host) !== 1) {
            return null;
        }
        $port = '';
        if (isset($parts['port'])) {
            $portNumber = (int) $parts['port'];
            if ($portNumber < 1 || $portNumber > 65535) {
                return null;
            }
            $port = ':' . $portNumber;
        }
        $path = (string) ($parts['path'] ?? '');
        if ($path !== '') {
            if ($path[0] !== '/' || str_contains($path, '..') || str_contains($path, '\\')) {
                return null;
            }
            $path = rtrim($path, '/');
        }
        return $scheme . '://' . $host . $port . $path;
    }

    /**
     * @param array<string, mixed> $input
     * @return array{values: array{admin_username:string,admin_email:string,admin_password_hash:string}, errors: list<string>}
     */
    public function validateAdminInput(array $input): array
    {
        $errors = [];
        $username = trim((string) ($input['admin_username'] ?? ''));
        if (preg_match('/^[A-Za-z0-9._-]{3,60}$/', $username) !== 1) {
            $errors[] = 'Kullanıcı adı 3-60 karakter olmalı; yalnızca harf, rakam, nokta, tire ve alt çizgi içerebilir.';
        }
        $email = trim((string) ($input['admin_email'] ?? ''));
        if ($email === '' || strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Geçerli bir e-posta adresi yazın.';
        }
        $password = (string) ($input['admin_password'] ?? '');
        $confirm = (string) ($input['admin_password_confirm'] ?? '');
        $problem = self::passwordProblem($password, $username);
        if ($problem !== null) {
            $errors[] = $problem;
        } elseif (array_key_exists('admin_password_confirm', $input) && !hash_equals($password, $confirm)) {
            $errors[] = 'Şifreler birbiriyle eşleşmiyor.';
        }
        return [
            'values' => [
                'admin_username' => $username,
                'admin_email' => $email,
                'admin_password_hash' => $problem === null ? password_hash($password, PASSWORD_DEFAULT) : '',
            ],
            'errors' => $errors,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{values: array{theme:string,demo_content:bool}, errors: list<string>}
     */
    public function validateThemeInput(array $input): array
    {
        $errors = [];
        $theme = trim((string) ($input['theme'] ?? 'default'));
        $slugs = array_map(static fn (array $theme): string => (string) $theme['slug'], $this->availableThemes());
        if (!in_array($theme, $slugs, true)) {
            $errors[] = 'Lütfen listeden bir tema seçin.';
            $theme = 'default';
        }
        $demo = (string) ($input['demo_content'] ?? '0') === '1';
        return [
            'values' => ['theme' => $theme, 'demo_content' => $demo],
            'errors' => $errors,
        ];
    }

    public static function passwordProblem(string $password, string $username = ''): ?string
    {
        if (mb_strlen($password, 'UTF-8') < 10) {
            return 'Şifre en az 10 karakter olmalı.';
        }
        if (strlen($password) > 200) {
            return 'Şifre en fazla 200 karakter olabilir.';
        }
        if (preg_match('/[A-ZÇĞİÖŞÜ]/u', $password) !== 1
            || preg_match('/[a-zçğıöşü]/u', $password) !== 1
            || preg_match('/[0-9]/', $password) !== 1
        ) {
            return 'Şifre en az bir büyük harf, bir küçük harf ve bir rakam içermeli.';
        }
        $lower = mb_strtolower($password, 'UTF-8');
        $common = ['password', 'admin123', 'admin1234', '1234567890', 'qwerty123', 'sifre12345', 'tamio1234'];
        if (in_array($lower, $common, true)) {
            return 'Bu şifre çok yaygın. Lütfen daha güçlü bir şifre seçin.';
        }
        if ($username !== '' && mb_strlen($username, 'UTF-8') >= 3 && str_contains($lower, mb_strtolower($username, 'UTF-8'))) {
            return 'Şifre kullanıcı adını içermemeli.';
        }
        return null;
    }

    /**
     * Tüm kurulumu tek seferde yapar. Hata olursa hedef veritabanı ve yapılandırma değişmez.
     *
     * @param array<string, mixed> $options
     * @return array{site_url:string, admin_url:string, cron_url:string, theme:string, demo_content:bool, demo_items:int}
     */
    public function install(array $options): array
    {
        if ($this->isInstalled()) {
            throw new \RuntimeException('Kurulum zaten tamamlanmış. Sihirbaz yeniden çalıştırılamaz.');
        }

        $siteInput = $this->validateSiteInput([
            'site_title' => $options['site_title'] ?? '',
            'site_url' => $options['site_url'] ?? '',
            'timezone' => $options['timezone'] ?? '',
        ]);
        $errors = $siteInput['errors'];

        $username = trim((string) ($options['admin_username'] ?? ''));
        $email = trim((string) ($options['admin_email'] ?? ''));
        $hash = trim((string) ($options['admin_password_hash'] ?? ''));
        if ($hash === '' && isset($options['admin_password'])) {
            $password = (string) $options['admin_password'];
            $problem = self::passwordProblem($password, $username);
            if ($problem !== null) {
                $errors[] = $problem;
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
            }
        } elseif ($hash === '' || strlen($hash) < 20) {
            $errors[] = 'Yönetici şifresi belirlenmedi.';
        }
        if (preg_match('/^[A-Za-z0-9._-]{3,60}$/', $username) !== 1) {
            $errors[] = 'Kullanıcı adı 3-60 karakter olmalı; yalnızca harf, rakam, nokta, tire ve alt çizgi içerebilir.';
        }
        if ($email === '' || strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Geçerli bir e-posta adresi gerekli.';
        }

        $themeInput = $this->validateThemeInput([
            'theme' => $options['theme'] ?? 'default',
            'demo_content' => !empty($options['demo_content']) ? '1' : '0',
        ]);
        $errors = array_merge($errors, $themeInput['errors']);

        if ($errors !== []) {
            throw new \InvalidArgumentException(implode(' ', array_unique($errors)));
        }

        $values = [
            'site_title' => $siteInput['values']['site_title'],
            'site_url' => $siteInput['values']['site_url'],
            'timezone' => $siteInput['values']['timezone'],
            'theme' => $themeInput['values']['theme'],
            'demo_content' => $themeInput['values']['demo_content'],
            'admin_username' => $username,
            'admin_email' => $email,
            'admin_password_hash' => $hash,
        ];

        $storage = $this->storageDir();
        if (!is_dir($storage)) {
            @mkdir($storage, 0775, true);
        }
        if (!is_dir($storage) || !is_writable($storage)) {
            throw new \RuntimeException('storage klasörüne yazılamıyor. Lütfen klasör izinlerini 775 yapın.');
        }
        $uploads = $this->uploadDir();
        if (!is_dir($uploads)) {
            @mkdir($uploads, 0775, true);
        }

        $dbPath = $this->dbPath();
        $dbDir = dirname($dbPath);
        if (!is_dir($dbDir)) {
            @mkdir($dbDir, 0775, true);
        }
        if (!is_dir($dbDir) || !is_writable($dbDir)) {
            throw new \RuntimeException('Veritabanı klasörüne yazılamıyor: ' . $dbDir);
        }

        // Eski yarım kalmış geçici dosyaları temizle.
        foreach (glob($dbPath . '.installing-*') ?: [] as $stale) {
            @unlink($stale);
            @unlink($stale . '-wal');
            @unlink($stale . '-shm');
        }
        foreach (glob($storage . '/.install-probe-*') ?: [] as $probe) {
            @unlink($probe);
        }

        $tempDb = $dbPath . '.installing-' . bin2hex(random_bytes(4));
        $demoCount = 0;

        try {
            Database::close();
            Database::init($tempDb, $this->root . '/database/schema.sql');
            $pdo = Database::pdo();
            $demoCount = $this->seedDatabase($pdo, $values);
            // WAL içeriğini ana dosyaya yaz ve bağlantıyı kapat; sonra dosya taşınabilir.
            $pdo->exec('PRAGMA wal_checkpoint(TRUNCATE)');
            $pdo->exec('PRAGMA journal_mode = DELETE');
            Database::close();

            if (!is_file($tempDb)) {
                throw new \RuntimeException('Veritabanı dosyası oluşturulamadı.');
            }
            if (is_file($dbPath)) {
                // Kullanıcı yoksa önceki yarım kurulumdan kalan boş dosyadır; güvenle değiştirilir.
                @unlink($dbPath);
                @unlink($dbPath . '-wal');
                @unlink($dbPath . '-shm');
            }
            if (!@rename($tempDb, $dbPath)) {
                throw new \RuntimeException('Veritabanı dosyası hedefe taşınamadı.');
            }
        } catch (Throwable $error) {
            Database::close();
            @unlink($tempDb);
            @unlink($tempDb . '-wal');
            @unlink($tempDb . '-shm');
            throw $error;
        }

        $cronKey = bin2hex(random_bytes(24));
        $this->writeConfig([
            'app_url' => $values['site_url'],
            'env' => 'production',
            'debug' => false,
            'timezone' => $values['timezone'],
            'cron_key' => $cronKey,
        ]);

        $this->writeLock();
        $this->deleteInstallKey();
        @unlink($this->attemptsPath());
        foreach (glob($storage . '/.install-probe-*') ?: [] as $probe) {
            @unlink($probe);
        }

        $base = rtrim($values['site_url'], '/');
        return [
            'site_url' => $base . '/',
            'admin_url' => $base . '/admin/login',
            'cron_url' => $base . '/cron/' . $cronKey,
            'theme' => $values['theme'],
            'demo_content' => $values['demo_content'],
            'demo_items' => $demoCount,
        ];
    }

    /**
     * @param array<string, mixed> $values
     */
    private function seedDatabase(PDO $pdo, array $values): int
    {
        $siteTitle = (string) $values['site_title'];
        $defaults = [
            'site_title' => $siteTitle,
            'tagline' => 'Sade, hızlı ve aranabilir içerik',
            'site_description' => $siteTitle . ' için sade, hızlı ve aranabilir içerik yönetim sistemi.',
            'home_seo_title' => '',
            'organization_name' => $siteTitle,
            'contact_email' => 'merhaba@example.com',
            'posts_per_page' => '9',
            'footer_text' => 'PHP ile geliştirilmiş hafif içerik yönetim sistemi.',
            'default_og_image' => '',
            'social_x' => '',
            'social_github' => '',
            'social_linkedin' => '',
            'social_youtube' => '',
            'social_instagram' => '',
            'google_site_verification' => '',
            'bing_site_verification' => '',
            'language' => 'tr',
            'adsense_publisher' => '',
            'ads_placeholder' => '1',
            'ads_txt_extra' => '',
            'active_theme' => (string) $values['theme'],
        ];
        $settingStmt = $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (:key, :value)');
        foreach ($defaults as $key => $value) {
            $settingStmt->execute([':key' => $key, ':value' => $value]);
        }

        $userStmt = $pdo->prepare(
            'INSERT INTO users (username, email, password_hash, role) VALUES (:username, :email, :hash, :role)'
        );
        $userStmt->execute([
            ':username' => (string) $values['admin_username'],
            ':email' => (string) $values['admin_email'],
            ':hash' => (string) $values['admin_password_hash'],
            ':role' => 'admin',
        ]);

        $slotStmt = $pdo->prepare(
            "INSERT OR IGNORE INTO ad_slots (name, label, enabled, adsense_slot, min_height, custom_html)
             VALUES (:name, :label, :enabled, '', :min_height, '')"
        );
        foreach ([
            ['header', 'Üst alan', 1, 90],
            ['home_infeed', 'Ana sayfa akışı', 1, 250],
            ['article_inline', 'Yazı içi', 1, 250],
            ['sidebar', 'Kenar çubuğu', 1, 320],
            ['footer', 'Alt alan', 1, 90],
        ] as [$name, $label, $enabled, $height]) {
            $slotStmt->execute([':name' => $name, ':label' => $label, ':enabled' => $enabled, ':min_height' => $height]);
        }

        if (!$values['demo_content']) {
            return 0;
        }

        $demo = require $this->root . '/database/demo-content.php';
        if (!is_array($demo)) {
            return 0;
        }
        $categoryIds = [];
        $categoryStmt = $pdo->prepare('INSERT OR IGNORE INTO categories (name, slug, description) VALUES (:name, :slug, :description)');
        foreach ((array) ($demo['categories'] ?? []) as $category) {
            $categoryStmt->execute([
                ':name' => (string) $category['name'],
                ':slug' => (string) $category['slug'],
                ':description' => (string) $category['description'],
            ]);
            $idStmt = $pdo->prepare('SELECT id FROM categories WHERE slug = :slug LIMIT 1');
            $idStmt->execute([':slug' => (string) $category['slug']]);
            $categoryIds[(string) $category['slug']] = (int) $idStmt->fetchColumn();
        }

        $hasHeadline = false;
        foreach ($pdo->query('PRAGMA table_info(posts)')->fetchAll(PDO::FETCH_ASSOC) as $column) {
            if ((string) ($column['name'] ?? '') === 'is_headline') {
                $hasHeadline = true;
                break;
            }
        }
        $postStmt = $pdo->prepare(
            "INSERT OR IGNORE INTO posts
                (type, title, slug, excerpt, content, category_id, status, featured_image" . ($hasHeadline ? ', is_headline' : '') . ",
                 seo_title, seo_description, focus_keyword, robots, source_url, created_at, updated_at, published_at)
             VALUES
                (:type, :title, :slug, :excerpt, :content, :category_id, 'published', ''" . ($hasHeadline ? ', :is_headline' : '') . ",
                 :seo_title, :seo_description, '', '', '', :created_at, :updated_at, :published_at)"
        );
        $count = 0;
        foreach ((array) ($demo['posts'] ?? []) as $post) {
            $published = date('Y-m-d H:i:s', strtotime('-' . (int) $post['days_ago'] . ' days'));
            $slug = (string) $post['slug'];
            $postParams = [
                ':type' => (string) $post['type'],
                ':title' => (string) $post['title'],
                ':slug' => $slug,
                ':excerpt' => (string) $post['excerpt'],
                ':content' => (string) $post['content'],
                ':category_id' => $categoryIds[(string) $post['category']] ?? null,
                ':seo_title' => (string) $post['seo_title'],
                ':seo_description' => (string) $post['seo_description'],
                ':created_at' => $published,
                ':updated_at' => $published,
                ':published_at' => $published,
            ];
            if ($hasHeadline) {
                $postParams[':is_headline'] = (!empty($post['is_headline']) && (string) $post['type'] === 'post') ? 1 : 0;
            }
            $postStmt->execute($postParams);
            if ($postStmt->rowCount() > 0) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function writeConfig(array $data): void
    {
        $path = $this->configPath();
        $dir = dirname($path);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Ayarlar klasörü oluşturulamadı.');
        }
        if (!is_writable($dir)) {
            throw new \RuntimeException('Ayarlar klasörüne yazılamıyor.');
        }
        $content = "<?php\n\n"
            . "declare(strict_types=1);\n\n"
            . "// Tamio yapılandırması. Bu dosya web'den erişilememelidir.\n"
            . "// Öncelik: ortam değişkeni > bu dosya > varsayılan.\n"
            . "return " . var_export($data, true) . ";\n";
        $temp = $path . '.tmp-' . bin2hex(random_bytes(4));
        if (@file_put_contents($temp, $content, LOCK_EX) === false) {
            @unlink($temp);
            throw new \RuntimeException('Ayarlar dosyası yazılamadı.');
        }
        @chmod($temp, 0640);
        if (!@rename($temp, $path)) {
            @unlink($temp);
            throw new \RuntimeException('Ayarlar dosyası kaydedilemedi.');
        }
    }

    private function writeLock(): void
    {
        $version = trim((string) @file_get_contents($this->root . '/VERSION'));
        $payload = [
            'installed_at' => date('c'),
            'version' => $version !== '' ? $version : '1.0.0',
        ];
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        @file_put_contents($this->lockPath(), ($json !== false ? $json : '{}') . "\n", LOCK_EX);
        @chmod($this->lockPath(), 0640);
    }
}
