<?php

// PHP sürümü eskiyse beyaz sayfa yerine açıklama göster.
if (version_compare(PHP_VERSION, '8.1.0', '<')) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>PHP sürümü yetersiz</title></head><body style="margin:0;padding:24px;font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;line-height:1.6;color:#172522;background:#f6f7f3"><main style="max-width:640px;margin:8vh auto;background:#fff;border:1px solid #d4dcd4;border-radius:14px;padding:24px"><h1 style="font-size:1.4rem;margin-top:0">PHP sürümü yetersiz</h1><p>Tamio en az PHP 8.1 ister. Bu sunucuda PHP ' . htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8') . ' çalışıyor.</p><p>Hosting panelinizden PHP sürümünü 8.1 veya üzerine yükseltin. Panelde seçenek yoksa hosting sağlayıcınızdan sürüm yükseltmesini isteyin.</p></main></body></html>';
    exit;
}

require __DIR__ . '/public/index.php';
