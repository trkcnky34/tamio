<?php

declare(strict_types=1);

use App\Core\Plugin;

Plugin::addAction('footer', static function (): void {
    echo '<p style="text-align:center;opacity:.7;font-size:12px;">Merhaba eklentisi etkin.</p>';
});