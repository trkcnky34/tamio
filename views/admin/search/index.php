<?php declare(strict_types=1); ?>
<div class="panel">
    <h2 class="panel-title">Arama</h2>
    <form method="get" action="<?= e(url('/admin/ara')) ?>" class="inline-form">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Yazı, sayfa veya görsel ara">
        <button type="submit" class="btn btn-primary">Ara</button>
    </form>
</div>
<?php if ($q !== ''): ?>
<div class="panel">
    <h3>Yazılar</h3>
    <?php if ($posts === []): ?><p class="muted">Sonuç yok.</p><?php else: ?>
    <ul><?php foreach ($posts as $p): ?><li><a href="<?= e(url('/admin/posts/' . $p['id'] . '/edit')) ?>"><?= e($p['title']) ?></a></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <h3>Sayfalar</h3>
    <?php if ($pages === []): ?><p class="muted">Sonuç yok.</p><?php else: ?>
    <ul><?php foreach ($pages as $p): ?><li><a href="<?= e(url('/admin/pages/' . $p['id'] . '/edit')) ?>"><?= e($p['title']) ?></a></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <h3>Görseller</h3>
    <?php if ($media === []): ?><p class="muted">Sonuç yok.</p><?php else: ?>
    <ul><?php foreach ($media as $m): ?><li><?= e($m['name']) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
</div>
<?php endif; ?>
