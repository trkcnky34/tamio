<?php

declare(strict_types=1);

use App\Models\Newsletter;
use App\Services\NewsletterSender;

/** @var list<array<string, mixed>> $subscribers */
/** @var string $statusFilter */
/** @var list<array<string, mixed>> $campaigns */
/** @var array{all:int, pending:int, confirmed:int, unsubscribed:int} $counts */
/** @var string $consentText */
/** @var list<string> $errors */
$subscribers = $subscribers ?? [];
$statusFilter = $statusFilter ?? '';
$campaigns = $campaigns ?? [];
$counts = $counts ?? ['all' => 0, 'pending' => 0, 'confirmed' => 0, 'unsubscribed' => 0];
$errors = $errors ?? [];
?>
<div class="panel">
    <h2 class="panel-title">Bülten özeti</h2>
    <p>Toplam <strong><?= (int) $counts['all'] ?></strong> abone: <?= (int) $counts['confirmed'] ?> onaylı, <?= (int) $counts['pending'] ?> onay bekliyor, <?= (int) $counts['unsubscribed'] ?> ayrıldı.</p>
    <p><a class="btn" href="<?= e(url('/admin/bulten/disa-aktar')) ?>">Aboneleri CSV olarak indir</a></p>
</div>

<form method="post" action="<?= e(url('/admin/bulten/ayarlar')) ?>" class="panel">
    <?= csrf_field() ?>
    <h2 class="panel-title">KVKK onay metni</h2>
    <p class="hint">Kayıt formunda onay kutusunun yanında gösterilir ve her abonenin kaydıyla birlikte saklanır.</p>
    <label class="field-label" for="consent_text">Onay metni</label>
    <textarea id="consent_text" name="consent_text" rows="2" maxlength="500" required><?= e($consentText) ?></textarea>
    <div class="form-buttons">
        <button type="submit" class="btn btn-primary">Onay metnini kaydet</button>
    </div>
</form>

<div class="panel">
    <h2 class="panel-title">Kampanyalar</h2>
    <form method="post" action="<?= e(url('/admin/bulten/kampanya')) ?>" class="form-stack">
        <?= csrf_field() ?>
        <label class="field-label" for="campaign_subject">Konu</label>
        <input id="campaign_subject" type="text" name="subject" maxlength="200" required>
        <label class="field-label" for="campaign_body">Mesaj</label>
        <textarea id="campaign_body" name="body" rows="6" maxlength="20000" required></textarea>
        <p class="hint">Gönderim parça başınadır: her istekte en fazla <?= (int) NewsletterSender::CHUNK_SIZE ?> aboneye e-posta gönderilir. Ayrılma bağlantısı her e-postanın sonuna otomatik eklenir.</p>
        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">Taslak oluştur</button>
        </div>
    </form>

    <?php if ($campaigns === []): ?>
        <p class="muted">Henüz kampanya yok.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>Konu</th><th>Durum</th><th>Gönderim</th><th>İşlemler</th></tr>
                </thead>
                <tbody>
                <?php foreach ($campaigns as $campaign): ?>
                    <?php
                    $cid = (int) $campaign['id'];
                    $cstatus = (string) $campaign['status'];
                    ?>
                    <tr>
                        <td>
                            <strong><?= e((string) $campaign['subject']) ?></strong><br>
                            <span class="muted"><?= e((string) $campaign['created_at']) ?></span>
                        </td>
                        <td><?= e(Newsletter::CAMPAIGN_STATUSES[$cstatus] ?? $cstatus) ?></td>
                        <td>
                            <?= (int) $campaign['sent_count'] ?> başarılı / <?= (int) $campaign['failed_count'] ?> hatalı
                            <br><span class="muted">Toplam <?= (int) $campaign['total_count'] ?> abone</span>
                        </td>
                        <td class="table-actions">
                            <?php if ($cstatus === 'draft' || $cstatus === 'sending'): ?>
                                <form method="post" action="<?= e(url('/admin/bulten/gonder')) ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $cid ?>">
                                    <button type="submit" class="table-action"><?= $cstatus === 'draft' ? 'Gönder' : 'Sonraki parçayı gönder' ?></button>
                                </form>
                                <form method="post" action="<?= e(url('/admin/bulten/iptal')) ?>" class="inline-form" data-confirm="Kampanya iptal edilsin mi?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $cid ?>">
                                    <button type="submit" class="table-action danger">İptal</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="panel">
    <h2 class="panel-title">Aboneler</h2>
    <p class="filter-tabs">
        <a href="<?= e(url('/admin/bulten')) ?>"<?= $statusFilter === '' ? ' aria-current="page"' : '' ?>>Tümü (<?= (int) $counts['all'] ?>)</a>
        <?php foreach (Newsletter::STATUSES as $statusKey => $statusLabel): ?>
            <a href="<?= e(url('/admin/bulten?durum=' . $statusKey)) ?>"<?= $statusFilter === $statusKey ? ' aria-current="page"' : '' ?>><?= e($statusLabel) ?> (<?= (int) $counts[$statusKey] ?>)</a>
        <?php endforeach; ?>
    </p>
    <?php if ($subscribers === []): ?>
        <p class="muted">Bu filtrede abone yok.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>E-posta</th><th>Durum</th><th>Kayıt / Onay</th><th>Onay metni</th><th>İşlem</th></tr>
                </thead>
                <tbody>
                <?php foreach ($subscribers as $sub): ?>
                    <tr>
                        <td><?= e((string) $sub['email']) ?></td>
                        <td><?= e(Newsletter::STATUSES[(string) $sub['status']] ?? (string) $sub['status']) ?></td>
                        <td>
                            <?= e((string) $sub['created_at']) ?>
                            <?php if (!empty($sub['confirmed_at'])): ?><br><span class="muted">Onay: <?= e((string) $sub['confirmed_at']) ?></span><?php endif; ?>
                            <?php if (!empty($sub['unsubscribed_at'])): ?><br><span class="muted">Ayrılma: <?= e((string) $sub['unsubscribed_at']) ?></span><?php endif; ?>
                        </td>
                        <td><span class="muted"><?= e(excerpt_text((string) $sub['consent_text'], 120)) ?></span></td>
                        <td class="table-actions">
                            <form method="post" action="<?= e(url('/admin/bulten/abone-sil')) ?>" data-confirm="Bu abone silinsin mi?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $sub['id'] ?>">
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

<div class="panel">
    <h2 class="panel-title">Gönderim hataları</h2>
    <?php if ($errors === []): ?>
        <p class="muted">Kayıtlı bülten gönderim hatası yok.</p>
    <?php else: ?>
        <ul class="error-log">
            <?php foreach ($errors as $error): ?>
                <li><code><?= e($error) ?></code></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
