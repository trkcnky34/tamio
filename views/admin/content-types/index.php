<?php
declare(strict_types=1);

use App\Models\ContentType;

/** @var list<array{slug:string, name:string, singular:string}> $types */
$types = $types ?? [];
?>
<div class="panel">
    <h2 class="panel-title">İçerik türleri</h2>
    <p class="hint">Özel içerik türleri (örn. kitap, etkinlik) için alan tanımlayın; liste sayfası <code>/tur/tur-adi</code>, detay sayfası içerik bağlantısıyla yayınlanır, arama, site haritası, API ve dışa aktarıma dahil edilir.</p>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Ad</th><th>Tekil</th><th>Adres</th><th>İşlemler</th></tr></thead>
            <tbody>
            <?php foreach ($types as $type): ?>
                <tr>
                    <td><?= e($type['name']) ?></td>
                    <td><?= e($type['singular']) ?></td>
                    <td><code>/tur/<?= e($type['slug']) ?></code></td>
                    <td class="table-actions">
                        <a class="table-action" href="<?= e(url('/admin/icerik-turleri/alanlar?tur=' . rawurlencode($type['slug']))) ?>">Alanlar</a>
                        <a class="table-action" href="<?= e(url('/admin/icerik-turleri/kayitlar?tur=' . rawurlencode($type['slug']))) ?>">Kayıtlar</a>
                        <form method="post" action="<?= e(url('/admin/icerik-turleri/sil')) ?>" data-confirm="Bu içerik türü silinsin mi?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="slug" value="<?= e($type['slug']) ?>">
                            <button type="submit" class="table-action danger">Sil</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($types === []): ?>
                <tr><td colspan="4" class="muted">Henüz özel içerik türü yok.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (count($types) < ContentType::MAX_TYPES): ?>
<div class="panel">
    <h2 class="panel-title">Yeni içerik türü</h2>
    <form method="post" action="<?= e(url('/admin/icerik-turleri/ekle')) ?>" class="form-stack">
        <?= csrf_field() ?>
        <div class="field-row">
            <div class="field">
                <label class="field-label" for="ct-name">Çoğul ad</label>
                <input id="ct-name" type="text" name="name" maxlength="80" required placeholder="Kitaplar">
            </div>
            <div class="field">
                <label class="field-label" for="ct-singular">Tekil ad</label>
                <input id="ct-singular" type="text" name="singular" maxlength="80" placeholder="Kitap">
            </div>
            <div class="field">
                <label class="field-label" for="ct-slug">Adres adı (slug, isteğe bağlı)</label>
                <input id="ct-slug" type="text" name="slug" maxlength="40" placeholder="kitap">
            </div>
        </div>
        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">Tür ekle</button>
        </div>
    </form>
</div>
<?php endif; ?>
