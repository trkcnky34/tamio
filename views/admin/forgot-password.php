<?php declare(strict_types=1); ?>
<h1 class="login-title">Şifre sıfırlama</h1>
<form method="post" action="<?= e(url('/admin/sifre-sifirla')) ?>" class="form-stack">
    <?= csrf_field() ?>
    <label for="email">E-posta</label>
    <input id="email" type="email" name="email" required maxlength="150">
    <button type="submit" class="btn btn-primary btn-block">Bağlantı gönder</button>
</form>
<p class="login-help"><a href="<?= e(url('/admin/login')) ?>">← Girişe dön</a></p>
