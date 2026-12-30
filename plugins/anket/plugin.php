<?php

declare(strict_types=1);

use App\Core\AuditLog;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Plugin;
use App\Core\View;

/*
 * Anket eklentisi: [anket=ID] kısa koduyla içeriğe anket ekler.
 * Oy verme POST /anket/oy, yönetim /admin/anket üzerinden çalışır.
 */

if (!function_exists('tamio_anket_db')) {
    function tamio_anket_db(): PDO
    {
        static $ready = false;
        $pdo = Database::pdo();
        if (!$ready) {
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS anket_polls (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    question TEXT NOT NULL,
                    options TEXT NOT NULL,
                    active INTEGER NOT NULL DEFAULT 1,
                    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
                )'
            );
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS anket_votes (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    poll_id INTEGER NOT NULL REFERENCES anket_polls(id) ON DELETE CASCADE,
                    option_index INTEGER NOT NULL,
                    voter_hash TEXT NOT NULL,
                    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE (poll_id, voter_hash)
                )'
            );
            $ready = true;
        }
        return $pdo;
    }

    function tamio_anket_voter_hash(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        return hash('sha256', $ip . '|' . $ua . '|anket');
    }

    function tamio_anket_safe_return(string $path): string
    {
        $path = trim($path);
        if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//') || str_contains($path, '\\') || str_contains($path, "\n") || str_contains($path, "\r")) {
            return '/';
        }
        return $path;
    }

    /** @return array<string, mixed>|null */
    function tamio_anket_poll(int $id): ?array
    {
        $stmt = tamio_anket_db()->prepare('SELECT * FROM anket_polls WHERE id = :id AND active = 1 LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @return list<string> */
    function tamio_anket_options(array $poll): array
    {
        $decoded = json_decode((string) ($poll['options'] ?? '[]'), true);
        if (!is_array($decoded)) {
            return [];
        }
        return array_values(array_map(static fn ($v): string => (string) $v, $decoded));
    }

    /** @return array<int, int> */
    function tamio_anket_counts(PDO $pdo, int $pollId, int $optionCount): array
    {
        $counts = array_fill(0, max(0, $optionCount), 0);
        $stmt = $pdo->prepare('SELECT option_index, COUNT(*) AS c FROM anket_votes WHERE poll_id = :p GROUP BY option_index');
        $stmt->execute([':p' => $pollId]);
        foreach ($stmt->fetchAll() as $row) {
            $idx = (int) $row['option_index'];
            if (isset($counts[$idx])) {
                $counts[$idx] = (int) $row['c'];
            }
        }
        return $counts;
    }

    /** @param list<string> $options @param array<int, int> $counts */
    function tamio_anket_chart(array $options, array $counts, int $total, ?int $chosen = null): string
    {
        $html = '<div class="anket-results" role="group" aria-label="Sonuç grafiği">';
        foreach ($options as $i => $label) {
            $count = (int) ($counts[$i] ?? 0);
            $pct = $total > 0 ? round(($count / $total) * 100, 1) : 0.0;
            $html .= '<div class="anket-result-row' . ($chosen === $i ? ' is-chosen' : '') . '">';
            $html .= '<div class="anket-result-head"><span class="anket-result-label">' . e((string) $label) . '</span>';
            $html .= '<span class="anket-result-meta">' . $count . ' oy · %' . e(number_format($pct, 1, ',', '')) . '</span></div>';
            $html .= '<div class="anket-bar-track"><span class="anket-bar-fill" style="width:' . e(number_format($pct, 1, '.', '')) . '%"></span></div>';
            $html .= '</div>';
        }
        $html .= '<p class="anket-total">Toplam ' . $total . ' oy</p></div>';
        return $html;
    }

    function tamio_anket_render(int $pollId, string $returnPath): string
    {
        $pdo = tamio_anket_db();
        $poll = tamio_anket_poll($pollId);
        if ($poll === null) {
            return '';
        }
        $options = tamio_anket_options($poll);
        if (count($options) < 2) {
            return '';
        }
        $stmt = $pdo->prepare('SELECT option_index FROM anket_votes WHERE poll_id = :p AND voter_hash = :v LIMIT 1');
        $stmt->execute([':p' => $pollId, ':v' => tamio_anket_voter_hash()]);
        $chosen = $stmt->fetchColumn();
        $counts = tamio_anket_counts($pdo, $pollId, count($options));
        $total = array_sum($counts);

        $html = '<div class="anket-box" id="anket-' . $pollId . '">';
        $html .= '<p class="anket-question"><strong>' . e((string) $poll['question']) . '</strong></p>';
        if ($chosen !== false) {
            $html .= '<p class="anket-note">Bu ankette oy kullandınız.</p>' . tamio_anket_chart($options, $counts, $total, (int) $chosen);
        } else {
            $html .= '<form method="post" action="' . e(url('/anket/oy')) . '" class="anket-form">' . csrf_field()
                . '<input type="hidden" name="poll_id" value="' . $pollId . '">'
                . '<input type="hidden" name="return" value="' . e($returnPath) . '">';
            foreach ($options as $i => $label) {
                $rid = 'anket-' . $pollId . '-' . $i;
                $html .= '<label class="anket-option" for="' . e($rid) . '"><input id="' . e($rid) . '" type="radio" name="option" value="' . $i . '" required> <span>' . e($label) . '</span></label>';
            }
            $html .= '<button type="submit" class="btn btn-primary">Oy ver</button></form>';
        }
        return $html . '</div>';
    }

    function tamio_anket_admin_html(PDO $pdo): string
    {
        $polls = $pdo->query('SELECT * FROM anket_polls ORDER BY id DESC LIMIT 100')->fetchAll();
        $html = '<style>.anket-admin-chart{max-width:560px}.anket-admin-chart .anket-bar-track{background:#e4e9e3;border-radius:999px;height:10px;overflow:hidden;margin-top:4px}.anket-admin-chart .anket-bar-fill{display:block;height:100%;background:#287e65;border-radius:999px}.anket-admin-chart .anket-result-row{margin:8px 0}.anket-admin-chart .anket-result-head{display:flex;justify-content:space-between;gap:12px;font-size:.9rem}.anket-admin-chart .anket-total{font-size:.8rem;opacity:.75;margin:6px 0 0}</style>';
        $html .= '<div class="panel"><h2 class="panel-title">Yeni anket</h2>';
        $html .= '<p class="hint">Anketi bir yazıya veya sayfaya <code>[anket=KİMLİK]</code> kısa koduyla ekleyin (ör. <code>[anket=1]</code>). Aynı ziyaretçi bir ankette yalnızca bir kez oy verebilir.</p>';
        $html .= '<form method="post" action="' . e(url('/admin/anket/olustur')) . '" class="form-stack">' . csrf_field();
        $html .= '<label class="field-label" for="anket-question">Soru</label><input id="anket-question" type="text" name="question" maxlength="300" required>';
        $html .= '<label class="field-label" for="anket-options">Seçenekler (her satıra bir seçenek, en az 2 en fazla 10)</label><textarea id="anket-options" name="options" rows="5" required></textarea>';
        $html .= '<div class="form-buttons"><button type="submit" class="btn btn-primary">Anketi oluştur</button></div></form></div>';

        $html .= '<div class="panel"><h2 class="panel-title">Anketler</h2>';
        if ($polls === []) {
            $html .= '<p class="muted">Henüz anket yok.</p>';
        } else {
            foreach ($polls as $poll) {
                $pid = (int) $poll['id'];
                $options = tamio_anket_options($poll);
                $counts = tamio_anket_counts($pdo, $pid, count($options));
                $total = array_sum($counts);
                $html .= '<section class="anket-admin-item" style="border-top:1px solid var(--line,#d4dcd4);padding:14px 0">';
                $html .= '<p><strong>#' . $pid . ' · ' . e((string) $poll['question']) . '</strong> <span class="muted">(' . e((string) $poll['created_at']) . ')</span></p>';
                $html .= '<p class="hint">Kısa kod: <code>[anket=' . $pid . ']</code></p>';
                $html .= '<div class="anket-admin-chart">' . tamio_anket_chart($options, $counts, $total) . '</div>';
                $html .= '<form method="post" action="' . e(url('/admin/anket/sil')) . '" class="inline-form" data-confirm="Anket ve oyları silinsin mi?">' . csrf_field()
                    . '<input type="hidden" name="id" value="' . $pid . '"><button type="submit" class="table-action danger">Sil</button></form>';
                $html .= '</section>';
            }
        }
        return $html . '</div>';
    }
}

if (!class_exists('TamioAnket')) {
    final class TamioAnket
    {
        public static function vote(): void
        {
            verify_csrf();
            $pollId = (int) ($_POST['poll_id'] ?? 0);
            $returnPath = tamio_anket_safe_return((string) ($_POST['return'] ?? '/'));
            $optionRaw = $_POST['option'] ?? '';
            $optionRaw = is_int($optionRaw) ? (string) $optionRaw : (is_string($optionRaw) ? trim($optionRaw) : '');
            $poll = tamio_anket_poll($pollId);
            if ($poll === null) {
                flash('error', 'Anket bulunamadı.');
                redirect($returnPath);
            }
            $options = tamio_anket_options($poll);
            if ($optionRaw === '' || !ctype_digit($optionRaw) || (int) $optionRaw >= count($options)) {
                flash('error', 'Geçersiz seçenek.');
                redirect($returnPath);
            }
            $option = (int) $optionRaw;
            $pdo = tamio_anket_db();
            $voter = tamio_anket_voter_hash();
            $exists = $pdo->prepare('SELECT id FROM anket_votes WHERE poll_id = :p AND voter_hash = :v LIMIT 1');
            $exists->execute([':p' => $pollId, ':v' => $voter]);
            if ($exists->fetchColumn() !== false) {
                flash('success', 'Bu ankette zaten oy kullandınız.');
                redirect($returnPath . '#anket-' . $pollId);
            }
            try {
                $stmt = $pdo->prepare('INSERT INTO anket_votes (poll_id, option_index, voter_hash, created_at) VALUES (:p, :o, :v, :now)');
                $stmt->execute([':p' => $pollId, ':o' => $option, ':v' => $voter, ':now' => date('Y-m-d H:i:s')]);
                flash('success', 'Oyunuz kaydedildi.');
            } catch (\Throwable $error) {
                // Eşzamanlı ikinci istekte UNIQUE kısıtı devreye girer.
                flash('success', 'Bu ankette zaten oy kullandınız.');
            }
            redirect($returnPath . '#anket-' . $pollId);
        }

        public static function adminIndex(): void
        {
            Auth::requireRole('admin');
            $html = tamio_anket_admin_html(tamio_anket_db());
            echo View::partial('layouts/admin', ['pageTitle' => 'Anketler', 'content' => $html]);
        }

        public static function create(): void
        {
            Auth::requireRole('admin');
            verify_csrf();
            $question = trim(strip_tags((string) ($_POST['question'] ?? '')));
            if ($question === '' || mb_strlen($question, 'UTF-8') > 300) {
                flash('error', 'Soru zorunludur ve en fazla 300 karakter olabilir.');
                redirect('/admin/anket');
            }
            $lines = preg_split('/\r\n|\r|\n/', (string) ($_POST['options'] ?? '')) ?: [];
            $options = [];
            foreach ($lines as $line) {
                $line = trim(strip_tags($line));
                if ($line === '') {
                    continue;
                }
                if (mb_strlen($line, 'UTF-8') > 150) {
                    $line = mb_substr($line, 0, 150, 'UTF-8');
                }
                $options[] = $line;
            }
            $options = array_values(array_unique($options));
            if (count($options) < 2 || count($options) > 10) {
                flash('error', 'Anket için 2 ile 10 arasında seçenek girin.');
                redirect('/admin/anket');
            }
            $pdo = tamio_anket_db();
            $stmt = $pdo->prepare('INSERT INTO anket_polls (question, options, active, created_at) VALUES (:q, :o, 1, :now)');
            $stmt->execute([
                ':q' => $question,
                ':o' => (string) json_encode($options, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ':now' => date('Y-m-d H:i:s'),
            ]);
            $id = (int) $pdo->lastInsertId();
            AuditLog::record('anket.create', 'anket_poll', $id, $question);
            flash('success', 'Anket oluşturuldu. Kısa kod: [anket=' . $id . ']');
            redirect('/admin/anket');
        }

        public static function delete(): void
        {
            Auth::requireRole('admin');
            verify_csrf();
            $id = (int) ($_POST['id'] ?? 0);
            $pdo = tamio_anket_db();
            $stmt = $pdo->prepare('DELETE FROM anket_polls WHERE id = :id');
            $stmt->execute([':id' => $id]);
            AuditLog::record('anket.delete', 'anket_poll', $id, '');
            flash('success', 'Anket silindi.');
            redirect('/admin/anket');
        }
    }
}

Plugin::addAction('head', static function (): void {
    echo '<style id="tamio-anket-css">'
        . '.anket-box{border:1px solid var(--line,#d4dcd4);border-radius:12px;padding:16px;margin:20px 0;background:var(--surface,transparent)}'
        . '.anket-question{margin:0 0 10px}'
        . '.anket-form{display:flex;flex-direction:column;gap:8px;align-items:flex-start}'
        . '.anket-option{display:flex;align-items:flex-start;gap:8px;cursor:pointer}'
        . '.anket-option input{margin-top:4px}'
        . '.anket-results{display:flex;flex-direction:column;gap:8px;margin-top:8px}'
        . '.anket-result-head{display:flex;justify-content:space-between;gap:12px;font-size:.9rem}'
        . '.anket-bar-track{display:block;height:10px;background:rgba(128,128,128,.22);border-radius:999px;overflow:hidden;margin-top:4px}'
        . '.anket-bar-fill{display:block;height:100%;background:var(--brand,#287e65);border-radius:999px;min-width:2px}'
        . '.anket-result-row.is-chosen .anket-result-label{font-weight:700}'
        . '.anket-note,.anket-total{font-size:.82rem;opacity:.8;margin:4px 0 0}'
        . '</style>' . "\n";
});

Plugin::addFilter('content', static function (string $content): string {
    if (!str_contains($content, '[anket')) {
        return $content;
    }
    $base = base_path();
    $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    $returnPath = tamio_anket_safe_return($path);
    return (string) preg_replace_callback('/\[anket[=\s]+(\d+)\]/', static function (array $m) use ($returnPath): string {
        return tamio_anket_render((int) $m[1], $returnPath);
    }, $content);
});

Plugin::addFilter('page_cache', static function (bool $allow, string $template = '', array $data = []): bool {
    if (!$allow) {
        return false;
    }
    foreach (['post', 'page'] as $key) {
        $content = (string) ($data[$key]['content'] ?? '');
        if ($content !== '' && str_contains($content, '[anket')) {
            return false;
        }
    }
    return $allow;
});

Plugin::addFilter('admin_menu', static function (array $menu): array {
    $menu[] = ['title' => 'Anketler', 'path' => '/admin/anket', 'icon' => '◫'];
    return $menu;
});

Plugin::addAction('routes', static function ($router): void {
    if (!$router instanceof \App\Core\Router) {
        return;
    }
    $router->post('/anket/oy', [TamioAnket::class, 'vote']);
    $router->get('/admin/anket', [TamioAnket::class, 'adminIndex']);
    $router->post('/admin/anket/olustur', [TamioAnket::class, 'create']);
    $router->post('/admin/anket/sil', [TamioAnket::class, 'delete']);
});
