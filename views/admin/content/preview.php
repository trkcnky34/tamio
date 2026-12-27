<?php declare(strict_types=1); /** @var list<array<string,mixed>> $items */ ?>
<div class="panel">
    <h2 class="panel-title">İçe aktarma önizlemesi</h2>
    <p class="hint"><?= count($items) ?> kayıt kontrol edildi. Bu aşamada hiçbir içerik veritabanına yazılmadı.</p>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>Tür</th><th>Başlık</th><th>Slug</th><th>Durum</th><th>Kategori</th><th>Etiket</th></tr></thead><tbody>
    <?php foreach ($items as $item): ?><tr><td><?= e($item['type']) ?></td><td><?= e($item['title']) ?></td><td><?= e($item['slug']) ?></td><td><?= e($item['status']) ?></td><td><?= e($item['category_name'] ?: '—') ?></td><td><?= e(implode(', ', $item['tag_names'])) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <form method="post" action="<?= e(url('/admin/icerik/ice-aktar/onayla')) ?>">
        <?= csrf_field() ?><button class="btn btn-primary" type="submit">Bu içerikleri içe aktar</button>
        <a class="btn" href="<?= e(url('/admin/icerik')) ?>">İptal</a>
    </form>
</div>
