<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;

final class ContactAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        Auth::requireRole('admin');
    }

    public function index(): void
    {
        $stmt = Database::pdo()->query('SELECT * FROM contact_messages ORDER BY id DESC LIMIT 200');
        $messages = $stmt->fetchAll();

        $this->render('admin/messages/index', [
            'pageTitle' => 'İletişim Mesajları',
            'messages' => $messages,
        ]);
    }

    public function delete(string $id): void
    {
        verify_csrf();
        $stmt = Database::pdo()->prepare('DELETE FROM contact_messages WHERE id = :id');
        $stmt->execute([':id' => (int) $id]);
        flash('success', 'Mesaj silindi.');
        redirect('/admin/mesajlar');
    }
}
