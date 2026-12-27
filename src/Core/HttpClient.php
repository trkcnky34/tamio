<?php

declare(strict_types=1);

namespace App\Core;

final class HttpClient
{
    /** @return string|null */
    public static function get(string $url, int $timeout = 30, int $retries = 1): ?string
    {
        if (!preg_match('#^https?://#i', $url)) {
            return null;
        }
        for ($attempt = 0; $attempt <= $retries; $attempt++) {
            $context = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'timeout' => $timeout,
                    'header' => "User-Agent: TamioBot/1.0\r\nAccept: */*\r\n",
                    'ignore_errors' => true,
                ],
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                ],
            ]);
            $result = @file_get_contents($url, false, $context);
            if (is_string($result)) {
                $status = $http_response_header[0] ?? '';
                if (!(preg_match('#^HTTP/\S+\s+(\d{3})#', $status, $m) && (int) $m[1] >= 400)) {
                    return $result;
                }
            }
            if ($attempt < $retries) {
                usleep(200000);
            }
        }
        return null;
    }

    /** @return string|null */
    public static function postJson(string $url, array $headers, array $body, int $timeout = 60, int $retries = 1): ?string
    {
        if (!preg_match('#^https?://#i', $url)) {
            return null;
        }
        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }
        $headerLines[] = 'Content-Type: application/json';
        $payload = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        for ($attempt = 0; $attempt <= $retries; $attempt++) {
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'timeout' => $timeout,
                    'header' => implode("\r\n", $headerLines) . "\r\n",
                    'content' => $payload,
                    'ignore_errors' => true,
                ],
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                ],
            ]);
            $result = @file_get_contents($url, false, $context);
            if (is_string($result)) {
                $status = $http_response_header[0] ?? '';
                if (!(preg_match('#^HTTP/\S+\s+(\d{3})#', $status, $m) && (int) $m[1] >= 400)) {
                    return $result;
                }
            }
            if ($attempt < $retries) {
                usleep(200000);
            }
        }
        return null;
    }
}
