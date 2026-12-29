<?php

declare(strict_types=1);

/**
 * Testler için yerel sahte SMTP sunucusu.
 * Kullanım: php tests/fake-smtp.php <port-dosyası> <mesaj-dosyası>
 * Tek bağlantı kabul eder, AUTH LOGIN akışını destekler ve gelen iletiyi yazar.
 */

$portFile = $argv[1] ?? '';
$messageFile = $argv[2] ?? '';
if ($portFile === '' || $messageFile === '') {
    fwrite(STDERR, "Kullanım: php fake-smtp.php <port-dosyası> <mesaj-dosyası>\n");
    exit(1);
}

$server = @stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
if (!is_resource($server)) {
    fwrite(STDERR, "Sunucu açılamadı: {$errstr}\n");
    exit(1);
}
$name = (string) stream_socket_get_name($server, false);
$parts = explode(':', $name);
$port = (int) end($parts);
file_put_contents($portFile, (string) $port);

$client = @stream_socket_accept($server, 15);
if (!is_resource($client)) {
    fclose($server);
    exit(0);
}
stream_set_timeout($client, 5);

$send = static function (string $line) use ($client): void {
    fwrite($client, $line . "\r\n");
};
$read = static function () use ($client): ?string {
    $line = fgets($client, 4096);
    return $line === false ? null : rtrim($line, "\r\n");
};

$send('220 fake-smtp.local ESMTP test');
$authStep = 0;
$inData = false;
$data = '';
while (true) {
    $line = $inData ? $read() : $read();
    if ($line === null) {
        break;
    }
    if ($inData) {
        if ($line === '.') {
            $inData = false;
            file_put_contents($messageFile, $data);
            $send('250 2.0.0 queued as test');
            continue;
        }
        $data .= ($line !== '' && $line[0] === '.' ? substr($line, 1) : $line) . "\r\n";
        continue;
    }
    if ($authStep === 1) {
        $authStep = 2;
        $send('334 UGFzc3dvcmQ6');
        continue;
    }
    if ($authStep === 2) {
        $authStep = 0;
        $send('235 2.7.0 authenticated');
        continue;
    }
    $upper = strtoupper($line);
    if (str_starts_with($upper, 'EHLO') || str_starts_with($upper, 'HELO')) {
        $send('250-fake-smtp.local');
        $send('250-AUTH LOGIN');
        $send('250 OK');
    } elseif ($upper === 'AUTH LOGIN') {
        $authStep = 1;
        $send('334 VXNlcm5hbWU6');
    } elseif (str_starts_with($upper, 'MAIL FROM:')) {
        $send('250 2.1.0 ok');
    } elseif (str_starts_with($upper, 'RCPT TO:')) {
        $send('250 2.1.5 ok');
    } elseif ($upper === 'DATA') {
        $inData = true;
        $data = '';
        $send('354 end with CRLF.CRLF');
    } elseif ($upper === 'QUIT') {
        $send('221 2.0.0 bye');
        break;
    } elseif ($upper === 'RSET') {
        $send('250 2.0.0 ok');
    } else {
        $send('500 5.5.1 unknown command');
    }
}
fclose($client);
fclose($server);
