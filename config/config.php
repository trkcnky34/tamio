<?php

declare(strict_types=1);

/**
 * Uygulama yapılandırması.
 * Öncelik sırası: ortam değişkeni > storage/config.php > varsayılan.
 */
$env = static function (string $key, ?string $default = null): ?string {
    $value = getenv($key);
    if ($value === false && isset($_ENV[$key])) {
        $value = $_ENV[$key];
    }
    if ($value === false && isset($_SERVER[$key])) {
        $value = $_SERVER[$key];
    }
    return ($value === false || $value === '') ? $default : (string) $value;
};

$root = dirname(__DIR__);

$storageEnv = $env('TAMIO_STORAGE_DIR');
$storageDir = $storageEnv !== null ? rtrim($storageEnv, '/') : $root . '/storage';

$configFile = $env('TAMIO_CONFIG_PATH');
if ($configFile === null) {
    $configFile = $storageDir . '/config.php';
}
$fileConfig = [];
if (is_file($configFile)) {
    $loaded = require $configFile;
    if (is_array($loaded)) {
        $fileConfig = $loaded;
    }
}
$fromFile = static function (string $key, mixed $default = null) use ($fileConfig): mixed {
    if (!array_key_exists($key, $fileConfig)) {
        return $default;
    }
    $value = $fileConfig[$key];
    return ($value === null || $value === '') ? $default : $value;
};

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ($env('TRUST_PROXY', '0') === '1' && (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'));

$rawHost = $env('HTTP_HOST');
$host = is_string($rawHost) && preg_match('/^[A-Za-z0-9.\-:]+$/', $rawHost) === 1 ? $rawHost : null;
$appUrl = $env('APP_URL');
if ($appUrl === null) {
    $fileUrl = $fromFile('app_url');
    $appUrl = is_string($fileUrl) && $fileUrl !== '' ? $fileUrl : null;
}

if ($appUrl !== null) {
    $baseUrl = rtrim($appUrl, '/');
} elseif ($host !== null) {
    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    // Kök klasörü public olarak ayarlanamayan hostinglerde istekler public/index.php dosyasına yönlenir.
    if (str_ends_with($scriptName, '/public/index.php') || $scriptName === '/public/index.php' || str_ends_with($scriptName, '/public/install.php')) {
        $scriptDir = str_replace('\\', '/', dirname(dirname($scriptName)));
    } else {
        $scriptDir = str_replace('\\', '/', dirname($scriptName));
    }
    $scriptDir = ($scriptDir === '/' || $scriptDir === '.' || $scriptDir === '\\') ? '' : rtrim($scriptDir, '/');
    $baseUrl = ($isHttps ? 'https' : 'http') . '://' . $host . $scriptDir;
} else {
    $baseUrl = 'http://localhost:8000';
}

$envMode = $env('APP_ENV');
$debugEnv = $env('APP_DEBUG');
$timezoneEnv = $env('APP_TIMEZONE');
$dbPathEnv = $env('DB_PATH');
$uploadsEnv = $env('UPLOADS_DIR');
$cronEnv = $env('CRON_KEY');

return [
    'env' => $envMode !== null ? $envMode : (string) $fromFile('env', 'production'),
    'debug' => $debugEnv !== null ? $debugEnv === '1' : (bool) $fromFile('debug', false),
    'timezone' => $timezoneEnv !== null ? $timezoneEnv : (string) $fromFile('timezone', 'Europe/Istanbul'),
    'base_url' => $baseUrl,
    'db_path' => $dbPathEnv !== null ? $dbPathEnv : (string) $fromFile('db_path', $storageDir . '/database.sqlite'),
    'upload_dir' => $uploadsEnv !== null ? $uploadsEnv : (string) $fromFile('upload_dir', $root . '/public/uploads'),
    'cron_key' => $cronEnv !== null ? $cronEnv : (string) $fromFile('cron_key', ''),
    'storage_dir' => $storageDir,
    'update_feed_url' => $env('UPDATE_FEED_URL') ?? (string) $fromFile('update_feed_url', 'https://api.github.com/repos/trkcnky34/tamio/releases/latest'),
    'upload_max_bytes' => 5 * 1024 * 1024,
];
