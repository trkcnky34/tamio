<?php
/** @var list<array<string, mixed>> $runs */
/** @var list<array<string, mixed>> $sources */
/** @var list<array<string, mixed>> $authors */
/** @var bool $aiConfigured */
?>
<?php $runs = $runs ?? []; $sources = $sources ?? []; $authors = $authors ?? []; ?>
<div class="panel">
    <h2 class="panel-title">Bot çalıştır</h2>
    <p class="muted">AI <?= $aiConfigured ? 'yapılandırılmış' : 'yapılandırılmamış (şablon modu)' ?>.</p>
    <form method="post" action="<?= e(url('/admin/bot/calistir')) ?>" class="inline-form">
        <?= csrf_field() ?>
        <div class="field">
            <label for="run-source">Kaynak</label>
            <select id="run-source" name="source_id">
                <option value="">Tümü</option>
                <?php foreach ($sources as $source): ?>
                    <option value="<?= (int) $source['id'] ?>"><?= e($source['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="run-per-source">Kaynak başına</label>
            <input id="run-per-source" type="number" name="per_source" min="1" max="10" value="1">
        </div>
        <div class="field">
            <label for="run-author">Yazar (opsiyonel)</label>
            <select id="run-author" name="author_id">
                <option value="">Otomatik</option>
                <?php foreach ($authors as $author): ?>
                    <option value="<?= (int) $author['id'] ?>"><?= e($author['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label><input type="checkbox" name="auto_publish"> Otomatik yayınla</label>
        </div>
        <button type="submit" class="btn btn-primary">Çalıştır</button>
    </form>
</div>

<div class="panel">
    <h2 class="panel-title">Çalışma geçmişi</h2>
    <?php if ($runs === []): ?>
        <p class="muted">Henüz çalışma yok.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Tarih</th>
                    <th>Durum</th>
                    <th>Çekilen</th>
                    <th>Üretilen</th>
                    <th>Atlanan</th>
                    <th>Mesaj</th>
                </tr>
                </thead>
                <tbody>
                <?php $runStatusLabels = ['ok' => 'Başarılı', 'error' => 'Hata', 'running' => 'Çalışıyor']; ?>
                <?php foreach ($runs as $run): ?>
                    <tr>
                        <td><?= e($run['created_at']) ?></td>
                        <td><?= e($runStatusLabels[(string) $run['status']] ?? (string) $run['status']) ?></td>
                        <td><?= (int) $run['fetched'] ?></td>
                        <td><?= (int) $run['generated'] ?></td>
                        <td><?= (int) $run['skipped'] ?></td>
                        <td><?= e($run['message']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
