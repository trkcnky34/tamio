<?php declare(strict_types=1); ?>
<section class="page">
    <h1>İletişim</h1>
    <p class="muted">Mesajınızı aşağıdaki formdan gönderebilirsiniz.</p>
    <form method="post" action="<?= e(url('/iletisim')) ?>" class="comment-form">
        <?= csrf_field() ?>
        <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
        <div class="field-row">
            <div class="field">
                <label class="field-label" for="name">Adınız <span class="req">*</span></label>
                <input id="name" type="text" name="name" required maxlength="80">
            </div>
            <div class="field">
                <label class="field-label" for="email">E-posta <span class="req">*</span></label>
                <input id="email" type="email" name="email" required maxlength="150">
            </div>
        </div>
        <label class="field-label" for="subject">Konu</label>
        <input id="subject" type="text" name="subject" maxlength="150">
        <label class="field-label" for="message">Mesaj <span class="req">*</span></label>
        <textarea id="message" name="message" rows="6" required maxlength="5000"></textarea>
        <button type="submit" class="btn btn-primary">Gönder</button>
    </form>
</section>
