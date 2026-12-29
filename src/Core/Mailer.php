<?php

declare(strict_types=1);

namespace App\Core;

/**
 * E-posta gönderimi: SMTP ayarları varsa SMTP, yoksa PHP mail().
 * Hatalar storage/mail-error.log dosyasına yazılır; şifre günlüğe yazılmaz.
 */
final class Mailer
{
    private const TIMEOUT = 10;

    public static function smtpConfigured(): bool
    {
        return trim(setting('smtp_host', '')) !== '';
    }

    /**
     * @param array{reply_to?: string} $options
     */
    public static function send(string $to, string $subject, string $body, array $options = []): bool
    {
        return self::deliver($to, $subject, $body, $options) === null;
    }

    /**
     * Panelden test e-postası gönderir.
     *
     * @return array{ok: bool, error: string}
     */
    public static function sendTest(string $to): array
    {
        $to = trim($to);
        if ($to === '' || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            return ['ok' => false, 'error' => 'Geçerli bir alıcı e-posta adresi girin.'];
        }
        $error = self::deliver($to, 'Tamio SMTP testi', "Bu, Tamio yönetim panelinden gönderilen bir test e-postasıdır.\n\nGönderim saati: " . date('c'), []);
        return ['ok' => $error === null, 'error' => $error ?? ''];
    }

    /**
     * @param array{reply_to?: string} $options
     * @return string|null Hata mesajı; başarılıysa null.
     */
    private static function deliver(string $to, string $subject, string $body, array $options): ?string
    {
        $to = self::headerValue($to);
        if ($to === '' || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            $error = 'Alıcı e-posta adresi geçersiz.';
            self::logError('validate', $error, $to);
            return $error;
        }
        $subject = self::headerValue($subject);
        $body = self::normalizeBody($body);
        $fromEmail = self::fromEmail();
        $fromName = self::headerValue(setting('smtp_from_name', setting('site_title', 'Tamio')));
        $replyTo = self::headerValue((string) ($options['reply_to'] ?? ''));

        if (self::smtpConfigured()) {
            try {
                self::smtpSend($to, $subject, $body, $fromEmail, $fromName);
                return null;
            } catch (\Throwable $e) {
                $message = self::cleanError($e->getMessage());
                self::logError('smtp', $message, $to);
                return $message;
            }
        }

        $headers = [
            'From: ' . self::formatAddress($fromEmail, $fromName),
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];
        if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL) !== false) {
            $headers[] = 'Reply-To: ' . $replyTo;
        }
        $subjectEncoded = self::encodeHeader($subject);
        $ok = @mail($to, $subjectEncoded, $body, implode("\r\n", $headers));
        if (!$ok) {
            $error = 'PHP mail() e-postayı gönderemedi. Sunucu posta ayarlarını veya SMTP ayarlarını kontrol edin.';
            self::logError('mail()', $error, $to);
            return $error;
        }
        return null;
    }

    private static function smtpSend(string $to, string $subject, string $body, string $fromEmail, string $fromName): void
    {
        $host = trim(setting('smtp_host', ''));
        if ($host === '' || preg_match('/^[A-Za-z0-9._-]+$/', $host) !== 1 && filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) === false) {
            throw new \RuntimeException('SMTP sunucu adı geçersiz.');
        }
        $port = (int) setting('smtp_port', '587');
        if ($port < 1 || $port > 65535) {
            throw new \RuntimeException('SMTP portu 1 ile 65535 arasında olmalıdır.');
        }
        $encryption = setting('smtp_encryption', 'tls');
        if (!in_array($encryption, ['tls', 'ssl', 'none'], true)) {
            $encryption = 'tls';
        }
        $user = trim(setting('smtp_user', ''));
        $password = setting('smtp_password', '');
        if (str_contains($user, "\r") || str_contains($user, "\n") || str_contains($password, "\0")) {
            throw new \RuntimeException('SMTP kullanıcı bilgisi geçersiz.');
        }

        $remoteHost = str_contains($host, ':') && !str_starts_with($host, '[') ? '[' . $host . ']' : $host;
        $transport = $encryption === 'ssl' ? 'ssl' : 'tcp';
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);
        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client(
            $transport . '://' . $remoteHost . ':' . $port,
            $errno,
            $errstr,
            self::TIMEOUT,
            STREAM_CLIENT_CONNECT,
            $context
        );
        if (!is_resource($socket)) {
            throw new \RuntimeException('SMTP sunucusuna bağlanılamadı: ' . trim($errstr !== '' ? $errstr : 'bağlantı hatası'));
        }
        stream_set_timeout($socket, self::TIMEOUT);
        try {
            self::expect($socket, [220], 'bağlantı');
            self::command($socket, "EHLO " . self::heloName(), [250], 'EHLO');
            if ($encryption === 'tls') {
                self::command($socket, 'STARTTLS', [220], 'STARTTLS');
                $crypto = STREAM_CRYPTO_METHOD_TLS_CLIENT;
                if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
                    $crypto |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
                }
                if (@stream_socket_enable_crypto($socket, true, $crypto) !== true) {
                    throw new \RuntimeException('SMTP TLS bağlantısı kurulamadı.');
                }
                self::command($socket, "EHLO " . self::heloName(), [250], 'EHLO (TLS)');
            }
            if ($user !== '') {
                self::command($socket, 'AUTH LOGIN', [334], 'AUTH LOGIN');
                self::command($socket, base64_encode($user), [334], 'AUTH kullanıcı');
                self::command($socket, base64_encode($password), [235], 'AUTH şifre');
            }
            self::command($socket, 'MAIL FROM:<' . $fromEmail . '>', [250], 'MAIL FROM');
            self::command($socket, 'RCPT TO:<' . $to . '>', [250, 251], 'RCPT TO');
            self::command($socket, 'DATA', [354], 'DATA');
            $data = self::buildData($fromEmail, $fromName, $to, $subject, $body);
            self::writeAll($socket, $data . "\r\n.\r\n");
            self::expect($socket, [250], 'DATA gönderimi');
            self::command($socket, 'QUIT', [221], 'QUIT');
        } finally {
            @fclose($socket);
        }
    }

    private static function buildData(string $fromEmail, string $fromName, string $to, string $subject, string $body): string
    {
        $headers = [
            'Date: ' . date('r'),
            'From: ' . self::formatAddress($fromEmail, $fromName),
            'To: <' . $to . '>',
            'Subject: ' . self::encodeHeader($subject),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . self::heloName() . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];
        $message = implode("\r\n", $headers) . "\r\n\r\n" . $body;
        $message = str_replace(["\r\n", "\r"], "\n", $message);
        $lines = explode("\n", $message);
        $lines = array_map(static function (string $line): string {
            return str_starts_with($line, '.') ? '.' . $line : $line;
        }, $lines);
        return implode("\r\n", $lines);
    }

    /**
     * @param resource $socket
     * @param list<int> $codes
     * @return string
     */
    private static function command($socket, string $command, array $codes, string $stage): string
    {
        self::writeAll($socket, $command . "\r\n");
        return self::expect($socket, $codes, $stage);
    }

    /**
     * @param resource $socket
     */
    private static function writeAll($socket, string $data): void
    {
        $written = 0;
        $length = strlen($data);
        while ($written < $length) {
            $result = @fwrite($socket, substr($data, $written));
            if ($result === false || $result === 0) {
                throw new \RuntimeException('SMTP bağlantısı kapandı.');
            }
            $written += $result;
        }
    }

    /**
     * @param resource $socket
     * @param list<int> $codes
     */
    private static function expect($socket, array $codes, string $stage): string
    {
        $response = '';
        $code = 0;
        for ($i = 0; $i < 100; $i++) {
            $line = fgets($socket, 2048);
            if ($line === false) {
                throw new \RuntimeException($stage . ': SMTP yanıtı okunamadı.');
            }
            $line = rtrim($line, "\r\n");
            $response .= ($response !== '' ? ' ' : '') . $line;
            if (preg_match('/^(\d{3})(?: |$)/', $line, $m) === 1) {
                $code = (int) $m[1];
                if (strlen($line) === 3 || $line[3] !== '-') {
                    break;
                }
            }
        }
        if (!in_array($code, $codes, true)) {
            $text = self::cleanError($response);
            throw new \RuntimeException($stage . ' başarısız: ' . ($text !== '' ? mb_substr($text, 0, 240, 'UTF-8') : 'yanıt yok'));
        }
        return $response;
    }

    private static function heloName(): string
    {
        $host = (string) parse_url((string) config('base_url', ''), PHP_URL_HOST);
        if ($host === '' || preg_match('/^[A-Za-z0-9.-]+$/', $host) !== 1) {
            $host = 'localhost';
        }
        return $host;
    }

    private static function fromEmail(): string
    {
        $candidates = [trim(setting('smtp_from_email', '')), trim(setting('contact_email', ''))];
        foreach ($candidates as $candidate) {
            if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_EMAIL) !== false && !self::hasHeaderBreak($candidate)) {
                return $candidate;
            }
        }
        return 'noreply@' . self::heloName();
    }

    private static function formatAddress(string $email, string $name): string
    {
        if ($name === '') {
            return '<' . $email . '>';
        }
        return '"' . addcslashes($name, '"\\') . '" <' . $email . '>';
    }

    private static function encodeHeader(string $value): string
    {
        $value = self::headerValue($value);
        if (preg_match('/[^\x20-\x7E]/', $value) === 1) {
            return '=?UTF-8?B?' . base64_encode($value) . '?=';
        }
        return $value;
    }

    private static function headerValue(string $value): string
    {
        return trim((string) preg_replace('/[\r\n\0]+/', ' ', $value));
    }

    private static function hasHeaderBreak(string $value): bool
    {
        return preg_match('/[\r\n\0]/', $value) === 1;
    }

    private static function normalizeBody(string $body): string
    {
        $body = str_replace(["\r\n", "\r"], "\n", $body);
        return str_replace("\n", "\r\n", $body);
    }

    private static function cleanError(string $message): string
    {
        $message = str_replace(["\r", "\n", "\0"], ' ', $message);
        return trim((string) preg_replace('/\s+/', ' ', $message));
    }

    private static function logError(string $stage, string $error, string $to = ''): void
    {
        $line = '[' . date('c') . '] stage=' . $stage . ' to=' . $to . ' error=' . self::cleanError($error) . "\n";
        $path = self::logPath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($path, $line, FILE_APPEND | LOCK_EX);
    }

    public static function logPath(): string
    {
        $dir = getenv('TAMIO_STORAGE_DIR');
        if (!is_string($dir) || $dir === '') {
            $dir = dirname((string) config('db_path', ROOT_PATH . '/storage/database.sqlite'));
        }
        return rtrim($dir, '/\\') . '/mail-error.log';
    }

    /**
     * Panelde gösterilecek son e-posta hataları.
     *
     * @return list<string>
     */
    public static function recentErrors(int $limit = 5): array
    {
        $path = self::logPath();
        if (!is_file($path)) {
            return [];
        }
        $size = (int) @filesize($path);
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return [];
        }
        if ($size > 65536) {
            fseek($handle, -65536, SEEK_END);
        }
        $content = (string) stream_get_contents($handle);
        fclose($handle);
        $lines = array_values(array_filter(explode("\n", $content), static fn (string $line): bool => trim($line) !== ''));
        $lines = array_slice($lines, -max(1, $limit));
        return array_map(static fn (string $line): string => mb_substr(trim($line), 0, 400, 'UTF-8'), $lines);
    }
}
