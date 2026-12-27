<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $template, array $data = [], string $layout = 'layouts/public'): void
    {
        $data['content'] = self::partial($template, $data);
        echo self::partial($layout, $data);
    }

    public static function partial(string $template, array $data = []): string
    {
        $file = ROOT_PATH . '/views/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException('Görünüm bulunamadı: ' . $template);
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }
}
