<?php declare(strict_types=1); ?>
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
