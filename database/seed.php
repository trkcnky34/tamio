<?php

declare(strict_types=1);

/**
 * Terminalden kurulum betiği: web sihirbazı ile aynı Installer sınıfını kullanır.
 * Kullanım: ADMIN_PASSWORD='GucluSifre!2026' php database/seed.php
 * Ortam değişkenleri: ADMIN_USERNAME, ADMIN_PASSWORD, ADMIN_EMAIL, APP_URL,
 * APP_TIMEZONE, ACTIVE_THEME, DEMO_CONTENT (1/0), SITE_TITLE
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Bu betik yalnızca komut satırından çalıştırılabilir.');
}

if (version_compare(PHP_VERSION, '8.1.0', '<')) {
    fwrite(STDERR, "Tamio en az PHP 8.1 ister. Sunucuda PHP " . PHP_VERSION . " çalışıyor.\n");
    exit(1);
}

define('TAMIO_INSTALL_BOOTSTRAP', true);
require dirname(__DIR__) . '/src/bootstrap.php';

use App\Core\Installer;

$installer = new Installer(ROOT_PATH, (array) $GLOBALS['config']);

if ($installer->isInstalled()) {
    echo "Kurulum zaten yapılmış. Veritabanına dokunulmadı. Yönetim: " . rtrim((string) config('base_url'), '/') . "/admin/login\n";
    exit(0);
}

$adminPassword = getenv('ADMIN_PASSWORD');
if ($adminPassword === false || $adminPassword === '') {
    fwrite(STDERR, "ADMIN_PASSWORD ortam değişkenini ayarlayın. Şifre en az 10 karakter olmalı; büyük harf, küçük harf ve rakam içermeli.\n");
    exit(1);
}

$baseUrl = (string) config('base_url', 'http://localhost:8000');
$siteUrl = getenv('APP_URL');
if ($siteUrl === false || $siteUrl === '') {
    $siteUrl = $baseUrl;
}
$demo = getenv('DEMO_CONTENT');
$options = [
    'site_title' => getenv('SITE_TITLE') ?: 'Tamio',
    'site_url' => $siteUrl,
    'timezone' => getenv('APP_TIMEZONE') ?: (string) config('timezone', 'Europe/Istanbul'),
    'admin_username' => getenv('ADMIN_USERNAME') ?: 'admin',
    'admin_email' => getenv('ADMIN_EMAIL') ?: 'admin@example.com',
    'admin_password' => $adminPassword,
    'theme' => getenv('ACTIVE_THEME') ?: 'default',
    'demo_content' => !($demo === '0' || $demo === 'false'),
];

try {
    $result = $installer->install($options);
} catch (Throwable $error) {
    fwrite(STDERR, "Kurulum başarısız: " . $error->getMessage() . "\n");
    exit(1);
}

echo "Kurulum tamamlandı.\n";
echo "Site: " . $result['site_url'] . "\n";
echo "Yönetim: " . $result['admin_url'] . "\n";
if ($result['demo_content']) {
    echo "Demo içerik: " . $result['demo_items'] . " öğe\n";
}
echo "Zamanlanmış görev adresi: " . $result['cron_url'] . "\n";
