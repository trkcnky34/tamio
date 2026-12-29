<?php
declare(strict_types=1);

/** @var string $currentVersion */
/** @var array<string, mixed>|null $check */
/** @var bool $maintenance */
?>
<div class="panel">
    <h2 class="panel-title">Tamio güncelleme</h2>
    <p>Kurulu sürüm: <strong><?= e($currentVersion) ?></strong></p>
    <?php if ($maintenance): ?>
        <p class="alert alert-warning">Bakım modu etkin görünüyor. Yarım kalmış bir güncelleme olabilir; sayfayı yenilediğinizde otomatik geri alma denenir.</p>
    <?php endif; ?>
    <p class="hint">GitHub sürümleri yalnızca bildirim için denetlenir. Yeni sürüm kendiliğinden indirilmez veya kurulmaz; güncelleme zip dosyasını siz yüklersiniz.</p>
    <form method="post" action="<?= e(url('/admin/guncelleme/kontrol')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn">GitHub sürümlerini denetle</button>
    </form>
    <?php if (is_array($check)): ?>
        <p class="muted">
            Son denetim: <?= e(!empty($check['checked_at']) ? date('Y-m-d H:i', (int) $check['checked_at']) : '-') ?>
            <?php if (!empty($check['latest'])): ?> · Son sürüm: <?= e((string) $check['latest']) ?><?php endif; ?>
        </p>
        <?php if (!empty($check['update_available'])): ?>
            <p class="alert alert-warning">Yeni sürüm var: <strong><?= e((string) $check['latest']) ?></strong>
                <?php if (!empty($check['url'])): ?> · <a href="<?= e((string) $check['url']) ?>" target="_blank" rel="noopener noreferrer">Sürüm notları</a><?php endif; ?>
            </p>
        <?php elseif (!empty($check['ok'])): ?>
            <p>Tamio güncel.</p>
        <?php elseif (!empty($check['error'])): ?>
            <p class="muted">Son denetim hatası: <?= e((string) $check['error']) ?></p>
        <?php endif; ?>
    <?php endif; ?>
</div>

<div class="panel">
    <h2 class="panel-title">Zip dosyasından güncelle</h2>
    <p class="hint">Önce veritabanı ve kod yedeği alınır; site geçici olarak bakım moduna girer. Zip yolu ve bütünlük denetlenir, hata olursa değişiklikler otomatik geri alınır. <code>storage</code>, <code>public/uploads</code>, yapılandırma, eklentiler ve kullanıcının eklediği temalar korunur.</p>
    <form method="post" action="<?= e(url('/admin/guncelleme/yukle')) ?>" enctype="multipart/form-data" class="form-stack">
        <?= csrf_field() ?>
        <div class="field">
            <label class="field-label" for="update_zip">Güncelleme paketi (.zip, en fazla 30 MB)</label>
            <input id="update_zip" type="file" name="update_zip" accept=".zip,application/zip" required>
        </div>
        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">Yedekle ve güncelle</button>
        </div>
    </form>
</div>
