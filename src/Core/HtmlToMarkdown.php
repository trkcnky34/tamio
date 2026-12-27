<?php

declare(strict_types=1);

namespace App\Core;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * İçeriği LLM'lerin kolay okuyacağı sade Markdown'a çevirir.
 */
final class HtmlToMarkdown
{
    public static function convert(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }
        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><div id="__md">'
            . $html . '</div></body></html>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('__md');
        if (!$root instanceof DOMElement) {
            return '';
        }
        $markdown = self::children($root);
        $markdown = preg_replace("/[ \t]+\n/u", "\n", $markdown) ?? $markdown;
        $markdown = preg_replace("/\n{3,}/u", "\n\n", $markdown) ?? $markdown;
        return trim($markdown);
    }

    private static function children(DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            $out .= self::node($child);
        }
        return $out;
    }

    private static function node(DOMNode $node): string
    {
        if ($node instanceof \DOMText) {
            return preg_replace('/\s+/u', ' ', $node->nodeValue ?? '') ?? '';
        }
        if (!($node instanceof DOMElement)) {
            return '';
        }
        $tag = strtolower($node->tagName);

        return match ($tag) {
            'h1' => "\n# " . trim(self::children($node)) . "\n\n",
            'h2' => "\n## " . trim(self::children($node)) . "\n\n",
            'h3' => "\n### " . trim(self::children($node)) . "\n\n",
            'h4', 'h5', 'h6' => "\n#### " . trim(self::children($node)) . "\n\n",
            'p' => "\n" . trim(self::children($node)) . "\n\n",
            'strong', 'b' => '**' . trim(self::children($node)) . '**',
            'em', 'i' => '*' . trim(self::children($node)) . '*',
            'code' => '`' . trim($node->textContent) . '`',
            'pre' => "\n```\n" . trim($node->textContent) . "\n```\n\n",
            'blockquote' => self::blockquote($node),
            'ul' => self::list($node, false),
            'ol' => self::list($node, true),
            'a' => self::link($node),
            'img' => self::image($node),
            'br' => "  \n",
            'hr' => "\n---\n\n",
            'figure' => self::figure($node),
            'table' => self::table($node),
            default => self::children($node),
        };
    }

    private static function blockquote(DOMElement $node): string
    {
        $text = trim(self::children($node));
        $lines = explode("\n", $text);
        $prefixed = array_map(static fn (string $line): string => '> ' . $line, $lines);
        return "\n" . implode("\n", $prefixed) . "\n\n";
    }

    private static function list(DOMElement $node, bool $ordered): string
    {
        $out = "\n";
        $index = 1;
        foreach ($node->childNodes as $child) {
            if (!($child instanceof DOMElement) || strtolower($child->tagName) !== 'li') {
                continue;
            }
            $prefix = $ordered ? ($index . '. ') : '- ';
            $out .= $prefix . trim(self::children($child)) . "\n";
            $index++;
        }
        return $out . "\n";
    }

    private static function link(DOMElement $node): string
    {
        $text = trim(self::children($node));
        $href = trim($node->getAttribute('href'));
        if ($href === '') {
            return $text;
        }
        return '[' . ($text !== '' ? $text : $href) . '](' . $href . ')';
    }

    private static function image(DOMElement $node): string
    {
        $src = trim($node->getAttribute('src'));
        if ($src === '') {
            return '';
        }
        return '![' . trim($node->getAttribute('alt')) . '](' . $src . ')';
    }

    private static function figure(DOMElement $node): string
    {
        $out = "\n";
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement && strtolower($child->tagName) === 'figcaption') {
                $out .= "\n*" . trim(self::children($child)) . "*\n";
            } else {
                $out .= trim(self::node($child));
            }
        }
        return $out . "\n\n";
    }

    private static function table(DOMElement $node): string
    {
        $out = "\n";
        foreach ($node->getElementsByTagName('tr') as $tr) {
            $cells = [];
            foreach ($tr->childNodes as $cell) {
                if ($cell instanceof DOMElement && in_array(strtolower($cell->tagName), ['th', 'td'], true)) {
                    $cells[] = trim(self::children($cell));
                }
            }
            if ($cells !== []) {
                $out .= '| ' . implode(' | ', $cells) . " |\n";
            }
        }
        return $out . "\n";
    }
}
