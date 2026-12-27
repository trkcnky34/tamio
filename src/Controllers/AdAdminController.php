<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Settings;
use App\Models\AdSlot;

final class AdAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        \App\Core\Auth::requireRole('admin');
    }

    public function index(): void
    {
        $this->render('admin/ads/index', [
            'pageTitle' => 'Reklam Alanları',
            'slots' => AdSlot::all(),
            'publisher' => setting('adsense_publisher', ''),
            'placeholder' => setting('ads_placeholder', '0') === '1',
            'adsTxtExtra' => setting('ads_txt_extra', ''),
        ]);
    }

    public function update(): void
    {
        verify_csrf();

        $publisher = trim((string) ($_POST['adsense_publisher'] ?? ''));
        if ($publisher !== '' && preg_match('/^ca-pub-\d{6,20}$/', $publisher) !== 1) {
            flash('error', 'AdSense yayıncı kimliği ca-pub-1234567890123456 biçiminde olmalı.');
            redirect('/admin/reklamlar');
        }
        $extra = trim((string) ($_POST['ads_txt_extra'] ?? ''));
        if (strlen($extra) > 2000) {
            flash('error', 'ads.txt ek satırları çok uzun.');
            redirect('/admin/reklamlar');
        }
        $enabled = is_array($_POST['enabled'] ?? null) ? $_POST['enabled'] : [];
        $slotIds = is_array($_POST['slot'] ?? null) ? $_POST['slot'] : [];
        $heights = is_array($_POST['min_height'] ?? null) ? $_POST['min_height'] : [];
        $customs = is_array($_POST['custom_html'] ?? null) ? $_POST['custom_html'] : [];

        $updates = [];
        foreach (AdSlot::DEFAULTS as $name => $meta) {
            $slotId = trim((string) ($slotIds[$name] ?? ''));
            if ($slotId !== '' && (ctype_digit($slotId) === false || strlen($slotId) > 20)) {
                flash('error', $meta[0] . ' için AdSense reklam birimi kimliği yalnızca rakamlardan oluşmalı.');
                redirect('/admin/reklamlar');
            }
            $customHtml = trim((string) ($customs[$name] ?? ''));
            if (strlen($customHtml) > 6000) {
                flash('error', $meta[0] . ' için özel reklam kodu çok uzun.');
                redirect('/admin/reklamlar');
            }
            $minHeight = max(50, min(600, (int) ($heights[$name] ?? 120)));
            $updates[$name] = [
                'enabled' => isset($enabled[$name]) ? 1 : 0,
                'adsense_slot' => $slotId,
                'min_height' => $minHeight,
                'custom_html' => $customHtml,
            ];
        }
        Settings::setMany([
            'adsense_publisher' => $publisher,
            'ads_placeholder' => isset($_POST['ads_placeholder']) ? '1' : '0',
            'ads_txt_extra' => $extra,
        ]);
        AdSlot::updateMany($updates);

        flash('success', 'Reklam ayarları kaydedildi.');
        redirect('/admin/reklamlar');
    }
}
