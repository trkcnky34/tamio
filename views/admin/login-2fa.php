<?php
declare(strict_types=1);
?>
<h1 class="login-title">İki faktörlü doğrulama</h1>
<p class="muted">Authenticator uygulamanızdaki 6 haneli kodu veya 8 karakterli yedek kodunuzu girin.</p>
<form method="post" action="<?= e(url('/admin/login/2fa')) ?>" class="form-stack">
    <?= csrf_field() ?>
    <label for="code">Doğrulama kodu</label>
    <input id="code" type="text" name="code" required autofocus autocomplete="one-time-code" maxlength="16" pattern="[0-9A-Fa-f]{6,16}">
    <button type="submit" class="btn btn-primary btn-block">Doğrula</button>
</form>
<p class="login-help"><a href="<?= e(url('/admin/login')) ?>">← Girişe dön</a></p>
