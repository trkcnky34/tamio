<?php declare(strict_types=1); /** @var list<array<string,mixed>> $items */ ?>
<div class="panel">
    <h2 class="panel-title">Medya Erişilebilirliği</h2>
    <p class="hint"><?= (int) $total ?> görsel bulundu; <?= count($items) ?> görselin alt metni boş.</p>
    <?php if ($items === []): ?><p class="muted">Tüm görsellerin alt metni girilmiş.</p><?php else: ?>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>Görsel</th><th>Kullanım</th><th>Alt metin</th></tr></thead><tbody>
    <?php foreach ($items as $item): ?><tr><td><img src="<?= e(url((string) $item['path'])) ?>" alt="" width="64" height="48" style="object-fit:cover"><br><?= e($item['name']) ?></td><td><?= $item['used'] ? e(implode(', ', array_map(static fn (array $usage): string => (string) ($usage['title'] ?? $usage['type'] ?? 'İçerik'), $item['usedBy']))) : 'Kullanılmıyor' ?></td><td><a href="<?= e(url('/admin/medya?filtre=alt-eksik')) ?>">Medya kütüphanesinde düzenle</a></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</div>
