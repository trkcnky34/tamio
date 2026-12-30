<?php

declare(strict_types=1);

namespace App\Core;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Oturum, güvenlik başlıkları ve içerik temizleme.
 */
final class Security
{
    private static string $nonce = '';

    /** İzinli etiket ve öznitelik listesini dışarıya (örn. editör önizlemesi) açar. */
    public static function allowedTags(): array
    {
        return self::ALLOWED_TAGS;
    }

    /** Editör bloklarında izin verilen sınıfları dışarıya açar. */
    public static function allowedClasses(): array
    {
        return self::ALLOWED_CLASSES;
    }

    /** İzin verilen gömme alan adlarını dışarıya açar. */
    public static function allowedEmbedHosts(): array
    {
        return self::ALLOWED_EMBED_HOSTS;
    }

    public static function isAllowedEmbedHost(string $host): bool
    {
        return in_array(strtolower(trim($host)), self::ALLOWED_EMBED_HOSTS, true);
    }

    /** İzin verilen iframe izinlerini dışarıya açar. */
    public static function allowedIframePermissions(): array
    {
        return self::ALLOWED_IFRAME_PERMISSIONS;
    }

    public static function isSafeIframeAllow(string $value): bool
    {
        $value = trim($value);
        if ($value === '') {
            return true;
        }
        foreach (preg_split('/[\s;]+/', $value) ?: [] as $token) {
            if ($token === '') {
                continue;
            }
            $feature = $token;
            if (str_contains($feature, '(')) {
                $feature = trim((string) strstr($feature, '(', true));
            }
            if (!in_array(strtolower($feature), self::ALLOWED_IFRAME_PERMISSIONS, true)) {
                return false;
            }
        }
        return true;
    }

    /** İzin verilen içerik etiketleri ve öznitelikleri. */
    private const ALLOWED_TAGS = [
        'p' => ['class'], 'div' => ['class'], 'br' => [], 'hr' => [],
        'h2' => [], 'h3' => [], 'h4' => [],
        'ul' => [], 'ol' => [], 'li' => [],
        'blockquote' => [], 'pre' => [], 'code' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [],
        'a' => ['href', 'title', 'class'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'iframe' => ['src', 'title', 'width', 'height', 'loading', 'allow', 'allowfullscreen', 'frameborder'],
        'figure' => ['class'], 'figcaption' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [],
        'th' => [], 'td' => [], 'sup' => [], 'sub' => [],
    ];

    /** Editör bloklarında izin verilen sınıf adları (etiket => sınıflar). */
    private const ALLOWED_CLASSES = [
        'div' => ['gallery', 'info-box', 'columns', 'column'],
        'figure' => ['gallery-item'],
        'p' => ['button-block'],
        'a' => ['button'],
    ];

    /** İzin verilen video/sosyal medya gömme alan adları. */
    private const ALLOWED_EMBED_HOSTS = [
        'www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com',
        'player.vimeo.com', 'vimeo.com',
        'www.dailymotion.com',
        'platform.twitter.com', 'twitter.com',
        'www.instagram.com',
    ];

    /** iframe allow özniteliğinde izin verilen sabit izinler. */
    private const ALLOWED_IFRAME_PERMISSIONS = [
        'fullscreen', 'picture-in-picture', 'accelerometer', 'gyroscope',
        'autoplay', 'clipboard-write', 'encrypted-media', 'web-share',
    ];

    /** İçeriğiyle birlikte tamamen kaldırılacak etiketler. */
    private const DROP_TAGS = [
        'script', 'style', 'object', 'embed', 'form', 'input',
        'button', 'textarea', 'select', 'link', 'meta', 'base', 'svg', 'math',
        'template', 'noscript',
    ];

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $trustProxy = getenv('TRUST_PROXY') === '1' || (($_ENV['TRUST_PROXY'] ?? '') === '1');
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ($trustProxy && (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'));
        session_name('tamio_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => base_path() === '' ? '/' : base_path(),
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => $isHttps,
        ]);
        session_start();
        if (PHP_SAPI !== 'cli' && !empty($_SESSION['user_id'])) {
            $timeout = 1800;
            $last = (int) ($_SESSION['_last_activity'] ?? 0);
            if ($last > 0 && (time() - $last) > $timeout) {
                $_SESSION = [];
                if (ini_get('session.use_cookies')) {
                    $params = session_get_cookie_params();
                    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
                }
                session_destroy();
                session_start();
                return;
            }
            $_SESSION['_last_activity'] = time();
        }
    }

    public static function nonce(): string
    {
        if (self::$nonce === '') {
            self::$nonce = base64_encode(random_bytes(16));
        }
        return self::$nonce;
    }

    public static function sendHeaders(): void
    {
        $nonce = self::nonce();
        $frameSrcHosts = implode(' ', array_map(
            static fn (string $host): string => 'https://' . $host,
            self::ALLOWED_EMBED_HOSTS
        ));
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header(
            "Content-Security-Policy: default-src 'self'; "
            . "script-src 'self' 'nonce-{$nonce}' https://pagead2.googlesyndication.com https://*.googlesyndication.com https://*.doubleclick.net https://adservice.google.com; "
            . "style-src 'self' 'unsafe-inline'; "
            . "img-src 'self' data: https:; "
            . "font-src 'self' data:; "
            . "connect-src 'self' https://*.googlesyndication.com https://*.doubleclick.net https://pagead2.googlesyndication.com; "
            . "frame-src https://googleads.g.doubleclick.net https://*.googlesyndication.com https://*.doubleclick.net {$frameSrcHosts}; "
            . "base-uri 'self'; form-action 'self'; object-src 'none'; frame-ancestors 'self'"
        );
    }

    /**
     * Yönetici içeriğindeki HTML'i beyaz listeye göre temizler.
     */
    public static function sanitizeHtml(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }
        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><div id="__root">'
            . $html . '</div></body></html>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('__root');
        if (!$root instanceof DOMElement) {
            return '';
        }
        self::cleanNode($root);

        $output = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $output .= $doc->saveHTML($child);
        }
        return trim($output);
    }

    private static function cleanNode(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if (!($child instanceof DOMElement)) {
                // Yorumları kaldır, metin düğümlerini koru.
                if ($child->nodeType === XML_COMMENT_NODE) {
                    $node->removeChild($child);
                }
                continue;
            }
            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_TAGS, true)) {
                $node->removeChild($child);
                continue;
            }

            self::cleanNode($child);

            if (!array_key_exists($tag, self::ALLOWED_TAGS)) {
                // Bilinmeyen etiketi kaldır, içeriğini koru.
                while ($child->firstChild !== null) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            $allowedAttrs = self::ALLOWED_TAGS[$tag];
            $attrs = [];
            foreach (iterator_to_array($child->attributes) as $attr) {
                $attrs[] = $attr->name;
            }
            foreach ($attrs as $attrName) {
                $name = strtolower($attrName);
                $value = $child->getAttribute($attrName);
                if (!in_array($name, $allowedAttrs, true) || !self::isSafeAttribute($tag, $name, $value)) {
                    $child->removeAttribute($attrName);
                }
            }

            if ($tag === 'a') {
                $child->setAttribute('rel', 'noopener noreferrer');
            }
            if ($tag === 'img') {
                $child->setAttribute('loading', 'lazy');
                if (!$child->hasAttribute('alt')) {
                    $child->setAttribute('alt', '');
                }
            }
        }
    }

    private static function isSafeAttribute(string $tag, string $name, string $value): bool
    {
        $value = trim($value);
        if ($tag === 'iframe' && $name === 'src') {
            $parts = parse_url($value);
            if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
                return false;
            }
            $host = strtolower((string) ($parts['host'] ?? ''));
            if ($host === '' || !in_array($host, self::ALLOWED_EMBED_HOSTS, true)) {
                return false;
            }
            return self::isSafeUrl($value, ['https'], false);
        }
        if ($name === 'href') {
            return self::isSafeUrl($value, ['http', 'https', 'mailto', 'tel'], true);
        }
        if ($name === 'src') {
            return self::isSafeUrl($value, ['http', 'https'], true);
        }
        if ($name === 'width' || $name === 'height') {
            return $value === '' || ctype_digit($value);
        }
        if ($tag === 'iframe' && $name === 'allow') {
            return self::isSafeIframeAllow($value);
        }
        if ($tag === 'iframe' && in_array($name, ['title', 'allowfullscreen', 'frameborder', 'loading'], true)) {
            return true;
        }
        if ($name === 'class') {
            $allowed = self::ALLOWED_CLASSES[$tag] ?? [];
            if ($allowed === []) {
                return false;
            }
            foreach (preg_split('/\s+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $class) {
                if (!in_array($class, $allowed, true)) {
                    return false;
                }
            }
            return true;
        }
        if (in_array($name, ['alt', 'title'], true)) {
            return true;
        }
        if ($name === 'loading') {
            return in_array($value, ['lazy', 'eager'], true);
        }
        return false;
    }

    /**
     * Göreli yollar veya izin verilen şemalar dışındaki adresleri reddeder.
     *
     * @param list<string> $schemes
     */
    public static function isSafeUrl(string $url, array $schemes = ['http', 'https'], bool $allowRelative = false): bool
    {
        $url = trim($url);
        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url) || str_contains($url, '\\')) {
            return false;
        }
        if ($allowRelative && (str_starts_with($url, '/') || str_starts_with($url, '#') || str_starts_with($url, '?'))) {
            return !str_starts_with($url, '//');
        }
        $parts = parse_url($url);
        if ($parts === false || empty($parts['scheme']) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }
        return in_array(strtolower($parts['scheme']), $schemes, true);
    }

    /**
     * Sunucu tarafından yapılacak HTTP istekleri için SSRF koruması.
     * Yerel geliştirme ortamı (APP_ENV=local) dışında özel/ağ içi IP'leri reddeder.
     *
     * @param list<string> $schemes
     */
    public static function isSafeExternalUrl(string $url, array $schemes = ['http', 'https']): bool
    {
        if (!self::isSafeUrl($url, $schemes)) {
            return false;
        }
        if (config('env') === 'local' || getenv('TAMIO_ALLOW_PRIVATE_URLS') === '1') {
            return true;
        }
        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['host'])) {
            return false;
        }
        $host = strtolower((string) $parts['host']);
        if (str_starts_with($host, '[') && str_ends_with($host, ']')) {
            $host = substr($host, 1, -1);
        }
        $flag = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var($host, FILTER_VALIDATE_IP, $flag) !== false;
        }
        $ips = gethostbynamel($host);
        if ($ips === false || $ips === []) {
            return false;
        }
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, $flag) === false) {
                return false;
            }
        }
        $aaaa = @dns_get_record($host, DNS_AAAA);
        if (is_array($aaaa)) {
            foreach ($aaaa as $record) {
                $ip = (string) ($record['ipv6'] ?? '');
                if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP, $flag) === false) {
                    return false;
                }
            }
        }
        return true;
    }
}
