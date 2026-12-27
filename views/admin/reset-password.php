<?php declare(strict_types=1); /** @var string $token */ ?>
<h1 class="login-title">Yeni şifre</h1>
<form method="post" action="<?= e(url('/admin/sifre-yeni')) ?>" class="form-stack">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <label for="password">Yeni şifre</label>
    <input id="password" type="password" name="password" required minlength="8" maxlength="200">
    <button type="submit" class="btn btn-primary btn-block">Şifreyi güncelle</button>
</form>
<p class="login-help"><a href="<?= e(url('/admin/login')) ?>">← Girişe dön</a></p>
