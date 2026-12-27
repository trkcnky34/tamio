<?php declare(strict_types=1); ?>
<div class="panel">
    <h2 class="panel-title">Dışa aktar</h2>
    <p class="muted">Tüm içerikleri JSON olarak indirin.</p>
    <a class="btn btn-primary" href="<?= e(url('/admin/icerik/disari-aktar')) ?>">JSON indir</a>
</div>
<div class="panel">
    <h2 class="panel-title">İçe aktar</h2>
    <p class="muted">Markdown dosyasını taslak yazı olarak içe aktarır.</p>
    <form method="post" action="<?= e(url('/admin/icerik/ice-aktar')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="file" name="file" accept=".md,.txt,.markdown" required>
        <button type="submit" class="btn btn-primary">İçe aktar</button>
    </form>
</div>
