<?php
declare(strict_types=1);
/** @var list<array<string, mixed>> $users */
$users = $users ?? [];
?>
<div class="panel">
    <h2 class="panel-title">Yeni kullanıcı</h2>
    <form method="post" action="<?= e(url('/admin/kullanicilar')) ?>" class="inline-form">
        <?= csrf_field() ?>
        <div class="field">
            <label for="u-name">Kullanıcı adı</label>
            <input id="u-name" type="text" name="username" maxlength="60" required>
        </div>
        <div class="field">
            <label for="u-email">E-posta</label>
            <input id="u-email" type="email" name="email" maxlength="190" required>
        </div>
        <div class="field">
            <label for="u-pass">Şifre</label>
            <input id="u-pass" type="password" name="password" minlength="8" required>
        </div>
        <div class="field">
            <label for="u-role">Rol</label>
            <select id="u-role" name="role">
                <option value="author">Yazar</option>
                <option value="editor">Editör</option>
                <option value="admin">Yönetici</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Oluştur</button>
    </form>
</div>

<div class="panel">
    <h2 class="panel-title">Kullanıcılar</h2>
    <?php if ($users === []): ?>
        <p class="muted">Kullanıcı yok.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>Kullanıcı adı</th><th>E-posta</th><th>Rol</th><th>Kayıt tarihi</th></tr>
                </thead>
                <tbody>
                <?php $roleLabels = ['author' => 'Yazar', 'editor' => 'Editör', 'admin' => 'Yönetici']; ?>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= e($u['username']) ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td>
                            <form method="post" action="<?= e(url('/admin/kullanicilar/rol')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                <select name="role" aria-label="<?= e($u['username']) ?> rolü">
                                    <?php foreach ($roleLabels as $r => $rLabel): ?>
                                        <option value="<?= e($r) ?>" <?= $r === $u['role'] ? 'selected' : '' ?>><?= e($rLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="table-action">Güncelle</button>
                            </form>
                        </td>
                        <td><?= e($u['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
