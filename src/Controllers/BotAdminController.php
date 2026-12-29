<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Author;
use App\Models\BotRun;
use App\Models\Source;
use App\Services\BotRunner;

final class BotAdminController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        \App\Core\Auth::requireRole('admin');
    }

    public function index(): void
    {
        $this->render('admin/bot/index', [
            'pageTitle' => 'İçerik Botu',
            'runs' => BotRun::latest(20),
            'sources' => Source::all(),
            'authors' => Author::all(),
            'aiConfigured' => \App\Services\AiClient::resolveConfig() !== null,
        ]);
    }

    public function run(): void
    {
        verify_csrf();
        $sourceId = isset($_POST['source_id']) && $_POST['source_id'] !== '' ? (int) $_POST['source_id'] : null;
        $perSource = isset($_POST['per_source']) ? max(1, min(10, (int) $_POST['per_source'])) : 1;
        $autoPublish = isset($_POST['auto_publish']);
        $authorId = isset($_POST['author_id']) && $_POST['author_id'] !== '' ? (int) $_POST['author_id'] : null;

        $summary = BotRunner::run([
            'source_id' => $sourceId,
            'per_source' => $perSource,
            'auto_publish' => $autoPublish,
            'author_id' => $authorId,
        ]);

        if ($summary['status'] === 'error') {
            flash('error', $summary['message']);
        } else {
            flash('success', $summary['message']);
        }
        redirect('/admin/bot');
    }
}
