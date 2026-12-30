<?php
declare(strict_types=1);
/** @var list<array<string, mixed>> $users */
/** @var array<string, mixed>|null $currentUser */
$users = $users ?? [];
$currentUser = $currentUser ?? App\Core\Auth::user();
$currentId = (int) ($currentUser['id'] ?? 0);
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
            <table class="table users-table">
                <thead>
                <tr><th>Kullanıcı</th><th>Rol</th><th>Durum</th><th>İşlemler</th></tr>
                </thead>
                <tbody>
                <?php $roleLabels = ['author' => 'Yazar', 'editor' => 'Editör', 'admin' => 'Yönetici']; ?>
                <?php foreach ($users as $u): ?>
                    <?php
                    $uid = (int) $u['id'];
                    $isSelf = $uid === $currentId;
                    $suspended = trim((string) ($u['suspended_at'] ?? '')) !== '';
                    $displayName = trim((string) ($u['display_name'] ?? ''));
                    $otherUsers = array_values(array_filter($users, static fn (array $x): bool => (int) $x['id'] !== $uid));
                    ?>
                    <tr>
                        <td>
                            <strong><?= e($u['username']) ?></strong>
                            <?php if ($displayName !== ''): ?><br><span class="muted"><?= e($displayName) ?></span><?php endif; ?>
                            <br><span class="muted"><?= e($u['email']) ?></span>
                            <?php if ($isSelf): ?><br><span class="muted">(siz)</span><?php endif; ?>
                        </td>
                        <td>
                            <form method="post" action="<?= e(url('/admin/kullanicilar/rol')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $uid ?>">
                                <select name="role" aria-label="<?= e($u['username']) ?> rolü" <?= $isSelf ? 'disabled' : '' ?>>
                                    <?php foreach ($roleLabels as $r => $rLabel): ?>
                                        <option value="<?= e($r) ?>" <?= $r === $u['role'] ? 'selected' : '' ?>><?= e($rLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (!$isSelf): ?>
                                    <button type="submit" class="table-action">Güncelle</button>
                                <?php endif; ?>
                            </form>
                        </td>
                        <td>
                            <?php if ($suspended): ?>
                                <span class="badge badge-danger">Askıda</span>
                            <?php else: ?>
                                <span class="badge">Etkin</span>
                            <?php endif; ?>
                            <br><span class="muted"><?= e($u['created_at']) ?></span>
                        </td>
                        <td class="user-actions">
                            <?php if (!$isSelf): ?>
                                <?php if ($suspended): ?>
                                    <form method="post" action="<?= e(url('/admin/kullanicilar/geri-ac')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $uid ?>">
                                        <button type="submit" class="table-action">Askıyı kaldır</button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" action="<?= e(url('/admin/kullanicilar/askiya-al')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $uid ?>">
                                        <button type="submit" class="table-action">Askıya al</button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                            <form method="post" action="<?= e(url('/admin/kullanicilar/sifirla')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $uid ?>">
                                <button type="submit" class="table-action">Sıfırlama bağlantısı gönder</button>
                            </form>
                            <form method="post" action="<?= e(url('/admin/kullanicilar/oturumlari-kapat')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $uid ?>">
                                <button type="submit" class="table-action">Oturumları kapat</button>
                            </form>
                            <?php if (!$isSelf && $otherUsers !== []): ?>
                                <form method="post" action="<?= e(url('/admin/kullanicilar/sil')) ?>" class="inline-form user-delete-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $uid ?>">
                                    <label for="transfer-<?= $uid ?>">Yazıları devret:</label>
                                    <select id="transfer-<?= $uid ?>" name="transfer_to" required>
                                        <option value="">Kullanıcı seçin</option>
                                        <?php foreach ($otherUsers as $other): ?>
                                            <option value="<?= (int) $other['id'] ?>"><?= e($other['username']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="table-action danger-link">Kullanıcıyı sil</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
