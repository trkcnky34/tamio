<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $template, array $data = [], string $layout = 'layouts/public'): void
    {
        // Ön yüz görünümlerinde etkin temanın functions.php dosyası yüklenir.
        if (str_starts_with($template, 'site/') || $layout === 'layouts/public') {
            Theme::loadFunctions();
        }
        $data['content'] = self::partial($template, $data);
        echo self::partial($layout, $data);
    }

    public static function partial(string $template, array $data = []): string
    {
        // Etkin klasör teması aynı adlı bir şablon sunuyorsa o kullanılır; yoksa çekirdek görünüm.
        // Not: Yerel değişken adı $viewFile olmalı; $file adı görünüm verisindeki $file değerini gölgeler.
        $viewFile = Theme::templatePath($template, $data);
        if ($viewFile === null) {
            $viewFile = ROOT_PATH . '/views/' . $template . '.php';
        }
        if (!is_file($viewFile)) {
            throw new \RuntimeException('Görünüm bulunamadı: ' . $template);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $viewFile;
        return (string) ob_get_clean();
    }
}
