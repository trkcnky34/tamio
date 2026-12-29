<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\RateLimiter;

final class ContactController
{
    public function show(): void
    {
        view('site/contact', [
            'seo' => ['title' => 'İletişim'],
            'showSidebar' => false,
        ]);
    }

    public function submit(): void
    {
        verify_csrf();
        if (trim((string) ($_POST['website'] ?? '')) !== '') {
            // Honeypot: botları sessizce reddet.
            flash('success', 'Mesajınız alındı.');
            redirect('/iletisim');
            return;
        }
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if (!RateLimiter::attempt('contact.submit', $ip, 5, 600)) {
            flash('error', 'Çok hızlı gönderdiniz. Lütfen biraz bekleyin.');
            redirect('/iletisim');
            return;
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));

        if ($name === '' || $email === '' || $message === '') {
            flash('error', 'Ad, e-posta ve mesaj zorunludur.');
            redirect('/iletisim');
            return;
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            flash('error', 'Geçerli bir e-posta girin.');
            redirect('/iletisim');
            return;
        }

        $stmt = Database::pdo()->prepare(
            'INSERT INTO contact_messages (name, email, subject, message, ip) VALUES (:name, :email, :subject, :message, :ip)'
        );
        $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':subject' => $subject,
            ':message' => $message,
            ':ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        ]);

        flash('success', 'Mesajınız alındı. En kısa sürede dönüş yapacağız.');
        redirect('/iletisim');
    }
}
