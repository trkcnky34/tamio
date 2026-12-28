<?php

declare(strict_types=1);
?>
<div class="empty-state empty-state--404">
    <h1>Sayfa bulunamadı</h1>
    <p>Aradığınız sayfa taşınmış veya hiç var olmamış olabilir.</p>
    <form class="search-form" action="<?= e(url('/ara')) ?>" method="get" role="search" style="margin:16px auto 20px;max-width:420px;">
        <div class="search-row">
            <input type="search" name="q" placeholder="Sitede ara…" aria-label="Sitede ara">
            <button type="submit" class="btn">Ara</button>
        </div>
    </form>
    <p>
        <a class="btn" href="<?= e(url('/')) ?>">Ana sayfaya dön</a>
        <a class="btn btn-ghost" href="<?= e(url('/ara')) ?>">Gelişmiş arama</a>
    </p>
</div>
