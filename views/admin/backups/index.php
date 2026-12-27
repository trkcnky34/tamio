<?php declare(strict_types=1); /** @var list<array{file:string,size:int,modified:int,valid:bool}> $backups */ ?>
<div class="panel">
    <h2 class="panel-title">Yedek oluştur</h2>
    <p class="hint">Yedek SQLite online backup ile alınır ve bütünlük kontrolünden geçirilir. Geri yüklemeden hemen önce mevcut veritabanı ayrıca yedeklenir.</p>
    <form method="post" action="<?= e(url('/admin/yedekler/olustur')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-primary">Şimdi yedekle</button>
    </form>
</div>
<div class="panel">
    <h2 class="panel-title">Kayıtlı yedekler</h2>
    <?php if ($backups === []): ?>
        <p class="muted">Henüz yedek yok.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Dosya</th><th>Tarih</th><th>Boyut</th><th>Kontrol</th><th>İşlem</th></tr></thead>
                <tbody>
                <?php foreach ($backups as $backup): ?>
                    <tr>
                        <td><?= e($backup['file']) ?></td>
                        <td><?= e(date('Y-m-d H:i:s', $backup['modified'])) ?></td>
                        <td><?= e(number_format($backup['size'] / 1024, 1)) ?> KB</td>
                        <td><?= $backup['valid'] ? 'Geçerli' : 'Hatalı' ?></td>
                        <td>
                            <?php if ($backup['valid']): ?>
                                <a class="btn btn-sm" href="<?= e(url('/admin/yedekler/indir?file=' . rawurlencode($backup['file']))) ?>">İndir</a>
                                <form method="post" action="<?= e(url('/admin/yedekler/geri-yukle')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="file" value="<?= e($backup['file']) ?>">
                                    <label><input type="checkbox" name="confirm" value="1" required> Mevcut veritabanını bu yedekle değiştirmeyi onaylıyorum.</label>
                                    <button type="submit" class="btn btn-danger btn-sm">Geri yükle</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
