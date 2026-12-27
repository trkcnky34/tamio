<?php

declare(strict_types=1);

/**
 * PHP yerleşik sunucusu için yönlendirme betiği:
 * php -S 127.0.0.1:8000 -t public public/router.php
 */
$uri = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

if (str_contains($uri, '..') || str_contains($uri, "\0") || str_contains($uri, '\\')) {
    http_response_code(400);
    exit('Bad request');
}

$file = realpath(__DIR__ . $uri);
$publicRoot = realpath(__DIR__);
if ($uri !== '/' && $file !== false && $publicRoot !== false && str_starts_with($file, $publicRoot) && is_file($file)) {
    return false; // Statik dosyayı sunucu doğrudan sunsun.
}

require __DIR__ . '/index.php';
