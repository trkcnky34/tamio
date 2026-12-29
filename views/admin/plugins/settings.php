<?php
declare(strict_types=1);
?>
<div class="panel">
    <h2 class="panel-title">Eklenti ayarları</h2>
    <p class="hint">Etkin eklentilerin ayar formları burada gösterilir. Her eklenti <code>plugin_settings</code> ve <code>plugin_settings_save</code> kancalarını kullanır.</p>
    <div class="plugin-settings">
        <?php App\Core\Plugin::doAction('plugin_settings'); ?>
    </div>
</div>
