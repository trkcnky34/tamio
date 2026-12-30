<?php

declare(strict_types=1);

/** @var array<string, mixed> $user */
$socialLinks = App\Models\User::socialLinks($user);
$socialFields = [
    'website' => 'Web sitesi',
    'x' => 'X (Twitter)',
    'github' => 'GitHub',
    'linkedin' => 'LinkedIn',
    'instagram' => 'Instagram',
    'youtube' => 'YouTube',
];
?>
<div class="panel narrow-panel">
    <h2 class="panel-title">Hesap bilgileri</h2>
    <p><strong>Kullanıcı adı:</strong> <?= e($user['username']) ?></p>
</div>

<form method="post" action="<?= e(url('/admin/hesap/profil')) ?>" class="panel narrow-panel">
    <?= csrf_field() ?>
    <h2 class="panel-title">Profil</h2>
    <p class="muted">Bu bilgiler herkese açık yazar sayfanızda görünür.</p>
    <label class="field-label" for="display_name">Görünen ad</label>
    <input id="display_name" type="text" name="display_name" value="<?= e($user['display_name'] ?? '') ?>" maxlength="100">

    <label class="field-label" for="avatar">Fotoğraf adresi</label>
    <input id="avatar" type="text" name="avatar" value="<?= e($user['avatar'] ?? '') ?>" maxlength="500" placeholder="/uploads/foto.jpg veya https://...">

    <label class="field-label" for="bio">Kısa bilgi</label>
    <textarea id="bio" name="bio" rows="3" maxlength="500"><?= e($user['bio'] ?? '') ?></textarea>

    <?php foreach ($socialFields as $key => $label): ?>
        <label class="field-label" for="social_<?= e($key) ?>"><?= e($label) ?></label>
        <input id="social_<?= e($key) ?>" type="url" name="social_<?= e($key) ?>" value="<?= e($socialLinks[$key] ?? '') ?>" maxlength="300" placeholder="https://">
    <?php endforeach; ?>

    <div class="form-buttons">
        <button type="submit" class="btn btn-primary">Profili kaydet</button>
    </div>
</form>

<form method="post" action="<?= e(url('/admin/hesap')) ?>" class="panel narrow-panel">
    <?= csrf_field() ?>
    <h2 class="panel-title">Hesap ayarları</h2>
    <label class="field-label" for="email">E-posta</label>
    <input id="email" type="email" name="email" value="<?= e($user['email']) ?>" maxlength="150">

    <label class="field-label" for="current_password">Mevcut şifre</label>
    <input id="current_password" type="password" name="current_password" required autocomplete="current-password" maxlength="200">

    <label class="field-label" for="new_password">Yeni şifre (en az 8 karakter)</label>
    <input id="new_password" type="password" name="new_password" required minlength="8" autocomplete="new-password" maxlength="200">

    <label class="field-label" for="confirm_password">Yeni şifre (tekrar)</label>
    <input id="confirm_password" type="password" name="confirm_password" required minlength="8" autocomplete="new-password" maxlength="200">

    <div class="form-buttons">
        <button type="submit" class="btn btn-primary">Şifreyi güncelle</button>
    </div>
</form>

<div class="panel narrow-panel">
    <h2 class="panel-title">İki faktörlü doğrulama (2FA)</h2>
    <?php if (!empty($backupCodes)): ?>
        <div class="alert alert-warning" role="status">
            <strong>Yedek kodlar (bir kez gösterilir):</strong>
            <ul>
                <?php foreach ($backupCodes as $backupCode): ?>
                    <li><code><?= e((string) $backupCode) ?></code></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <?php if (!empty($user['totp_enabled'])): ?>
        <p>2FA etkin.</p>
        <form method="post" action="<?= e(url('/admin/hesap/2fa/devre-disi')) ?>">
            <?= csrf_field() ?>
            <label class="field-label" for="cp">Mevcut şifre</label>
            <input id="cp" type="password" name="current_password" required maxlength="200">
            <div class="form-buttons">
                <button type="submit" class="btn btn-danger">2FA'yı devre dışı bırak</button>
            </div>
        </form>
    <?php else: ?>
        <?php if (!empty($_SESSION['_2fa_setup_secret'])): ?>
            <p><strong>Gizli anahtar:</strong> <code><?= e((string) $_SESSION['_2fa_setup_secret']) ?></code></p>
            <p class="muted">otpauth: <?= e(\App\Core\Totp::otpauthUri((string) $_SESSION['_2fa_setup_secret'], (string) $user['username'])) ?></p>
            <form method="post" action="<?= e(url('/admin/hesap/2fa/etkinlestir')) ?>">
                <?= csrf_field() ?>
                <label class="field-label" for="code">6 haneli kod</label>
                <input id="code" type="text" name="code" required maxlength="6" pattern="[0-9]{6}">
                <div class="form-buttons">
                    <button type="submit" class="btn btn-primary">Etkinleştir</button>
                </div>
            </form>
        <?php else: ?>
            <form method="post" action="<?= e(url('/admin/hesap/2fa/baslat')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-primary">2FA kurulumunu başlat</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>
