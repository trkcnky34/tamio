<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpClient;

final class RssFetcher
{
    /**
     * @return list<array{title:string, link:string, description:string, pubDate:?string}>
     */
    public static function fetch(string $url): array
    {
        if (!preg_match('#^https?://#i', $url)) {
            return [];
        }
        $xmlString = HttpClient::get($url, 30);
        if ($xmlString === null || trim($xmlString) === '') {
            return [];
        }
        return self::parse($xmlString);
    }

    /** @return list<array{title:string, link:string, description:string, pubDate:?string}> */
    public static function parse(string $xmlString): array
    {
        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlString, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if ($xml === false) {
            return [];
        }

        $items = [];
        if (isset($xml->channel->item)) {
            foreach ($xml->channel->item as $item) {
                $items[] = [
                    'title' => trim((string) $item->title),
                    'link' => trim((string) $item->link),
                    'description' => trim((string) $item->description),
                    'pubDate' => isset($item->pubDate) ? trim((string) $item->pubDate) : null,
                ];
            }
        } elseif (isset($xml->entry)) {
            foreach ($xml->entry as $entry) {
                $link = '';
                $firstHref = '';
                foreach ($entry->link as $l) {
                    $attrs = $l->attributes();
                    $href = (string) ($attrs['href'] ?? '');
                    $rel = (string) ($attrs['rel'] ?? 'alternate');
                    if ($firstHref === '' && $href !== '') {
                        $firstHref = $href;
                    }
                    if ($href !== '' && ($rel === 'alternate' || $rel === '')) {
                        $link = $href;
                        break;
                    }
                }
                if ($link === '' && $firstHref !== '') {
                    $link = $firstHref;
                }
                $items[] = [
                    'title' => trim((string) $entry->title),
                    'link' => trim($link),
                    'description' => trim((string) ($entry->summary ?? $entry->content ?? '')),
                    'pubDate' => isset($entry->published) ? trim((string) $entry->published) : (isset($entry->updated) ? trim((string) $entry->updated) : null),
                ];
            }
        }
        return $items;
    }
}
