<?php
declare(strict_types=1);

/** @var list<array{slug:string,name:string,version:string,description:string,active:bool}> $plugins */
?>
<?php $plugins = $plugins ?? []; ?>
<div class="panel">
    <h2 class="panel-title">Eklentiler</h2>
    <p class="hint">Tamio eklentileri <code>plugins/</code> klasöründen yüklenir. WordPress eklentileri doğrudan çalışmaz; Tamio için yazılmış eklentiler gerekir.</p>
    <?php if ($plugins === []): ?>
        <p class="muted">Henüz eklenti yok. <code>plugins/</code> klasörüne eklenti ekleyin.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>Eklenti</th>
                <th>Sürüm</th>
                <th>Açıklama</th>
                <th>Durum</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($plugins as $plugin): ?>
                <tr>
                    <td><strong><?= e($plugin['name']) ?></strong><br><small class="slug"><?= e($plugin['slug']) ?></small></td>
                    <td><?= e($plugin['version']) ?></td>
                    <td><?= e($plugin['description']) ?></td>
                    <td><?= $plugin['active'] ? '<span class="status status-published">Etkin</span>' : '<span class="status status-draft">Pasif</span>' ?></td>
                    <td>
                        <form method="post" action="<?= e(url($plugin['active'] ? '/admin/eklentiler/devre-disi' : '/admin/eklentiler/etkinlestir')) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="slug" value="<?= e($plugin['slug']) ?>">
                            <button type="submit" class="table-action"><?= $plugin['active'] ? 'Devre dışı bırak' : 'Etkinleştir' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>