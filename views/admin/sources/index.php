<?php
/** @var list<array<string, mixed>> $sources */
/** @var list<array<string, mixed>> $categories */
/** @var list<array<string, mixed>> $authors */
?>
<?php $sources = $sources ?? []; $categories = $categories ?? []; $authors = $authors ?? []; ?>
<div class="panel">
    <h2 class="panel-title">Yeni kaynak</h2>
    <form method="post" action="<?= e(url('/admin/bot/kaynaklar')) ?>" class="inline-form">
        <?= csrf_field() ?>
        <div class="field">
            <label for="src-name">Ad</label>
            <input id="src-name" type="text" name="name" required placeholder="Örn. Örnek RSS">
        </div>
        <input type="hidden" name="kind" value="rss">
        <div class="field field-grow">
            <label for="src-url">Adres</label>
            <input id="src-url" type="url" name="url" required placeholder="https://example.com/feed.xml">
        </div>
        <div class="field">
            <label for="src-cat">Kategori</label>
            <select id="src-cat" name="category_id">
                <option value="">—</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>"><?= !empty($category['parent_id']) ? '↳ ' : '' ?><?= e($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="src-author">Yazar</label>
            <select id="src-author" name="author_id">
                <option value="">—</option>
                <?php foreach ($authors as $author): ?>
                    <option value="<?= (int) $author['id'] ?>"><?= e($author['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label><input type="checkbox" name="enabled" checked> Aktif</label>
        </div>
        <button type="submit" class="btn btn-primary">Ekle</button>
    </form>
</div>

<div class="panel">
    <h2 class="panel-title">Kaynaklar</h2>
    <?php if ($sources === []): ?>
        <p class="muted">Henüz kaynak yok.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Ad</th>
                    <th>Tür</th>
                    <th>Adres</th>
                    <th>Kategori</th>
                    <th>Yazar</th>
                    <th>Durum</th>
                    <th class="table-actions-col">İşlemler</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($sources as $source): ?>
                    <tr>
                        <td><strong><?= e($source['name']) ?></strong></td>
                        <td><?= e(strtoupper((string) $source['kind'])) ?></td>
                        <td><code><?= e($source['url']) ?></code></td>
                        <td><?= e($source['category_name'] ?? '—') ?></td>
                        <td><?= e($source['author_name'] ?? '—') ?></td>
                        <td><?= (int) $source['enabled'] === 1 ? 'Aktif' : 'Pasif' ?></td>
                        <td class="table-actions">
                            <a class="table-action" href="<?= e(url('/admin/bot/kaynaklar/' . $source['id'] . '/duzenle')) ?>">Düzenle</a>
                            <form method="post" action="<?= e(url('/admin/bot/kaynaklar/' . $source['id'] . '/sil')) ?>" data-confirm="Kaynak silinsin mi?">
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
