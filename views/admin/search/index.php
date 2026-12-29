<?php declare(strict_types=1); ?>
<div class="panel">
    <h2 class="panel-title">Arama</h2>
    <form method="get" action="<?= e(url('/admin/ara')) ?>" class="inline-form">
        <div class="field field-grow">
            <label class="sr-only" for="admin-search-q">Arama terimi</label>
            <input id="admin-search-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Yazı, sayfa veya görsel ara">
        </div>
        <button type="submit" class="btn btn-primary">Ara</button>
    </form>
</div>
<?php if ($q !== ''): ?>
<div class="panel">
    <h2 class="panel-title">Yazılar</h2>
    <?php if ($posts === []): ?><p class="muted">Sonuç yok.</p><?php else: ?>
    <ul><?php foreach ($posts as $p): ?><li><a href="<?= e(url('/admin/posts/' . $p['id'] . '/edit')) ?>"><?= e($p['title']) ?></a></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <h2 class="panel-title">Sayfalar</h2>
    <?php if ($pages === []): ?><p class="muted">Sonuç yok.</p><?php else: ?>
    <ul><?php foreach ($pages as $p): ?><li><a href="<?= e(url('/admin/pages/' . $p['id'] . '/edit')) ?>"><?= e($p['title']) ?></a></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <h2 class="panel-title">Görseller</h2>
    <?php if ($media === []): ?><p class="muted">Sonuç yok.</p><?php else: ?>
    <ul><?php foreach ($media as $m): ?><li><a href="<?= e(url('/admin/medya')) ?>"><?= e($m['name']) ?></a></li><?php endforeach; ?></ul>
    <?php endif; ?>
</div>
<?php endif; ?>
