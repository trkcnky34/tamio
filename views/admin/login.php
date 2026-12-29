<?php

declare(strict_types=1);

/** @var int $locked */
?>
<h1 class="login-title">Giriş yapın</h1>
<?php if ($locked > 0): ?>
    <div class="alert alert-error">Çok fazla hatalı deneme nedeniyle giriş geçici olarak kilitlendi. Kalan süre: <?= (int) ceil($locked / 60) ?> dk.</div>
<?php endif; ?>
<form method="post" action="<?= e(url('/admin/login')) ?>" class="form-stack">
    <?= csrf_field() ?>
    <label for="username">Kullanıcı adı</label>
    <input id="username" type="text" name="username" required autofocus autocomplete="username" maxlength="60">
    <label for="password">Şifre</label>
    <input id="password" type="password" name="password" required autocomplete="current-password" maxlength="200">
    <button type="submit" class="btn btn-primary btn-block">Giriş yap</button>
</form>
<p class="login-help"><a href="<?= e(url('/admin/sifre-sifirla')) ?>">Şifremi unuttum</a> · <a href="<?= e(url('/')) ?>">← Siteye dön</a></p>
