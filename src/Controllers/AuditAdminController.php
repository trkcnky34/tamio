<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\AuditLog;
use App\Core\Auth;

final class AuditAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        Auth::requireRole('admin');
    }

    public function index(): void
    {
        $this->render('admin/audit/index', [
            'pageTitle' => 'Denetim Günlüğü',
            'entries' => AuditLog::recent(200),
        ]);
    }

    public function export(): void
    {
        Auth::requireRole('admin');
        $entries = AuditLog::recent(1000);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="audit-log.csv"');
        $out = fopen('php://output', 'w');
        $safeText = static function (mixed $value): mixed {
            if (!is_string($value)) {
                return $value;
            }
            $first = ltrim($value, " \t\r\n");
            return preg_match('/^[=+\-@]/', $first) === 1 ? "'" . $value : $value;
        };
        fputcsv($out, ['id', 'user_id', 'username', 'action', 'target_type', 'target_id', 'detail', 'created_at'], ',', '"', '');
        foreach ($entries as $e) {
            fputcsv($out, [
                $e['id'] ?? '', $e['user_id'] ?? '', $safeText($e['username'] ?? ''),
                $safeText($e['action'] ?? ''), $safeText($e['target_type'] ?? ''), $e['target_id'] ?? '',
                $safeText($e['detail'] ?? ''), $e['created_at'] ?? '',
            ], ',', '"', '');
        }
        fclose($out);
        exit;
    }
}
