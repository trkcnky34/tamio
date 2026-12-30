<?php
declare(strict_types=1);

/** @var array<string, mixed> $job */
$stage = (string) ($job['stage'] ?? 'preview');
$counts = is_array($job['counts'] ?? null) ? $job['counts'] : [];
$sample = is_array($job['sample'] ?? null) ? $job['sample'] : [];
$errors = is_array($job['errors'] ?? null) ? $job['errors'] : [];
$total = (int) ($job['total'] ?? 0);
$processed = (int) ($job['processed'] ?? 0);
$percent = $total > 0 ? (int) floor(($processed / $total) * 100) : 0;
$labels = ['posts' => 'Yazı', 'pages' => 'Sayfa', 'categories' => 'Kategori', 'tags' => 'Etiket', 'authors' => 'Yazar', 'comments' => 'Yorum', 'images' => 'Görsel'];
$stageLabel = $stage === 'done' ? 'Tamamlandı' : ($stage === 'processing' ? 'İşleniyor' : 'Önizleme');
$chunkSize = max(1, (int) ($job['chunk_size'] ?? \App\Services\WxrImporter::CHUNK_SIZE));
$nextCount = min($chunkSize, max(1, $total - $processed));
?>
<div class="panel" data-wxr-job="<?= e((string) ($job['id'] ?? '')) ?>" data-wxr-stage="<?= e($stage) ?>">
    <h2 class="panel-title">WordPress (WXR) aktarımı: <?= e($stageLabel) ?></h2>
    <p class="hint">Dosya: <strong><?= e((string) ($job['original_name'] ?? '')) ?></strong>. İçe aktarma parça parça yapılır; sayfayı kapatsanız bile İçe Aktar / Dışa Aktar sayfasından kaldığı yerden devam edebilirsiniz. Aynı dosya yeniden yüklenirse var olan kayıtlar atlanır.</p>

    <div class="wxr-progress-wrap"<?= $stage === 'done' ? ' hidden' : '' ?>>
        <div class="wxr-progress" role="progressbar" aria-label="Aktarım ilerlemesi" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $percent ?>">
            <span class="wxr-progress-bar" style="width: <?= (int) $percent ?>%"></span>
        </div>
        <p class="hint" data-wxr-status>İşlem: <?= (int) $processed ?> / <?= (int) $total ?> kayıt · %<?= (int) $percent ?></p>
    </div>

    <div class="table-wrap">
        <table class="table">
            <tbody>
            <tr><th>Önizleme</th><td>
                <?php foreach ($labels as $key => $label): ?>
                    <span class="badge"><?= e($label) ?>: <?= (int) ($counts[$key] ?? 0) ?></span>
                <?php endforeach; ?>
            </td></tr>
            <tr><th>İşlem</th><td><?= (int) $processed ?> / <?= (int) $total ?> kayıt · %<?= (int) $percent ?></td></tr>
            <?php if ($stage !== 'preview'): ?>
                <tr><th>Sonuç</th><td>
                    Oluşturulan: <?= (int) ($job['created'] ?? 0) ?> ·
                    Atlanan: <?= (int) ($job['skipped'] ?? 0) ?> ·
                    Yorum: <?= (int) ($job['comments'] ?? 0) ?> ·
                    Görsel: <?= (int) ($job['images'] ?? 0) ?> ·
                    Yönlendirme: <?= (int) ($job['redirects'] ?? 0) ?> ·
                    Yeni yazar: <?= (int) ($job['authors_created'] ?? 0) ?>
                </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($stage === 'preview' && $sample !== []): ?>
        <h3>İçeriğe bakış</h3>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Başlık</th><th>Tür</th><th>Durum</th><th>Tarih</th><th>Yazar</th><th>Yorum</th></tr></thead>
                <tbody>
                <?php foreach ($sample as $item): ?>
                    <tr>
                        <td><?= e((string) ($item['title'] ?? '')) ?></td>
                        <td><?= ($item['type'] ?? '') === 'page' ? 'Sayfa' : 'Yazı' ?></td>
                        <td><?= ($item['status'] ?? '') === 'published' ? 'Yayında' : 'Taslak' ?></td>
                        <td><?= e((string) ($item['date'] ?? '-')) ?></td>
                        <td><?= e((string) ($item['author'] ?? '')) ?></td>
                        <td><?= (int) ($item['comments'] ?? 0) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
        <div class="alert alert-warning">
            <strong>Atlanan işlemler (<?= count($errors) ?>):</strong>
            <ul>
                <?php foreach (array_slice($errors, 0, 10) as $error): ?>
                    <li><?= e((string) ($error['title'] ?? '')) ?>: <?= e((string) ($error['message'] ?? '')) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($stage !== 'done'): ?>
        <div class="alert alert-warning" data-wxr-error hidden role="alert"></div>
        <form method="post" action="<?= e(url('/admin/icerik/wxr/isle')) ?>" class="inline-form" data-wxr-form>
            <?= csrf_field() ?>
            <input type="hidden" name="job" value="<?= e((string) ($job['id'] ?? '')) ?>">
            <button type="submit" class="btn btn-primary" data-wxr-submit><?= $stage === 'preview' ? 'İçe aktarmayı başlat' : 'Sonraki parçayı işle (' . $nextCount . ' kayıt)' ?></button>
            <button type="button" class="btn" data-wxr-pause hidden>Duraklat</button>
        </form>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/admin/icerik/wxr/iptal')) ?>" class="inline-form">
        <?= csrf_field() ?>
        <input type="hidden" name="job" value="<?= e((string) ($job['id'] ?? '')) ?>">
        <button type="submit" class="table-action"><?= $stage === 'done' ? 'Kaydı kapat' : 'Aktarımı iptal et' ?></button>
    </form>
    <p><a href="<?= e(url('/admin/icerik')) ?>">İçe Aktar / Dışa Aktar sayfasına dön</a></p>
</div>
