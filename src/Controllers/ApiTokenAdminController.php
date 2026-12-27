<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;

final class ApiTokenAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        Auth::requireRole('admin');
    }

    public function index(): void
    {
        $tokens = Database::pdo()->query('SELECT id, name, last_used_at, created_at FROM api_tokens ORDER BY id DESC')->fetchAll();
        $this->render('admin/api-tokens/index', [
            'pageTitle' => 'API Tokenleri',
            'tokens' => $tokens,
            'newToken' => $_SESSION['_new_api_token'] ?? null,
        ]);
        unset($_SESSION['_new_api_token']);
    }

    public function create(): void
    {
        verify_csrf();
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            flash('error', 'Token adı zorunludur.');
            redirect('/admin/api-tokenler');
        }
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $user = Auth::user();
        $stmt = Database::pdo()->prepare('INSERT INTO api_tokens (user_id, name, token_hash) VALUES (:uid, :name, :hash)');
        $stmt->execute([':uid' => (int) $user['id'], ':name' => $name, ':hash' => $hash]);
        $_SESSION['_new_api_token'] = $token;
        flash('success', 'Token oluşturuldu. Bu değeri kaydedin, bir daha gösterilmeyecek.');
        redirect('/admin/api-tokenler');
    }

    public function revoke(): void
    {
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = Database::pdo()->prepare('DELETE FROM api_tokens WHERE id = :id');
        $stmt->execute([':id' => $id]);
        flash('success', 'Token iptal edildi.');
        redirect('/admin/api-tokenler');
    }
}
