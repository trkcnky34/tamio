<?php

declare(strict_types=1);

/** @var string $consentText */
?>
<section class="page newsletter-page">
    <h1>Bülten</h1>
    <p class="muted">Yeni yazılar yayımlandığında e-posta ile haberdar olmak için abone olun. Abonelik çift onaylıdır: kayıttan sonra e-posta adresinize gönderilen bağlantıya tıklamanız gerekir.</p>
    <form method="post" action="<?= e(url('/bulten')) ?>" class="newsletter-form newsletter-form-page">
        <?= csrf_field() ?>
        <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
        <label class="field-label" for="newsletter-email">E-posta adresiniz <span class="req">*</span></label>
        <input id="newsletter-email" type="email" name="email" required maxlength="190" placeholder="ornek@site.com" autocomplete="email">
        <label class="newsletter-consent">
            <input type="checkbox" name="consent" value="1" required>
            <span><?= e($consentText) ?> <a href="<?= e(url('/kvkk')) ?>">KVKK aydınlatma metni</a></span>
        </label>
        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">Abone ol</button>
        </div>
    </form>
</section>
