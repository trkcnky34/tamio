<?php

declare(strict_types=1);

/**
 * Uygulama yapılandırması.
 * Değerler ortam değişkenlerinden (APP_URL, APP_ENV, APP_DEBUG, DB_PATH) okunur.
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

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ($env('TRUST_PROXY', '0') === '1' && (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'));

$rawHost = $env('HTTP_HOST');
$host = is_string($rawHost) && preg_match('/^[A-Za-z0-9.\-:]+$/', $rawHost) === 1 ? $rawHost : null;
$appUrl = $env('APP_URL');

if ($appUrl !== null) {
    $baseUrl = rtrim($appUrl, '/');
} elseif ($host !== null) {
    $scriptDir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php')));
    $scriptDir = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');
    $baseUrl = ($isHttps ? 'https' : 'http') . '://' . $host . $scriptDir;
} else {
    $baseUrl = 'http://localhost:8000';
}

$root = dirname(__DIR__);

return [
    'env' => $env('APP_ENV', 'production'),
    'debug' => $env('APP_DEBUG', '0') === '1',
    'timezone' => $env('APP_TIMEZONE', 'Europe/Istanbul'),
    'base_url' => $baseUrl,
    'db_path' => $env('DB_PATH', $root . '/storage/database.sqlite'),
    'upload_dir' => $env('UPLOADS_DIR', $root . '/public/uploads'),
    'upload_max_bytes' => 5 * 1024 * 1024,
];
