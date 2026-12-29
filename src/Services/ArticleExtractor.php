<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpClient;

final class ArticleExtractor
{
    /** Fetch and extract readable text from an article URL. */
    public static function fetch(string $url): string
    {
        $html = HttpClient::get($url, 30);
        if ($html === null || trim($html) === '') {
            return '';
        }

        // Prefer a Markdown version when the page offers one.
        $markdownUrl = self::findMarkdownUrl($html, $url);
        if ($markdownUrl !== null) {
            $markdown = HttpClient::get($markdownUrl, 30);
            if (is_string($markdown) && trim($markdown) !== '') {
                return self::normalize($markdown);
            }
        }

        // Try the common direct Markdown URL pattern.
        $directMarkdown = self::directMarkdownUrl($url);
        if ($directMarkdown !== null) {
            $markdown = HttpClient::get($directMarkdown, 30);
            if (is_string($markdown) && trim($markdown) !== '' && preg_match('/^\s*(?:<!doctype|<html\b)/i', $markdown) !== 1) {
                return self::normalize($markdown);
            }
        }

        return self::extract($html);
    }

    private static function findMarkdownUrl(string $html, string $baseUrl): ?string
    {
        $previous = libxml_use_internal_errors(true);
        $doc = new \DOMDocument();
        @$doc->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new \DOMXPath($doc);
        $nodes = $xpath->query('//link[@rel="alternate" and contains(@type, "markdown")]/@href');
        if ($nodes !== false && $nodes->length > 0) {
            $href = trim((string) $nodes->item(0)->nodeValue);
            if ($href !== '') {
                return self::resolveUrl($href, $baseUrl);
            }
        }
        return null;
    }

    private static function directMarkdownUrl(string $url): ?string
    {
        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['host'])) {
            return null;
        }
        $path = (string) ($parts['path'] ?? '/');
        if ($path === '' || str_ends_with($path, '.md')) {
            return null;
        }
        $scheme = (string) ($parts['scheme'] ?? 'https');
        $host = (string) $parts['host'];
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        return $scheme . '://' . $host . $port . rtrim($path, '/') . '.md';
    }

    private static function resolveUrl(string $href, string $baseUrl): string
    {
        if (preg_match('#^https?://#i', $href) === 1) {
            return $href;
        }
        $parts = parse_url($baseUrl);
        if (!is_array($parts) || empty($parts['host'])) {
            return $href;
        }
        $scheme = (string) ($parts['scheme'] ?? 'https');
        $host = (string) $parts['host'];
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        if (str_starts_with($href, '/')) {
            return $scheme . '://' . $host . $port . $href;
        }
        $dir = rtrim(dirname((string) ($parts['path'] ?? '/')), '/');
        return $scheme . '://' . $host . $port . $dir . '/' . $href;
    }

    public static function extract(string $html): string
    {
        $previous = libxml_use_internal_errors(true);
        $doc = new \DOMDocument();
        @$doc->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        // Remove non-content elements.
        foreach (['script', 'style', 'nav', 'header', 'footer', 'aside', 'form'] as $tag) {
            $nodes = [];
            foreach ($doc->getElementsByTagName($tag) as $node) {
                $nodes[] = $node;
            }
            foreach ($nodes as $node) {
                if ($node->parentNode !== null) {
                    $node->parentNode->removeChild($node);
                }
            }
        }

        $xpath = new \DOMXPath($doc);
        $selectors = [
            '//*[contains(concat(" ", normalize-space(@class), " "), " prose ")]',
            '//article',
            '//main',
            '//*[@role="main"]',
            '//*[contains(concat(" ", normalize-space(@class), " "), " entry-content ")]',
            '//*[contains(concat(" ", normalize-space(@class), " "), " post-content ")]',
            '//*[contains(concat(" ", normalize-space(@class), " "), " article-content ")]',
            '//*[contains(concat(" ", normalize-space(@class), " "), " content ")]',
        ];

        foreach ($selectors as $selector) {
            $nodes = $xpath->query($selector);
            if ($nodes === false || $nodes->length === 0) {
                continue;
            }
            $text = self::nodeText($nodes->item(0));
            if (mb_strlen($text, 'UTF-8') >= 200) {
                return self::normalize($text);
            }
        }

        $paragraphs = [];
        foreach ($xpath->query('//p') as $paragraph) {
            $text = self::nodeText($paragraph);
            if ($text !== '') {
                $paragraphs[] = $text;
            }
        }
        $text = implode("\n\n", $paragraphs);
        if (mb_strlen($text, 'UTF-8') < 200) {
            $body = $doc->getElementsByTagName('body')->item(0);
            $text = $body !== null ? $body->textContent : $doc->textContent;
        }

        return self::normalize($text);
    }

    private static function nodeText(?\DOMNode $node): string
    {
        if ($node === null) {
            return '';
        }
        return trim((string) $node->textContent);
    }

    private static function normalize(string $text): string
    {
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        $text = trim($text);
        if (mb_strlen($text, 'UTF-8') > 12000) {
            $text = rtrim(mb_substr($text, 0, 12000, 'UTF-8')) . '…';
        }
        return $text;
    }
}
