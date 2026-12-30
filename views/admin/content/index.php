<?php declare(strict_types=1); /** @var list<array<string, mixed>> $wxrJobs */ $wxrJobs = $wxrJobs ?? []; ?>
<div class="panel">
    <h2 class="panel-title">Dışa aktar</h2>
    <p class="muted">Tüm içerikleri JSON olarak indirin.</p>
    <a class="btn btn-primary" href="<?= e(url('/admin/icerik/disari-aktar')) ?>">JSON indir</a>
</div>
<div class="panel">
    <h2 class="panel-title">İçe aktar</h2>
    <p class="muted">Markdown dosyası taslak yazı olarak; Tamio JSON dışa aktarımı ise en fazla 100 yazı ve sayfa olarak içe aktarılır.</p>
    <form method="post" action="<?= e(url('/admin/icerik/ice-aktar')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label class="field-label" for="import-file">İçe aktarılacak dosya</label>
        <input id="import-file" type="file" name="file" accept=".md,.txt,.markdown,.json,application/json" required>
        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">İçe aktar</button>
        </div>
    </form>
</div>
<div class="panel">
    <h2 class="panel-title">WordPress (WXR) aktarımı</h2>
    <p class="muted">WordPress dışa aktarma dosyasından (.xml / .wxr) yazı, sayfa, kategori, etiket, yazar adı, tarih, yorum ve görselleri aktarın. Önce önizleme gösterilir, ardından parça parça işlenir; yarıda kalan aktarım kaldığı yerden sürdürülebilir, aynı dosya yeniden yüklenince kopya oluşmaz ve eski adreslerden 301 yönlendirme eklenir.</p>
    <?php if ($wxrJobs !== []): ?>
        <div class="alert alert-warning">
            <strong>Yarım kalan WXR aktarımı:</strong>
            <ul>
                <?php foreach ($wxrJobs as $wxrJob): ?>
                    <li><a href="<?= e(url('/admin/icerik/wxr?job=' . (string) $wxrJob['id'])) ?>"><?= e((string) ($wxrJob['original_name'] ?? 'WXR')) ?></a> — <?= (int) ($wxrJob['processed'] ?? 0) ?> / <?= (int) ($wxrJob['total'] ?? 0) ?> kayıt</li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/admin/icerik/wxr/onizleme')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label class="field-label" for="wxr-file">WXR dosyası (en fazla 10 MB)</label>
        <input id="wxr-file" type="file" name="wxr_file" accept=".xml,.wxr,text/xml,application/xml" required>
        <p class="hint">XML dış varlık (XXE) tanımları reddedilir; HTML temizlenir; uzak görseller HttpClient güvenlik denetiminden geçirilir.</p>
        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">WXR önizle</button>
        </div>
    </form>
</div>
