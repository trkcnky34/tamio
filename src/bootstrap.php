<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\Security;
use App\Core\Settings;

define('ROOT_PATH', dirname(__DIR__));
define('SRC_PATH', ROOT_PATH . '/src');

$GLOBALS['config'] = require ROOT_PATH . '/config/config.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = SRC_PATH . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require SRC_PATH . '/helpers.php';

date_default_timezone_set((string) config('timezone', 'Europe/Istanbul'));
error_reporting(E_ALL);
ini_set('display_errors', config('debug') ? '1' : '0');
ini_set('log_errors', '1');

$storageDir = rtrim((string) config('storage_dir', ROOT_PATH . '/storage'), '/\\');
if (!is_dir($storageDir)) {
    mkdir($storageDir, 0775, true);
}
ini_set('error_log', $storageDir . '/php-error.log');

set_exception_handler(static function (Throwable $exception): void {
    error_log((string) $exception);
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    if (config('debug')) {
        echo '<pre>' . htmlspecialchars((string) $exception, ENT_QUOTES, 'UTF-8') . '</pre>';
    } else {
        echo 'Beklenmeyen bir hata oluştu. Lütfen daha sonra tekrar deneyin.';
    }
    exit(1);
});

if (!defined('TAMIO_INSTALL_BOOTSTRAP')) {
    // Kurulu değilse tüm adresler sihirbaza yönlensin.
    if (PHP_SAPI !== 'cli' && !(new App\Core\Installer(ROOT_PATH))->isInstalled()) {
        $installUrl = rtrim((string) config('base_url', ''), '/') . '/install.php';
        header('Location: ' . $installUrl, true, 302);
        exit;
    }
    if (PHP_SAPI !== 'cli' && App\Core\UpdateManager::isMaintenance()) {
        $recovered = App\Core\UpdateManager::recoverIfStale();
        if (!$recovered) {
            $requestPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
            $basePrefix = rtrim((string) parse_url((string) config('base_url', ''), PHP_URL_PATH), '/');
            if ($basePrefix !== '' && str_starts_with($requestPath, $basePrefix)) {
                $requestPath = substr($requestPath, strlen($basePrefix));
            }
            $allowedDuringMaintenance = str_starts_with($requestPath, '/admin') || $requestPath === '/install.php' || str_starts_with($requestPath, '/cron/');
            if (!$allowedDuringMaintenance) {
                http_response_code(503);
                header('Retry-After: 120');
                header('Content-Type: text/html; charset=utf-8');
                echo '<!DOCTYPE html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Kısa bir bakım var</title></head>'
                    . '<body style="margin:0;padding:24px;font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;line-height:1.6;color:#16241f;background:#f5f6f2">'
                    . '<main style="max-width:560px;margin:10vh auto;background:#fff;border:1px solid #d6ddd5;border-radius:14px;padding:24px">'
                    . '<h1 style="font-size:1.4rem;margin-top:0">Kısa bir bakım var</h1>'
                    . '<p>Site şu anda güncelleniyor. Lütfen birkaç dakika sonra yeniden deneyin.</p></main></body></html>';
                exit;
            }
        }
    }
    Database::init((string) config('db_path'), ROOT_PATH . '/database/schema.sql');
    Settings::load();
    App\Core\PluginManager::loadActive();
}

if (PHP_SAPI !== 'cli') {
    Security::startSession();
    Security::sendHeaders();
}
