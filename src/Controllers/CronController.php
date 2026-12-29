<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\CronService;

/**
 * Terminal olmayan hostinglerde zamanlanmış görevler için gizli anahtarlı adres.
 * Adres: /cron/{cron_key} — anahtar storage/config.php içinde cron_key olarak durur.
 */
final class CronController
{
    public function run(string $key): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store');

        $expected = (string) config('cron_key', '');
        if ($expected === '' || strlen($expected) < 16 || !hash_equals($expected, $key)) {
            http_response_code(404);
            echo "Bulunamadı.\n";
            return;
        }

        echo CronService::run() . "\n";
    }
}
