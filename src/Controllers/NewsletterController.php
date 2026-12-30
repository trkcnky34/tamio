<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Mailer;
use App\Core\RateLimiter;
use App\Models\Newsletter;

final class NewsletterController
{
    public function show(): void
    {
        view('site/newsletter', [
            'seo' => [
                'title' => 'Bülten',
                'description' => 'Yeni yazılar için bülten aboneliği.',
                'canonical' => url('/bulten'),
                'robots' => 'index,follow',
            ],
            'showSidebar' => false,
            'consentText' => Newsletter::consentText(),
        ]);
    }

    public function subscribe(): void
    {
        verify_csrf();
        if (trim((string) ($_POST['website'] ?? '')) !== '') {
            // Honeypot: botları sessizce reddet.
            flash('success', 'Onay bağlantısı e-posta adresinize gönderildi. Gelen kutunuzu kontrol edin.');
            redirect('/bulten');
            return;
        }
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if (!RateLimiter::attempt('newsletter.subscribe', $ip, 5, 600)) {
            flash('error', 'Çok hızlı gönderdiniz. Lütfen biraz bekleyin.');
            redirect('/bulten');
            return;
        }

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        if ($email === '' || strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            flash('error', 'Geçerli bir e-posta adresi girin.');
            redirect('/bulten');
            return;
        }
        if ((string) ($_POST['consent'] ?? '') !== '1') {
            flash('error', 'KVKK onay metnini kabul etmelisiniz.');
            redirect('/bulten');
            return;
        }

        $consentText = Newsletter::consentText();
        $result = Newsletter::subscribe($email, $consentText, (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($result['status'] === 'confirmed') {
            flash('success', 'Bu e-posta adresi bültene zaten kayıtlı.');
            redirect('/bulten');
            return;
        }

        $link = url('/bulten/onayla?token=' . rawurlencode($result['token']));
        $site = setting('site_title', 'Tamio');
        $body = "Bülten aboneliğinizi tamamlamak için bu bağlantıya tıklayın:\n{$link}\n\n"
            . "Bu isteği siz yapmadıysanız bu e-postayı yok sayabilirsiniz.\n";
        Mailer::send($email, $site . ' bülten aboneliğini onaylayın', $body);
        flash('success', 'Onay bağlantısı e-posta adresinize gönderildi. Gelen kutunuzu kontrol edin.');
        redirect('/bulten');
    }

    public function confirm(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        $subscriber = Newsletter::findByToken($token);
        if ($subscriber === null) {
            $this->message('Bağlantı geçersiz', 'Onay bağlantısı geçersiz veya kullanılmış. Lütfen yeniden abone olmayı deneyin.', 404);
            return;
        }
        if ((string) $subscriber['status'] === 'unsubscribed') {
            $this->message('Abonelik sona ermiş', 'Bu abonelik daha önce sona ermiş. Yeniden abone olmak için bülten sayfasını kullanabilirsiniz.', 200);
            return;
        }
        if ((string) $subscriber['status'] !== 'confirmed') {
            Newsletter::confirm((int) $subscriber['id']);
        }
        $this->message('Abonelik onaylandı', 'E-posta adresiniz bülten listesine eklendi. Teşekkürler!', 200);
    }

    public function unsubscribe(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        $subscriber = Newsletter::findByToken($token);
        if ($subscriber === null) {
            $this->message('Bağlantı geçersiz', 'Ayrılma bağlantısı geçersiz veya kullanılmış.', 404);
            return;
        }
        if ((string) $subscriber['status'] !== 'unsubscribed') {
            Newsletter::unsubscribe((int) $subscriber['id']);
        }
        $this->message('Bülten aboneliğiniz sona erdi', 'Bir daha bülten e-postası almayacaksınız.', 200);
    }

    private function message(string $heading, string $message, int $status): void
    {
        http_response_code($status);
        header('X-Robots-Tag: noindex');
        header('Cache-Control: no-store');
        view('site/newsletter-message', [
            'seo' => ['title' => $heading, 'robots' => 'noindex,nofollow'],
            'showSidebar' => false,
            'heading' => $heading,
            'message' => $message,
        ]);
    }
}
