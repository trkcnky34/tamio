<?php

declare(strict_types=1);

use App\Core\Plugin;

/*
 * Örnek Tamio eklentisi: footer, head, ayar sayfası ve panel menüsü kancalarını gösterir.
 * Ayarı yönetim panelindeki Eklenti ayarları sayfasından değiştirebilirsiniz.
 */

Plugin::addAction('head', static function (): void {
    echo '<meta name="hello-plugin" content="tamio">' . "\n";
});

Plugin::addAction('footer', static function (): void {
    $note = trim(setting('hello_note', 'Merhaba eklentisi etkin.'));
    if ($note === '') {
        return;
    }
    echo '<p style="text-align:center;opacity:.7;font-size:12px;">' . e($note) . '</p>';
});

Plugin::addFilter('admin_menu', static function (array $menu): array {
    $menu[] = ['title' => 'Merhaba ayarları', 'path' => '/admin/eklentiler/ayarlar', 'icon' => '☺'];
    return $menu;
});

Plugin::addAction('plugin_settings', static function (): void {
    $note = (string) setting('hello_note', 'Merhaba eklentisi etkin.');
    echo '<form method="post" action="' . e(url('/admin/eklentiler/ayarlar')) . '" class="form-stack">';
    echo csrf_field();
    echo '<div class="field"><label class="field-label" for="hello-note">Alt not metni</label>';
    echo '<input id="hello-note" type="text" name="hello_note" maxlength="200" value="' . e($note) . '"></div>';
    echo '<div class="form-buttons"><button type="submit" class="btn btn-primary">Kaydet</button></div>';
    echo '</form>';
});

Plugin::addAction('plugin_settings_save', static function (array $input): void {
    if (array_key_exists('hello_note', $input)) {
        $note = trim((string) $input['hello_note']);
        \App\Core\Settings::set('hello_note', mb_substr($note, 0, 200, 'UTF-8'));
    }
});
