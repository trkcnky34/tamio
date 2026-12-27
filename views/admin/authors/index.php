<?php
/** @var list<array<string, mixed>> $authors */
?>
<?php $authors = $authors ?? []; ?>
<div class="panel">
    <h2 class="panel-title">Yeni yazar</h2>
    <form method="post" action="<?= e(url('/admin/bot/yazarlar')) ?>" class="inline-form">
        <?= csrf_field() ?>
        <div class="field">
            <label for="author-name">Ad</label>
            <input id="author-name" type="text" name="name" required placeholder="Örn. Selin Yıldız">
        </div>
        <div class="field field-grow">
            <label for="author-bio">Bio / Tema</label>
            <input id="author-bio" type="text" name="bio" placeholder="Örn. dijital kültür">
        </div>
        <div class="field field-grow">
            <label for="author-style">Ton</label>
            <input id="author-style" type="text" name="style" placeholder="Örn. analitik, sakin">
        </div>
        <button type="submit" class="btn btn-primary">Ekle</button>
    </form>
</div>

<div class="panel">
    <h2 class="panel-title">Yazarlar</h2>
    <?php if ($authors === []): ?>
        <p class="muted">Henüz yazar yok.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Ad</th>
                    <th>Bio / Tema</th>
                    <th>Ton</th>
                    <th class="table-actions-col">İşlemler</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($authors as $author): ?>
                    <tr>
                        <td><strong><?= e($author['name']) ?></strong></td>
                        <td><?= e($author['bio']) ?></td>
                        <td><?= e($author['style']) ?></td>
                        <td class="table-actions">
                            <a class="table-action" href="<?= e(url('/admin/bot/yazarlar/' . $author['id'] . '/duzenle')) ?>">Düzenle</a>
                            <form method="post" action="<?= e(url('/admin/bot/yazarlar/' . $author['id'] . '/sil')) ?>" data-confirm="Yazar silinsin mi?">
                                <?= csrf_field() ?>
                                <button type="submit" class="table-action danger">Sil</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
