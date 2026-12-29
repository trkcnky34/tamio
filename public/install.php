<?php

// Bu dosya PHP 5/7 ile de çalışabilen basit sözdizimi kullanır.
// Böylece PHP sürümü eskiyse beyaz sayfa yerine açıklama görünür.

if (version_compare(PHP_VERSION, '8.1.0', '<')) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    $version = htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>PHP sürümü yetersiz</title></head>'
        . '<body style="margin:0;padding:24px;font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;line-height:1.6;color:#16241f;background:#f5f6f2">'
        . '<main style="max-width:640px;margin:8vh auto;background:#fff;border:1px solid #d6ddd5;border-radius:14px;padding:24px">'
        . '<h1 style="font-size:1.4rem;margin-top:0">PHP sürümü yetersiz</h1>'
        . '<p>Tamio en az PHP 8.1 ister. Bu sunucuda PHP ' . $version . ' çalışıyor.</p>'
        . '<p>Hosting panelinizde (örneğin cPanel &gt; MultiPHP Manager) alan adının PHP sürümünü 8.1 veya üzerine yükseltin. Panelde bu seçenek yoksa hosting sağlayıcınızdan sürüm yükseltmesini isteyin.</p>'
        . '</main></body></html>';
    exit;
}

$root = dirname(__DIR__);
$GLOBALS['config'] = require $root . '/config/config.php';
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', $root);
}
if (!defined('SRC_PATH')) {
    define('SRC_PATH', $root . '/src');
}
spl_autoload_register(function ($class) use ($root) {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = $root . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});
require $root . '/src/helpers.php';

(new App\Core\InstallWizard($root))->run();
