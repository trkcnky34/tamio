<?php

declare(strict_types=1);

namespace App\Core;

final class HttpClient
{
    private const MAX_RESPONSE_BYTES = 2 * 1024 * 1024;

    /** @return string|null */
    public static function get(string $url, int $timeout = 30, int $retries = 1, int $maxBytes = self::MAX_RESPONSE_BYTES): ?string
    {
        return self::request($url, 'GET', [], null, $timeout, $retries, 3, $maxBytes);
    }

    /**
     * @param array<string, string> $headers
     * @return string|null
     */
    public static function postJson(string $url, array $headers, array $body, int $timeout = 60, int $retries = 1): ?string
    {
        $payload = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($payload === false) {
            return null;
        }
        return self::post($url, $headers, $payload, $timeout, $retries);
    }

    /**
     * @param array<string, string> $headers
     * @return string|null
     */
    public static function post(string $url, array $headers, string $body, int $timeout = 60, int $retries = 1): ?string
    {
        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }
        $headerLines[] = 'Content-Type: application/json';
        return self::request($url, 'POST', $headerLines, $body, $timeout, $retries, 0, self::MAX_RESPONSE_BYTES);
    }

    /**
     * @param list<string> $headerLines
     */
    private static function request(
        string $url,
        string $method,
        array $headerLines,
        ?string $payload,
        int $timeout,
        int $retries,
        int $maxRedirects,
        int $maxBytes = self::MAX_RESPONSE_BYTES
    ): ?string {
        $maxBytes = max(1, $maxBytes);
        for ($hop = 0; $hop <= $maxRedirects; $hop++) {
            if (!Security::isSafeExternalUrl($url)) {
                return null;
            }
            for ($attempt = 0; $attempt <= $retries; $attempt++) {
                $http = [
                    'method' => $method,
                    'timeout' => $timeout,
                    'header' => ($headerLines === [] ? "User-Agent: TamioBot/1.0\r\n" : implode("\r\n", $headerLines) . "\r\n"),
                    'ignore_errors' => true,
                    'follow_location' => 0,
                ];
                if ($payload !== null) {
                    $http['content'] = $payload;
                }
                $context = stream_context_create([
                    'http' => $http,
                    'ssl' => [
                        'verify_peer' => true,
                        'verify_peer_name' => true,
                    ],
                ]);
                $result = @file_get_contents($url, false, $context, 0, $maxBytes + 1);
                $responseHeaders = $http_response_header ?? [];
                if (is_string($result)) {
                    if (strlen($result) > $maxBytes) {
                        error_log('HttpClient yanıt boyut sınırı aşıldı: ' . $url);
                        return null;
                    }
                    $status = self::statusCode($responseHeaders);
                    if ($status >= 300 && $status < 400) {
                        if ($hop >= $maxRedirects) {
                            return null;
                        }
                        $location = self::headerValue($responseHeaders, 'Location');
                        if ($location === null) {
                            return null;
                        }
                        $url = self::resolveUrl($url, $location);
                        continue 2;
                    }
                    if ($status >= 200 && $status < 300) {
                        return $result;
                    }
                }
                if ($attempt < $retries) {
                    usleep(200000);
                }
            }
            return null;
        }
        return null;
    }

    /** @param list<string> $headers */
    private static function statusCode(array $headers): int
    {
        return preg_match('#^HTTP/\S+\s+(\d{3})#', (string) ($headers[0] ?? ''), $m) === 1 ? (int) $m[1] : 0;
    }

    /** @param list<string> $headers */
    private static function headerValue(array $headers, string $name): ?string
    {
        foreach ($headers as $line) {
            if (stripos($line, $name . ':') === 0) {
                return trim(substr($line, strlen($name) + 1));
            }
        }
        return null;
    }

    private static function resolveUrl(string $base, string $location): string
    {
        if (preg_match('#^https?://#i', $location) === 1) {
            return $location;
        }
        $parts = parse_url($base);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return $location;
        }
        $scheme = (string) $parts['scheme'];
        $host = (string) $parts['host'];
        $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
        if (str_starts_with($location, '//')) {
            return $scheme . ':' . $location;
        }
        if (str_starts_with($location, '/')) {
            return $scheme . '://' . $host . $port . $location;
        }
        $dir = str_starts_with((string) ($parts['path'] ?? ''), '/')
            ? dirname((string) $parts['path'])
            : '';
        $path = ($dir === '/' || $dir === '.' || $dir === '' ? '' : rtrim($dir, '/')) . '/' . $location;
        $segments = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment === '.' || $segment === '') {
                continue;
            }
            if ($segment === '..') {
                array_pop($segments);
                continue;
            }
            $segments[] = $segment;
        }
        return $scheme . '://' . $host . $port . '/' . implode('/', $segments);
    }
}
