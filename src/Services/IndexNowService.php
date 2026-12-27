<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpClient;
use App\Core\Settings;

final class IndexNowService
{
    public static function ping(string $url): void
    {
        $key = trim(Settings::get('indexnow_key', ''));
        if ($key === '') {
            return;
        }
        $host = (string) parse_url($url, PHP_URL_HOST);
        if ($host === '') {
            $host = (string) parse_url(url('/'), PHP_URL_HOST);
        }
        $body = [
            'host' => $host,
            'key' => $key,
            'keyLocation' => url('/' . $key . '.txt'),
            'urlList' => [$url],
        ];
        HttpClient::postJson('https://api.indexnow.org/indexnow', [], $body, 10, 0);
    }
}
