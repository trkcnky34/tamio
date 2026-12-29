<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeZone;
use Throwable;

/**
 * Tarayıcıdan çalışan kurulum sihirbazı (public/install.php).
 * Harici kaynak kullanmaz; stiller sayfa içindedir.
 */
final class InstallWizard
{
    private Installer $installer;
    private string $root;
    /** @var array<string, mixed> */
    private array $state = [];

    public function __construct(string $root)
    {
        $this->root = rtrim($root, '/');
        $this->installer = new Installer($this->root, (array) ($GLOBALS['config'] ?? []));
    }

    public function run(): void
    {
        $this->startSession();
        if (!isset($_SESSION['tamio_install']) || !is_array($_SESSION['tamio_install'])) {
            $_SESSION['tamio_install'] = [];
        }
        $this->state = &$_SESSION['tamio_install'];
        if (empty($_SESSION['_install_csrf']) || !is_string($_SESSION['_install_csrf'])) {
            $_SESSION['_install_csrf'] = bin2hex(random_bytes(32));
        }

        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
            header('X-Robots-Tag: noindex, nofollow');
            header('X-Frame-Options: DENY');
            header('Referrer-Policy: no-referrer');
            header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
        }

        $step = (string) ($_GET['step'] ?? '1');
        if (!in_array($step, ['1', '2', '3', '4', 'done'], true)) {
            $step = '1';
        }

        if ($step === 'done') {
            $this->renderDone();
            return;
        }
        if ($this->installer->isInstalled()) {
            $this->renderInstalled();
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['_token'] ?? '';
            if (!is_string($token) || !hash_equals((string) $_SESSION['_install_csrf'], $token)) {
                http_response_code(419);
                $this->renderStep($step, ['Oturum doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.'], []);
                return;
            }
            $this->handlePost($step);
            return;
        }
        $this->handleGet($step);
    }

    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $base = base_path();
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (getenv('TRUST_PROXY') === '1' && (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'));
        session_name('tamio_install_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => $base === '' ? '/' : $base,
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => $isHttps,
        ]);
        session_start();
    }

    private function installHref(string $query = ''): string
    {
        $base = rtrim((string) config('base_url', ''), '/');
        return $base . '/install.php' . ($query !== '' ? '?' . $query : '');
    }

    private function redirect(string $step): void
    {
        header('Location: ' . $this->installHref('step=' . $step), true, 303);
        exit;
    }

    private function handleGet(string $step): void
    {
        if ($step === '2' && empty($this->state['key_ok'])) {
            $this->redirect('1');
            return;
        }
        if ($step === '3' && empty($this->state['site'])) {
            $this->redirect(!empty($this->state['key_ok']) ? '2' : '1');
            return;
        }
        if ($step === '4' && empty($this->state['admin'])) {
            $this->redirect(!empty($this->state['site']) ? '3' : '1');
            return;
        }
        $this->renderStep($step, [], []);
    }

    /**
     * @param array<string, mixed> $values
     */
    private function renderStep(string $step, array $errors, array $values): void
    {
        if ($step === '1') {
            $this->renderRequirements($errors);
            return;
        }
        if ($step === '2') {
            $this->renderSite($errors, $values);
            return;
        }
        if ($step === '3') {
            $this->renderAdmin($errors, $values);
            return;
        }
        $this->renderTheme($errors, $values);
    }

    /**
     * @param list<string> $errors
     */
    private function renderRequirements(array $errors): void
    {
        $requirements = $this->installer->requirements();
        $ok = $this->installer->requirementsOk($requirements);
        $baseUrl = (string) config('base_url', '');
        $protection = $this->installer->checkStorageProtection($baseUrl);
        $keyAvailable = false;
        if ($ok && $protection !== 'exposed') {
            $keyAvailable = $this->installer->ensureInstallKey() !== null;
        }

        $html = '<h1>Gereksinimleri kontrol edin</h1>';
        $html .= '<p class="lead">Tamio\'yu kurmadan önce sunucunuzun gerekli özellikleri karşıladığından emin olun. Eksik bir madde varsa nasıl düzelteceğiniz aşağıda yazıyor.</p>';
        $html .= $this->errorBox($errors);

        $html .= '<ul class="check-list">';
        foreach ($requirements as $requirement) {
            $cls = $requirement['ok'] ? 'ok' : 'fail';
            $status = $requirement['ok'] ? 'Hazır' : 'Eksik';
            $html .= '<li class="' . $cls . '">';
            $html .= '<div class="check-head"><strong>' . e($requirement['label']) . '</strong><span class="pill">' . e($status) . '</span></div>';
            $html .= '<p>' . e($requirement['detail']) . '</p>';
            if (!$requirement['ok']) {
                $html .= '<p class="fix"><strong>Nasıl düzeltilir:</strong> ' . e($requirement['fix']) . '</p>';
            }
            $html .= '</li>';
        }
        $html .= '</ul>';

        if ($protection === 'exposed') {
            $this->sendPage('Gereksinimler', '1', $html . '<div class="alert alert-error" role="alert"><strong>Kurulum durduruldu: storage klasörü web\'den açılabiliyor.</strong>'
                . '<p>Kurulum kodu gibi gizli dosyalar bu klasörde tutulur. Bu açıkken kuruluma devam edilmez.</p>'
                . '<p>Nasıl düzeltilir: Hosting panelinden alan adının belge kökünü (Document Root) proje içindeki <code>public</code> klasörü yapın. Belge kökü değişmiyorsa proje kökündeki <code>.htaccess</code> dosyasının yüklendiğinden emin olun (Apache). Nginx kullanıyorsanız <code>nginx.conf.example</code> dosyasındaki ayarı uygulayın. Düzeltince bu sayfayı yenileyin.</p></div>');
            return;
        }

        if (!$ok) {
            $this->sendPage('Gereksinimler', '1', $html . '<div class="alert alert-error" role="alert"><strong>Eksik maddeler var.</strong> Yukarıdaki açıklamaları uygulayın, sonra bu sayfayı yenileyin.</div>');
            return;
        }

        if ($protection === 'unknown') {
            $html .= '<div class="alert alert-warn" role="status"><strong>Koruma testi yapılamadı.</strong> Sunucu kendi adresine bağlanamadı. Devam edebilirsiniz; yine de <code>storage</code> klasörünün web\'den açılmadığından emin olun.</div>';
        }

        if (!$keyAvailable) {
            $html .= '<div class="alert alert-error" role="alert"><strong>Kurulum kodu oluşturulamadı.</strong> <code>storage</code> klasörüne yazma izni verin (775) ve sayfayı yenileyin.</div>';
            $this->sendPage('Gereksinimler', '1', $html);
            return;
        }

        $html .= '<section class="card" aria-labelledby="key-title">';
        $html .= '<h2 id="key-title">Kurulum kodu</h2>';
        $html .= '<p>Kurulumu yalnızca site sahibi başlatabilsin diye bir kod istiyoruz. Kod, hosting dosya yöneticinizdeki <code>storage/install-key.txt</code> dosyasının içinde.</p>';
        $html .= '<p class="hint">Dosyayı açın, içindeki kodu kopyalayıp aşağıya yazın. Kurulum bitince bu dosya kendiliğinden silinir.</p>';
        $html .= '<form method="post" action="' . e($this->installHref('step=1')) . '">';
        $html .= $this->csrfField();
        $html .= '<div class="field"><label for="install_key">Kurulum kodu</label>';
        $html .= '<input id="install_key" name="install_key" type="text" inputmode="text" autocomplete="off" autocapitalize="characters" spellcheck="false" required placeholder="XXXX-XXXX-XXXX"></div>';
        $html .= '<div class="actions"><button type="submit">Devam et</button></div>';
        $html .= '</form></section>';
        $this->sendPage('Gereksinimler', '1', $html);
    }

    /**
     * @param list<string> $errors
     * @param array<string, mixed> $values
     */
    private function renderSite(array $errors, array $values): void
    {
        $saved = is_array($this->state['site'] ?? null) ? $this->state['site'] : [];
        $title = (string) ($values['site_title'] ?? $saved['site_title'] ?? '');
        $url = (string) ($values['site_url'] ?? $saved['site_url'] ?? (string) config('base_url', ''));
        $timezone = (string) ($values['timezone'] ?? $saved['timezone'] ?? (string) config('timezone', 'Europe/Istanbul'));

        $html = '<h1>Site bilgileri</h1>';
        $html .= '<p class="lead">Sitenizin adını, adresini ve saat dilimini yazın.</p>';
        $html .= $this->errorBox($errors);
        $html .= '<form method="post" action="' . e($this->installHref('step=2')) . '" class="card">';
        $html .= $this->csrfField();
        $html .= '<div class="field"><label for="site_title">Site adı</label>';
        $html .= '<input id="site_title" name="site_title" type="text" maxlength="100" required value="' . e($title) . '" placeholder="Örn. Benim Sitem">';
        $html .= '<p class="hint">Tarayıcı sekmesinde ve site başlığında görünür.</p></div>';
        $html .= '<div class="field"><label for="site_url">Site adresi</label>';
        $html .= '<input id="site_url" name="site_url" type="url" required value="' . e($url) . '" placeholder="https://ornek.com">';
        $html .= '<p class="hint">Alt klasördeyse klasörle birlikte yazın: <code>https://ornek.com/tamio</code></p></div>';
        $html .= '<div class="field"><label for="timezone">Saat dilimi</label><select id="timezone" name="timezone" required>';
        foreach (DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC) as $zone) {
            $selected = $zone === $timezone ? ' selected' : '';
            $label = $zone === 'Europe/Istanbul' ? $zone . ' (Türkiye)' : $zone;
            $html .= '<option value="' . e($zone) . '"' . $selected . '>' . e($label) . '</option>';
        }
        $html .= '</select><p class="hint">Yayın tarihleri ve saatleri bu saat dilimine göre gösterilir.</p></div>';
        $html .= '<div class="actions"><a class="back" href="' . e($this->installHref('step=1')) . '">Geri</a><button type="submit">Devam et</button></div>';
        $html .= '</form>';
        $this->sendPage('Site bilgileri', '2', $html);
    }

    /**
     * @param list<string> $errors
     * @param array<string, mixed> $values
     */
    private function renderAdmin(array $errors, array $values): void
    {
        $saved = is_array($this->state['admin'] ?? null) ? $this->state['admin'] : [];
        $username = (string) ($values['admin_username'] ?? $saved['admin_username'] ?? 'admin');
        $email = (string) ($values['admin_email'] ?? $saved['admin_email'] ?? '');

        $html = '<h1>Yönetici hesabı</h1>';
        $html .= '<p class="lead">Yönetim paneline giriş için ilk yönetici hesabınızı oluşturun.</p>';
        $html .= $this->errorBox($errors);
        $html .= '<form method="post" action="' . e($this->installHref('step=3')) . '" class="card">';
        $html .= $this->csrfField();
        $html .= '<div class="field"><label for="admin_username">Kullanıcı adı</label>';
        $html .= '<input id="admin_username" name="admin_username" type="text" maxlength="60" required autocomplete="username" value="' . e($username) . '">';
        $html .= '<p class="hint">3-60 karakter; harf, rakam, nokta, tire ve alt çizgi.</p></div>';
        $html .= '<div class="field"><label for="admin_email">E-posta</label>';
        $html .= '<input id="admin_email" name="admin_email" type="email" maxlength="190" required autocomplete="email" value="' . e($email) . '"></div>';
        $html .= '<div class="field"><label for="admin_password">Şifre</label>';
        $html .= '<input id="admin_password" name="admin_password" type="password" required minlength="10" maxlength="200" autocomplete="new-password">';
        $html .= '<p class="hint">En az 10 karakter. En az bir büyük harf, bir küçük harf ve bir rakam içermeli. Kullanıcı adınızı içermesin.</p></div>';
        $html .= '<div class="field"><label for="admin_password_confirm">Şifre (tekrar)</label>';
        $html .= '<input id="admin_password_confirm" name="admin_password_confirm" type="password" required minlength="10" maxlength="200" autocomplete="new-password"></div>';
        $html .= '<div class="actions"><a class="back" href="' . e($this->installHref('step=2')) . '">Geri</a><button type="submit">Devam et</button></div>';
        $html .= '</form>';
        $this->sendPage('Yönetici hesabı', '3', $html);
    }

    /**
     * @param list<string> $errors
     * @param array<string, mixed> $values
     */
    private function renderTheme(array $errors, array $values): void
    {
        $saved = is_array($this->state['theme'] ?? null) ? $this->state['theme'] : [];
        $selected = (string) ($values['theme'] ?? $saved['theme'] ?? 'default');
        $demo = array_key_exists('demo_content', $values)
            ? (bool) $values['demo_content']
            : (bool) ($saved['demo_content'] ?? true);
        $themes = $this->installer->availableThemes();

        $html = '<h1>Tema ve demo içerik</h1>';
        $html .= '<p class="lead">Sitenizin görünümünü seçin. İsterseniz başlangıçta örnek yazılar ekleyebilirsiniz.</p>';
        $html .= $this->errorBox($errors);
        $html .= '<form method="post" action="' . e($this->installHref('step=4')) . '">';
        $html .= $this->csrfField();
        $html .= '<fieldset class="card theme-fieldset"><legend>Tema</legend><div class="theme-grid">';
        foreach ($themes as $theme) {
            $checked = $theme['slug'] === $selected ? ' checked' : '';
            $html .= '<label class="theme-option">';
            $html .= '<input type="radio" name="theme" value="' . e($theme['slug']) . '"' . $checked . '>';
            $html .= '<span class="theme-body"><strong>' . e($theme['name']) . '</strong>';
            if ($theme['description'] !== '') {
                $html .= '<small>' . e($theme['description']) . '</small>';
            }
            $html .= '<code>' . e($theme['slug']) . '</code></span></label>';
        }
        $html .= '</div></fieldset>';
        $html .= '<div class="card">';
        $html .= '<label class="checkbox"><input type="checkbox" name="demo_content" value="1"' . ($demo ? ' checked' : '') . '> <span>Örnek yazılar ve sayfalar ekle (demo içerik)</span></label>';
        $html .= '<p class="hint">İsterseniz sonra yönetim panelinden bu yazıları silebilirsiniz. İşaretlemezseniz siteniz boş başlar.</p>';
        $html .= '<div class="actions"><a class="back" href="' . e($this->installHref('step=3')) . '">Geri</a><button type="submit">Kurulumu tamamla</button></div>';
        $html .= '</div></form>';
        $this->sendPage('Tema ve demo içerik', '4', $html);
    }

    private function handlePost(string $step): void
    {
        if ($step === '1') {
            $requirements = $this->installer->requirements();
            if (!$this->installer->requirementsOk($requirements)) {
                $this->renderRequirements(['Gereksinimlerden biri eksik. Lütfen yukarıdaki açıklamaları uygulayın.']);
                return;
            }
            $baseUrl = (string) config('base_url', '');
            if ($this->installer->checkStorageProtection($baseUrl) === 'exposed') {
                $this->renderRequirements([]);
                return;
            }
            $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
            $status = $this->installer->keyAttemptStatus($ip);
            if (!$status['allowed']) {
                $minutes = max(1, (int) ceil($status['wait'] / 60));
                $this->renderRequirements(['Çok fazla yanlış deneme yapıldı. Lütfen ' . $minutes . ' dakika sonra tekrar deneyin.']);
                return;
            }
            $this->installer->ensureInstallKey();
            $input = (string) ($_POST['install_key'] ?? '');
            if (!$this->installer->verifyInstallKey($input)) {
                $this->installer->recordKeyFailure($ip);
                $remaining = $this->installer->keyAttemptStatus($ip)['remaining'];
                $message = 'Kurulum kodu yanlış. Kodu storage/install-key.txt dosyasından büyük-küçük harfe dikkat ederek kopyalayın.';
                if ($remaining > 0) {
                    $message .= ' Kalan deneme: ' . $remaining . '.';
                }
                $this->renderRequirements([$message]);
                return;
            }
            $this->installer->clearKeyFailures($ip);
            $this->state['key_ok'] = true;
            session_regenerate_id(true);
            $this->redirect('2');
            return;
        }

        if ($step === '2') {
            if (empty($this->state['key_ok'])) {
                $this->redirect('1');
                return;
            }
            $result = $this->installer->validateSiteInput($_POST);
            if ($result['errors'] !== []) {
                $this->renderSite($result['errors'], $result['values']);
                return;
            }
            $this->state['site'] = $result['values'];
            $this->redirect('3');
            return;
        }

        if ($step === '3') {
            if (empty($this->state['site'])) {
                $this->redirect('1');
                return;
            }
            $result = $this->installer->validateAdminInput($_POST);
            $valuesForForm = ['admin_username' => $result['values']['admin_username'], 'admin_email' => $result['values']['admin_email']];
            if ($result['errors'] !== []) {
                $this->renderAdmin($result['errors'], $valuesForForm);
                return;
            }
            // Şifrenin kendisi saklanmaz; yalnızca sunucu tarafındaki oturumda özeti tutulur.
            $this->state['admin'] = $result['values'];
            $this->redirect('4');
            return;
        }

        if ($step === '4') {
            if (empty($this->state['admin']) || empty($this->state['site'])) {
                $this->redirect('1');
                return;
            }
            $themeResult = $this->installer->validateThemeInput($_POST);
            if ($themeResult['errors'] !== []) {
                $this->renderTheme($themeResult['errors'], array_merge($_POST, ['demo_content' => !empty($_POST['demo_content'])]));
                return;
            }
            $this->state['theme'] = $themeResult['values'];
            $site = $this->state['site'];
            $admin = $this->state['admin'];
            try {
                $result = $this->installer->install([
                    'site_title' => $site['site_title'] ?? '',
                    'site_url' => $site['site_url'] ?? '',
                    'timezone' => $site['timezone'] ?? '',
                    'admin_username' => $admin['admin_username'] ?? '',
                    'admin_email' => $admin['admin_email'] ?? '',
                    'admin_password_hash' => $admin['admin_password_hash'] ?? '',
                    'theme' => $themeResult['values']['theme'],
                    'demo_content' => $themeResult['values']['demo_content'],
                ]);
            } catch (Throwable $error) {
                $message = $error instanceof \InvalidArgumentException
                    ? $error->getMessage()
                    : 'Kurulum tamamlanamadı: ' . $error->getMessage();
                $this->renderTheme([$message . ' Hiçbir değişiklik kaydedilmedi; tekrar deneyebilirsiniz.'], [
                    'theme' => $themeResult['values']['theme'],
                    'demo_content' => $themeResult['values']['demo_content'],
                ]);
                return;
            }
            $this->state = [];
            $_SESSION['tamio_install_done'] = $result;
            session_regenerate_id(true);
            $this->redirect('done');
            return;
        }

        $this->redirect('1');
    }

    private function renderDone(): void
    {
        $result = $_SESSION['tamio_install_done'] ?? null;
        if (!is_array($result)) {
            if ($this->installer->isInstalled()) {
                $this->renderInstalled();
            } else {
                $this->redirect('1');
            }
            return;
        }
        $html = '<h1>Kurulum tamamlandı</h1>';
        $html .= '<div class="alert alert-ok" role="status"><strong>Tamio hazır.</strong> Kurulum kilidi oluşturuldu ve <code>storage/install-key.txt</code> dosyası silindi. Sihirbaz artık açılmaz.</div>';
        $html .= '<div class="card"><h2>Sonraki adımlar</h2><ul class="link-list">';
        $html .= '<li><a href="' . e((string) $result['site_url']) . '">Sitenizi açın</a><span>' . e((string) $result['site_url']) . '</span></li>';
        $html .= '<li><a href="' . e((string) $result['admin_url']) . '">Yönetim paneline girin</a><span>' . e((string) $result['admin_url']) . '</span></li>';
        $html .= '</ul>';
        if (!empty($result['demo_content'])) {
            $html .= '<p>Örnek içerik eklendi: ' . (int) ($result['demo_items'] ?? 0) . ' yazı ve sayfa.</p>';
        } else {
            $html .= '<p>Demo içerik eklenmedi. İlk yazınızı yönetim panelinden oluşturabilirsiniz.</p>';
        }
        $html .= '<p class="hint">Yönetici şifrenizi güvenli bir yerde saklayın. Şifrenizi yönetim panelindeki Hesabım sayfasından değiştirebilirsiniz.</p></div>';
        $html .= '<div class="card"><h2>Zamanlanmış görev adresi</h2>';
        $html .= '<p>Terminal yoksa hostinginizin zamanlanmış görev (cron job) ekranına bu adresi ekleyin. Adres bir gizli anahtar içerir; kimseyle paylaşmayın. Terminal varsa <code>php bin/cron.php</code> komutunu kullanabilirsiniz.</p>';
        $html .= '<p><code class="break">' . e((string) ($result['cron_url'] ?? '')) . '</code></p></div>';
        $this->sendPage('Kurulum tamamlandı', '5', $html);
    }

    private function renderInstalled(): void
    {
        $base = rtrim((string) config('base_url', ''), '/');
        $html = '<h1>Tamio zaten kurulu</h1>';
        $html .= '<p class="lead">Bu sitede kurulum daha önce tamamlanmış. Güvenlik için sihirbaz yeniden çalıştırılamaz.</p>';
        $html .= '<div class="card"><ul class="link-list">';
        $html .= '<li><a href="' . e($base . '/') . '">Siteyi aç</a></li>';
        $html .= '<li><a href="' . e($base . '/admin/login') . '">Yönetim paneline giriş yap</a></li>';
        $html .= '</ul></div>';
        $this->sendPage('Zaten kurulu', '', $html);
    }

    /**
     * @param list<string> $errors
     */
    private function errorBox(array $errors): string
    {
        if ($errors === []) {
            return '';
        }
        $html = '<div class="alert alert-error" role="alert"><ul>';
        foreach ($errors as $error) {
            $html .= '<li>' . e($error) . '</li>';
        }
        return $html . '</ul></div>';
    }

    private function csrfField(): string
    {
        return '<input type="hidden" name="_token" value="' . e((string) $_SESSION['_install_csrf']) . '">';
    }

    private function sendPage(string $title, string $step, string $body): void
    {
        $steps = [
            '1' => 'Gereksinimler',
            '2' => 'Site bilgileri',
            '3' => 'Yönetici',
            '4' => 'Tema',
            '5' => 'Bitti',
        ];
        $nav = '';
        if ($step !== '') {
            $current = (int) $step;
            $nav = '<ol class="steps" aria-label="Kurulum adımları">';
            foreach ($steps as $number => $label) {
                $n = (int) $number;
                $cls = $n < $current ? 'done' : ($n === $current ? 'active' : '');
                $nav .= '<li class="' . $cls . '"' . ($n === $current ? ' aria-current="step"' : '') . '><span>' . $n . '</span>' . e($label) . '</li>';
            }
            $nav .= '</ol>';
        }
        echo '<!DOCTYPE html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . e($title) . ' · Tamio Kurulum</title>';
        echo '<style>' . $this->css() . '</style></head><body>';
        echo '<header class="top"><div class="brand"><span class="brand-mark" aria-hidden="true">T</span><span>Tamio Kurulum</span></div></header>';
        echo '<main class="wrap">' . $nav . $body . '</main>';
        echo '<footer class="foot">Tamio kurulum sihirbazı çalışıyor. Bu sayfa harici kaynak kullanmaz.</footer>';
        echo '</body></html>';
    }

    private function css(): string
    {
        return <<<'CSS'
*,*::before,*::after{box-sizing:border-box}
:root{--bg:#f5f6f2;--surface:#fff;--ink:#16241f;--muted:#52635a;--line:#d6ddd5;--brand:#256b56;--brand-dark:#1b5543;--brand-soft:#e5f2ec;--danger:#a61b1b;--danger-soft:#fcebeb;--warn:#7a5200;--warn-soft:#fff4dc;--ok:#1d6848;--ok-soft:#e4f4ea}
html{-webkit-text-size-adjust:100%}
body{margin:0;background:var(--bg);color:var(--ink);font-family:system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif;font-size:16px;line-height:1.55;overflow-x:hidden}
a{color:var(--brand-dark);text-underline-offset:3px}
:focus-visible{outline:3px solid var(--brand);outline-offset:2px;border-radius:4px}
code{font-family:ui-monospace,SFMono-Regular,Consolas,monospace;font-size:.88em;background:#eef1ec;padding:2px 5px;border-radius:5px;overflow-wrap:anywhere}
.top{padding:18px clamp(14px,4vw,32px);background:var(--surface);border-bottom:1px solid var(--line)}
.brand{display:flex;align-items:center;gap:10px;max-width:800px;margin:0 auto;font-weight:700;font-size:1.05rem;letter-spacing:-.01em}
.brand-mark{display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:9px;background:var(--brand);color:#fff;font-family:Georgia,"Times New Roman",serif;font-size:1rem}
.wrap{max-width:800px;margin:0 auto;padding:clamp(16px,4vw,36px) clamp(14px,4vw,32px) 40px}
h1{font-family:Georgia,"Times New Roman",serif;font-size:clamp(1.55rem,4.5vw,2.15rem);line-height:1.2;letter-spacing:-.02em;margin:0 0 .5rem;overflow-wrap:anywhere}
h2{font-family:Georgia,"Times New Roman",serif;font-size:1.2rem;line-height:1.3;margin:0 0 .6rem}
p{margin:0 0 .85rem;overflow-wrap:anywhere}
.lead{color:var(--muted);max-width:62ch;margin-bottom:1.3rem}
.steps{display:flex;flex-wrap:wrap;gap:6px 8px;list-style:none;margin:0 0 1.4rem;padding:0}
.steps li{display:inline-flex;align-items:center;gap:6px;padding:5px 10px 5px 6px;border:1px solid var(--line);border-radius:999px;background:var(--surface);color:var(--muted);font-size:.82rem;line-height:1.2}
.steps li span{display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;border-radius:50%;background:#e9ede8;color:var(--muted);font-size:.75rem;font-weight:700}
.steps li.active{border-color:var(--brand);color:var(--brand-dark);font-weight:600}
.steps li.active span{background:var(--brand);color:#fff}
.steps li.done{color:var(--ok)}
.steps li.done span{background:var(--ok-soft);color:var(--ok)}
.card{background:var(--surface);border:1px solid var(--line);border-radius:14px;padding:clamp(16px,3.5vw,24px);margin:0 0 1.1rem}
.alert{border-radius:12px;padding:14px 16px;margin:0 0 1.1rem;border:1px solid transparent}
.alert p:last-child,.alert ul:last-child{margin-bottom:0}
.alert ul{margin:0;padding-left:1.2rem}
.alert-error{background:var(--danger-soft);border-color:#efc3c3;color:#711313}
.alert-warn{background:var(--warn-soft);border-color:#f0d9a4;color:#5b3e00}
.alert-ok{background:var(--ok-soft);border-color:#bfe0cb;color:#145236}
.check-list{list-style:none;margin:0 0 1.2rem;padding:0;display:grid;gap:10px}
.check-list li{background:var(--surface);border:1px solid var(--line);border-radius:12px;padding:13px 15px;overflow-wrap:anywhere}
.check-list li.ok{border-left:4px solid var(--ok)}
.check-list li.fail{border-left:4px solid var(--danger)}
.check-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:3px}
.check-list p{margin:0;color:var(--muted);font-size:.93rem}
.check-list .fix{color:var(--ink);margin-top:7px;font-size:.93rem}
.pill{flex:none;font-size:.75rem;font-weight:700;padding:2px 8px;border-radius:999px}
.ok .pill{background:var(--ok-soft);color:var(--ok)}
.fail .pill{background:var(--danger-soft);color:var(--danger)}
.field{margin-bottom:1rem}
label{display:block;font-weight:600;margin-bottom:5px}
input[type=text],input[type=email],input[type=url],input[type=password],select{width:100%;max-width:100%;font:inherit;font-size:1rem;color:var(--ink);background:#fff;border:1px solid #8a9a90;border-radius:10px;padding:11px 12px;min-height:46px}
input[type=text]:focus,input[type=email]:focus,input[type=url]:focus,input[type=password]:focus,select:focus{border-color:var(--brand);outline:3px solid rgba(37,107,86,.22);outline-offset:1px}
.hint{color:var(--muted);font-size:.88rem;margin:5px 0 0}
.actions{display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin-top:1.1rem}
button{font:inherit;font-size:1rem;font-weight:650;color:#fff;background:var(--brand);border:1px solid var(--brand);border-radius:10px;padding:11px 20px;min-height:46px;cursor:pointer}
button:hover{background:var(--brand-dark);border-color:var(--brand-dark)}
.back{display:inline-flex;align-items:center;min-height:44px;padding:8px 6px;color:var(--brand-dark);font-weight:600}
.theme-fieldset{border:0;padding:0;margin:0 0 1.1rem}
.theme-fieldset legend{font-family:Georgia,"Times New Roman",serif;font-size:1.2rem;font-weight:700;margin-bottom:.7rem;padding:0}
.theme-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px}
.theme-option{display:flex;align-items:flex-start;gap:9px;margin:0;padding:12px;border:1px solid var(--line);border-radius:11px;background:var(--surface);cursor:pointer;font-weight:500}
.theme-option:has(input:checked){border-color:var(--brand);background:var(--brand-soft)}
.theme-option input{margin-top:4px;flex:none;accent-color:var(--brand);width:18px;height:18px}
.theme-body{display:flex;flex-direction:column;gap:2px;min-width:0}
.theme-body small{color:var(--muted);font-size:.85rem;overflow-wrap:anywhere}
.theme-body code{align-self:flex-start;font-size:.78rem;margin-top:3px}
.checkbox{display:flex;align-items:flex-start;gap:9px;font-weight:600;cursor:pointer;margin-bottom:.4rem}
.checkbox input{margin-top:4px;width:18px;height:18px;accent-color:var(--brand);flex:none}
.link-list{list-style:none;margin:0;padding:0;display:grid;gap:9px}
.link-list li{display:flex;flex-direction:column;gap:2px;overflow-wrap:anywhere}
.link-list a{font-weight:650}
.link-list span{color:var(--muted);font-size:.9rem}
.break{display:block;padding:10px;white-space:normal;word-break:break-all}
.foot{max-width:800px;margin:0 auto;padding:0 clamp(14px,4vw,32px) 28px;color:var(--muted);font-size:.82rem}
@media (max-width:480px){.actions button{width:100%}.actions .back{width:100%;justify-content:center;order:2}.theme-grid{grid-template-columns:1fr}}
CSS;
    }
}
