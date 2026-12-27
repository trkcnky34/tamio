<?php

declare(strict_types=1);

/** @var list<array<string, mixed>> $slots */
/** @var string $publisher */
/** @var bool $placeholder */
/** @var string $adsTxtExtra */
?>
<?php $slots = $slots ?? []; ?>
<form method="post" action="<?= e(url('/admin/reklamlar')) ?>">
    <?= csrf_field() ?>

    <div class="panel">
        <h2 class="panel-title">AdSense bağlantısı</h2>
        <label class="field-label" for="adsense_publisher">Yayıncı kimliği (yayıncı kodu)</label>
        <input id="adsense_publisher" type="text" name="adsense_publisher" value="<?= e($publisher) ?>" placeholder="ca-pub-1234567890123456" maxlength="30">
        <p class="hint">AdSense hesabınızdaki “Hesap bilgileri” bölümünde bulunur. Boş bırakılırsa reklamlar gösterilmez.</p>

        <label class="check-row">
            <input type="checkbox" name="ads_placeholder" value="1"<?= $placeholder ? ' checked' : '' ?>>
            Geliştirme sırasında reklam alanlarını yer tutucu kutu olarak göster
        </label>

        <label class="field-label" for="ads_txt_extra">ads.txt ek satırları (isteğe bağlı)</label>
        <textarea id="ads_txt_extra" name="ads_txt_extra" rows="2" maxlength="2000" placeholder="Örn. başka reklam ağlarınız varsa satırları buraya ekleyin."><?= e($adsTxtExtra) ?></textarea>
        <p class="hint">AdSense satırı, yayıncı kimliği girildiğinde <code>/ads.txt</code> adresine otomatik eklenir.</p>
    </div>

    <div class="panel">
        <h2 class="panel-title">Reklam alanları</h2>
        <p class="hint">Her alan için AdSense’teki reklam birimi kimliğini girin. Alanları etkinleştirmeden önce yerleşimlerin sayfadaki yerine bakın. Reklamlar “Reklam” etiketiyle gösterilir ve yükseklik ayrılır (düzen kaymasını önler).</p>
        <?php if ($slots === []): ?>
            <p class="muted">Reklam alanı yok.</p>
        <?php else: ?>
        <div class="table-wrap">
            <table class="table ads-table">
                <thead>
                <tr>
                    <th>Alan</th>
                    <th>Etkin</th>
                    <th>Reklam birimi kimliği</th>
                    <th>Min. yükseklik (px)</th>
                    <th>Özel reklam kodu (isteğe bağlı)</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($slots as $slot): ?>
                    <?php $name = (string) $slot['name']; ?>
                    <tr>
                        <td>
                            <strong><?= e($slot['label']) ?></strong>
                            <small class="slug"><?= e($name) ?></small>
                        </td>
                        <td>
                            <label class="switch">
                                <input type="checkbox" name="enabled[<?= e($name) ?>]" value="1"<?= (int) $slot['enabled'] === 1 ? ' checked' : '' ?>>
                                <span>Etkin</span>
                            </label>
                        </td>
                        <td>
                            <input type="text" name="slot[<?= e($name) ?>]" value="<?= e($slot['adsense_slot']) ?>" inputmode="numeric" placeholder="Örn. 1234567890" aria-label="<?= e($slot['label']) ?> reklam birimi kimliği">
                        </td>
                        <td>
                            <input type="number" name="min_height[<?= e($name) ?>]" value="<?= (int) $slot['min_height'] ?>" min="50" max="600" step="10" aria-label="<?= e($slot['label']) ?> min. yükseklik">
                        </td>
                        <td>
                            <textarea name="custom_html[<?= e($name) ?>]" rows="2" maxlength="6000" placeholder="AdSense dışı reklam kodu. Doluysa AdSense birimi yerine bu kod gösterilir." aria-label="<?= e($slot['label']) ?> özel reklam kodu"><?= e($slot['custom_html']) ?></textarea>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        <p class="hint"><strong>Uyarı:</strong> Özel reklam kodu alanına yalnızca güvendiğiniz kodları yapıştırın. Bu kod sayfaya olduğu gibi eklenir.</p>
    </div>

    <div class="form-buttons">
        <button type="submit" class="btn btn-primary">Reklam ayarlarını kaydet</button>
    </div>
</form>
