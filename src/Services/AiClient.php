<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpClient;

final class AiClient
{
    /**
     * @return array{provider:string, apiKey:string, baseUrl:string, model:string}|null
     */
    public static function resolveConfig(): ?array
    {
        $apiKey = trim((string) getenv('AI_API_KEY'));
        if ($apiKey === '' && isset($_ENV['AI_API_KEY'])) {
            $apiKey = trim((string) $_ENV['AI_API_KEY']);
        }
        if ($apiKey === '') {
            return null;
        }
        $rawBase = trim((string) (getenv('AI_BASE_URL') ?: ($_ENV['AI_BASE_URL'] ?? '')));
        $rawModel = trim((string) (getenv('AI_MODEL') ?: ($_ENV['AI_MODEL'] ?? '')));
        $providerEnv = strtolower(trim((string) (getenv('AI_PROVIDER') ?: ($_ENV['AI_PROVIDER'] ?? ''))));

        $isGemini = $providerEnv === 'gemini' || $providerEnv === 'google'
            || ($providerEnv === '' && (str_starts_with($apiKey, 'AIza') || str_starts_with($apiKey, 'AQ.')))
            || ($providerEnv === '' && $rawBase === '' && str_starts_with(strtolower($rawModel), 'gemini'));

        if ($isGemini) {
            $geminiBase = str_contains($rawBase, 'generativelanguage.googleapis.com') ? $rawBase : 'https://generativelanguage.googleapis.com/v1beta';
            $geminiModel = str_starts_with(strtolower($rawModel), 'gemini') ? $rawModel : 'gemini-2.5-flash';
            return [
                'provider' => 'gemini',
                'apiKey' => $apiKey,
                'baseUrl' => rtrim($geminiBase, '/'),
                'model' => $geminiModel,
            ];
        }

        return [
            'provider' => 'openai',
            'apiKey' => $apiKey,
            'baseUrl' => rtrim($rawBase !== '' ? $rawBase : 'https://api.openai.com/v1', '/'),
            'model' => $rawModel !== '' ? $rawModel : 'gpt-4o-mini',
        ];
    }

    public static function requestJson(array $config, string $system, string $user, float $temperature = 0.7, int $timeout = 120): ?string
    {
        if ($config['provider'] === 'gemini') {
            return self::callGemini($config, $system, $user, $temperature, $timeout);
        }
        return self::callOpenAi($config, $system, $user, $temperature, $timeout);
    }

    private static function callGemini(array $config, string $system, string $user, float $temperature, int $timeout): ?string
    {
        $url = $config['baseUrl'] . '/models/' . rawurlencode((string) $config['model']) . ':generateContent';
        $raw = HttpClient::postJson($url, [
            'x-goog-api-key' => $config['apiKey'],
        ], [
            'systemInstruction' => [
                'parts' => [['text' => $system]],
            ],
            'contents' => [[
                'role' => 'user',
                'parts' => [['text' => $user]],
            ]],
            'generationConfig' => [
                'temperature' => $temperature,
                'responseMimeType' => 'application/json',
            ],
        ], $timeout);
        if ($raw === null) {
            error_log('AiClient Gemini isteği yanıt vermedi.');
            return null;
        }
        $payload = json_decode($raw, true);
        if (!is_array($payload) || isset($payload['error'])) {
            error_log('AiClient Gemini hata yanıtı döndü.');
            return null;
        }
        $text = '';
        foreach (($payload['candidates'][0]['content']['parts'] ?? []) as $part) {
            if (is_array($part) && isset($part['text'])) {
                $text .= (string) $part['text'];
            }
        }
        return $text !== '' ? self::extractJson($text) : null;
    }

    private static function callOpenAi(array $config, string $system, string $user, float $temperature, int $timeout): ?string
    {
        $url = $config['baseUrl'] . '/chat/completions';
        $raw = HttpClient::postJson($url, [
            'Authorization' => 'Bearer ' . $config['apiKey'],
        ], [
            'model' => $config['model'],
            'temperature' => $temperature,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
        ], $timeout);
        if ($raw === null) {
            return null;
        }
        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            return null;
        }
        $text = $payload['choices'][0]['message']['content'] ?? null;
        return is_string($text) ? self::extractJson($text) : null;
    }

    private static function extractJson(string $raw): string
    {
        $text = trim($raw);
        $text = preg_replace('/^```(?:json)?\s*/i', '', $text) ?? $text;
        $text = preg_replace('/```\s*$/', '', $text) ?? $text;
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start !== false && $end !== false && $end >= $start) {
            $text = substr($text, $start, $end - $start + 1);
        }
        return trim($text);
    }
}
