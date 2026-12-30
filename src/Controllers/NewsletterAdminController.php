<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Settings;
use App\Models\Newsletter;
use App\Services\NewsletterSender;
use App\Core\AuditLog;

final class NewsletterAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        Auth::requireRole('admin');
    }

    public function index(): void
    {
        $status = (string) ($_GET['durum'] ?? '');
        if (!isset(Newsletter::STATUSES[$status])) {
            $status = '';
        }
        $this->render('admin/newsletter/index', [
            'pageTitle' => 'Bülten',
            'subscribers' => Newsletter::all($status !== '' ? $status : null),
            'statusFilter' => $status,
            'campaigns' => Newsletter::campaigns(),
            'counts' => Newsletter::counts(),
            'consentText' => Newsletter::consentText(),
            'errors' => Newsletter::recentErrors(5),
        ]);
    }

    public function saveSettings(): void
    {
        verify_csrf();
        $consent = trim((string) ($_POST['consent_text'] ?? ''));
        if ($consent === '' || mb_strlen($consent, 'UTF-8') > 500) {
            flash('error', 'Onay metni zorunludur ve en fazla 500 karakter olabilir.');
            redirect('/admin/bulten');
        }
        Settings::set('newsletter_consent_text', $consent);
        flash('success', 'Onay metni güncellendi.');
        redirect('/admin/bulten');
    }

    public function createCampaign(): void
    {
        verify_csrf();
        $subject = trim(strip_tags((string) ($_POST['subject'] ?? '')));
        $body = trim((string) ($_POST['body'] ?? ''));
        if ($subject === '' || mb_strlen($subject, 'UTF-8') > 200) {
            flash('error', 'Konu zorunludur ve en fazla 200 karakter olabilir.');
            redirect('/admin/bulten');
        }
        if ($body === '' || mb_strlen($body, 'UTF-8') > 20000) {
            flash('error', 'Mesaj zorunludur ve en fazla 20000 karakter olabilir.');
            redirect('/admin/bulten');
        }
        $id = Newsletter::createCampaign($subject, $body);
        AuditLog::record('newsletter.campaign_create', 'newsletter_campaign', $id, $subject);
        flash('success', 'Kampanya taslağı oluşturuldu.');
        redirect('/admin/bulten');
    }

    public function send(): void
    {
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $result = NewsletterSender::process($id);
        if (!$result['ok']) {
            flash('error', (string) ($result['error'] ?? 'Kampanya gönderilemedi.'));
            redirect('/admin/bulten');
        }
        AuditLog::record('newsletter.send', 'newsletter_campaign', $id, ($result['status'] ?? '') === 'sent' ? 'tamamlandı' : 'parça gönderildi');
        $summary = 'Parça gönderildi: ' . (int) ($result['sent'] ?? 0) . ' başarılı, ' . (int) ($result['failed'] ?? 0) . ' hatalı.';
        if (($result['status'] ?? '') === 'sent') {
            $summary = 'Kampanya gönderimi tamamlandı: ' . (int) ($result['sent'] ?? 0) . ' başarılı, ' . (int) ($result['failed'] ?? 0) . ' hatalı.';
            flash('success', $summary);
        } else {
            flash((int) ($result['failed'] ?? 0) > 0 ? 'warning' : 'success', $summary . ' Kalan aboneler için sonraki parçayı gönderin.');
        }
        redirect('/admin/bulten');
    }

    public function cancel(): void
    {
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $campaign = Newsletter::findCampaign($id);
        if ($campaign === null) {
            flash('error', 'Kampanya bulunamadı.');
            redirect('/admin/bulten');
        }
        Newsletter::cancelCampaign($id);
        AuditLog::record('newsletter.cancel', 'newsletter_campaign', $id, (string) $campaign['subject']);
        flash('success', 'Kampanya iptal edildi.');
        redirect('/admin/bulten');
    }

    public function deleteSubscriber(): void
    {
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        Newsletter::delete($id);
        flash('success', 'Abone silindi.');
        redirect('/admin/bulten');
    }

    public function export(): void
    {
        $rows = Newsletter::exportRows();
        $fileName = 'bulten-aboneleri-' . date('Ymd') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('X-Robots-Tag: noindex');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'wb');
        if ($out === false) {
            return;
        }
        $safeText = static function (mixed $value): string {
            $value = (string) ($value ?? '');
            $first = ltrim($value, " \t\r\n");
            return preg_match('/^[=+\-@]/', $first) === 1 ? "'" . $value : $value;
        };
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['eposta', 'durum', 'onay_metni', 'kayit_zamani', 'onay_zamani', 'ayrilma_zamani', 'ip'], ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($out, [
                $safeText($row['email']),
                $safeText($row['status']),
                $safeText($row['consent_text']),
                $safeText($row['created_at']),
                $safeText($row['confirmed_at'] ?? ''),
                $safeText($row['unsubscribed_at'] ?? ''),
                $safeText($row['ip']),
            ], ',', '"', '');
        }
        fclose($out);
        exit;
    }
}
