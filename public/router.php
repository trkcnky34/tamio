<?php

declare(strict_types=1);

/**
 * PHP yerleşik sunucusu için yönlendirme betiği:
 * php -S 127.0.0.1:8000 -t public public/router.php
 */
$uri = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

if (preg_match('#^/(uploads|themes)/.*\.(php|php3|php4|php5|phtml|phar|pl|py|jsp|asp|sh|cgi)$#i', $uri) === 1) {
    http_response_code(403);
    exit('Forbidden');
}

if (str_contains($uri, '..') || str_contains($uri, "\0") || str_contains($uri, '\\')) {
    http_response_code(400);
    exit('Bad request');
}

$file = realpath(__DIR__ . $uri);
$publicRoot = realpath(__DIR__);
if ($uri !== '/' && $file !== false && $publicRoot !== false && str_starts_with($file, $publicRoot . DIRECTORY_SEPARATOR) && is_file($file)) {
    $base = basename($file);
    if (str_starts_with($base, '.') || preg_match('/\.(php|php3|php4|php5|phtml|phar|pl|py|jsp|asp|sh|cgi)$/i', $base) === 1) {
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

require __DIR__ . '/index.php';
