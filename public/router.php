<?php

// PHP yerleşik sunucusu için yönlendirme betiği:
// php -S 127.0.0.1:8000 -t public public/router.php
// PHP sürümü eskiyse beyaz sayfa yerine açıklama göster.

if (version_compare(PHP_VERSION, '8.1.0', '<')) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    $version = htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>PHP sürümü yetersiz</title></head>'
        . '<body style="margin:0;padding:24px;font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;line-height:1.6;color:#16241f;background:#f5f6f2">'
        . '<main style="max-width:640px;margin:8vh auto;background:#fff;border:1px solid #d6ddd5;border-radius:14px;padding:24px">'
        . '<h1 style="font-size:1.4rem;margin-top:0">PHP sürümü yetersiz</h1>'
        . '<p>Tamio en az PHP 8.1 ister. Bu sunucuda PHP ' . $version . ' çalışıyor.</p>'
        . '<p>Hosting panelinizden PHP sürümünü 8.1 veya üzerine yükseltin.</p>'
        . '</main></body></html>';
    exit;
}

$uri = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

if (preg_match('#^/(uploads|themes)/.*\.(php|php3|php4|php5|phtml|phar|pl|py|jsp|asp|sh|cgi)$#i', $uri) === 1) {
    http_response_code(403);
    exit('Forbidden');
}

if (strpos($uri, '..') !== false || strpos($uri, "\0") !== false || strpos($uri, '\\') !== false) {
    http_response_code(400);
    exit('Bad request');
}

$file = realpath(__DIR__ . $uri);
$publicRoot = realpath(__DIR__);
if ($uri !== '/' && $file !== false && $publicRoot !== false && strpos($file, $publicRoot . DIRECTORY_SEPARATOR) === 0 && is_file($file)) {
    $base = basename($file);
    if (strpos($base, '.') === 0 || preg_match('/\.(php|php3|php4|php5|phtml|phar|pl|py|jsp|asp|sh|cgi)$/i', $base) === 1) {
        // Sihirbaz sayfası doğrudan çalışsın.
        if ($uri === '/install.php') {
            require __DIR__ . '/install.php';
            return true;
        }
        http_response_code(403);
        exit('Forbidden');
    }
    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
    return false; // Statik dosyayı sunucu doğrudan sunsun.
}

// Geliştirme/test: UPLOADS_DIR public dışında bir klasöre ayarlanmışsa /uploads/ isteklerini oradan sun.
$uploadsDir = getenv('UPLOADS_DIR');
if ($uploadsDir !== false && $uploadsDir !== '' && $uri !== '/uploads' && str_starts_with($uri, '/uploads/')) {
    $candidate = realpath($uploadsDir . substr($uri, strlen('/uploads')));
    $realUploads = realpath($uploadsDir);
    if ($candidate !== false && $realUploads !== false && str_starts_with($candidate, $realUploads . DIRECTORY_SEPARATOR) && is_file($candidate)) {
        $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
        $types = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif'];
        if (isset($types[$ext])) {
            header('Content-Type: ' . $types[$ext]);
            header('X-Content-Type-Options: nosniff');
            readfile($candidate);
            return true;
        }
    }
    http_response_code(404);
    exit('Not found');
}

require __DIR__ . '/index.php';
