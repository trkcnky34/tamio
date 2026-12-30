<?php

declare(strict_types=1);

use App\Core\AuditLog;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Plugin;
use App\Core\View;

/*
 * Test (quiz) eklentisi: [test=ID] kısa koduyla içeriğe çoktan seçmeli test ekler.
 * Çözme POST /test/coz, yönetim /admin/test üzerinden çalışır.
 */

if (!function_exists('tamio_test_db')) {
    function tamio_test_db(): PDO
    {
        static $ready = false;
        $pdo = Database::pdo();
        if (!$ready) {
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS test_quizzes (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    title TEXT NOT NULL,
                    questions TEXT NOT NULL,
                    active INTEGER NOT NULL DEFAULT 1,
                    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
                )'
            );
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS test_results (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    quiz_id INTEGER NOT NULL REFERENCES test_quizzes(id) ON DELETE CASCADE,
                    voter_hash TEXT NOT NULL,
                    score INTEGER NOT NULL DEFAULT 0,
                    total INTEGER NOT NULL DEFAULT 0,
                    answers TEXT NOT NULL DEFAULT \'{}\',
                    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE (quiz_id, voter_hash)
                )'
            );
            $ready = true;
        }
        return $pdo;
    }

    function tamio_test_voter_hash(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        return hash('sha256', $ip . '|' . $ua . '|test');
    }

    function tamio_test_safe_return(string $path): string
    {
        $path = trim($path);
        if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//') || str_contains($path, '\\') || str_contains($path, "\n") || str_contains($path, "\r")) {
            return '/';
        }
        return $path;
    }

    /** @return array<string, mixed>|null */
    function tamio_test_quiz(int $id): ?array
    {
        $stmt = tamio_test_db()->prepare('SELECT * FROM test_quizzes WHERE id = :id AND active = 1 LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @return list<array{question:string, options:list<string>, answer:int}> */
    function tamio_test_questions(array $quiz): array
    {
        $decoded = json_decode((string) ($quiz['questions'] ?? '[]'), true);
        if (!is_array($decoded)) {
            return [];
        }
        $questions = [];
        foreach ($decoded as $item) {
            if (!is_array($item) || !isset($item['question'], $item['options'], $item['answer'])) {
                continue;
            }
            $options = is_array($item['options']) ? array_values(array_map(static fn ($v): string => (string) $v, $item['options'])) : [];
            if ($options === []) {
                continue;
            }
            $questions[] = [
                'question' => (string) $item['question'],
                'options' => $options,
                'answer' => (int) $item['answer'],
            ];
        }
        return $questions;
    }

    /**
     * @param list<array{question:string, options:list<string>, answer:int}> $questions
     * @return array<int, array<int, int>> soru indeksi => seçenek indeksi => sayı
     */
    function tamio_test_stats(PDO $pdo, int $quizId, array $questions): array
    {
        $stats = [];
        foreach ($questions as $qi => $q) {
            $stats[$qi] = array_fill(0, count($q['options']), 0);
        }
        $stmt = $pdo->prepare('SELECT answers FROM test_results WHERE quiz_id = :q');
        $stmt->execute([':q' => $quizId]);
        foreach ($stmt->fetchAll() as $row) {
            $answers = json_decode((string) $row['answers'], true);
            if (!is_array($answers)) {
                continue;
            }
            foreach ($answers as $qi => $opt) {
                $qi = (int) $qi;
                $opt = (int) $opt;
                if (isset($stats[$qi][$opt])) {
                    $stats[$qi][$opt]++;
                }
            }
        }
        return $stats;
    }

    /**
     * @param list<array{question:string, options:list<string>, answer:int}> $questions
     * @param array<int, array<int, int>> $stats
     * @param array<int, int> $chosen
     */
    function tamio_test_chart(array $questions, array $stats, array $chosen = []): string
    {
        $html = '<div class="test-results" role="group" aria-label="Sonuç grafiği">';
        foreach ($questions as $qi => $q) {
            $optionCounts = $stats[$qi] ?? array_fill(0, count($q['options']), 0);
            $total = array_sum($optionCounts);
            $html .= '<div class="test-question-result"><p class="test-result-question"><strong>' . ($qi + 1) . '. ' . e($q['question']) . '</strong></p>';
            foreach ($q['options'] as $oi => $label) {
                $count = (int) ($optionCounts[$oi] ?? 0);
                $pct = $total > 0 ? round(($count / $total) * 100, 1) : 0.0;
                $isCorrect = $oi === $q['answer'];
                $isChosen = isset($chosen[$qi]) && (int) $chosen[$qi] === $oi;
                $classes = 'test-result-row' . ($isCorrect ? ' is-correct' : '') . ($isChosen ? ' is-chosen' : '');
                $html .= '<div class="' . $classes . '">';
                $html .= '<div class="test-result-head"><span class="test-result-label">' . e($label)
                    . ($isCorrect ? ' <em>(doğru cevap)</em>' : '')
                    . ($isChosen ? ' <strong>(sizin cevabınız)</strong>' : '') . '</span>';
                $html .= '<span class="test-result-meta">' . $count . ' kişi · %' . e(number_format($pct, 1, ',', '')) . '</span></div>';
                $html .= '<div class="test-bar-track"><span class="test-bar-fill" style="width:' . e(number_format($pct, 1, '.', '')) . '%"></span></div>';
                $html .= '</div>';
            }
            $html .= '</div>';
        }
        return $html . '</div>';
    }

    function tamio_test_render(int $quizId, string $returnPath): string
    {
        $pdo = tamio_test_db();
        $quiz = tamio_test_quiz($quizId);
        if ($quiz === null) {
            return '';
        }
        $questions = tamio_test_questions($quiz);
        if ($questions === []) {
            return '';
        }
        $stmt = $pdo->prepare('SELECT * FROM test_results WHERE quiz_id = :q AND voter_hash = :v LIMIT 1');
        $stmt->execute([':q' => $quizId, ':v' => tamio_test_voter_hash()]);
        $result = $stmt->fetch();
        $stats = tamio_test_stats($pdo, $quizId, $questions);

        $html = '<div class="test-box" id="test-' . $quizId . '">';
        $html .= '<p class="test-title"><strong>' . e((string) $quiz['title']) . '</strong></p>';
        if ($result !== false) {
            $chosenRaw = json_decode((string) $result['answers'], true);
            $chosen = [];
            if (is_array($chosenRaw)) {
                foreach ($chosenRaw as $k => $v) {
                    $chosen[(int) $k] = (int) $v;
                }
            }
            $html .= '<p class="test-note">Bu testi zaten çözdünüz. Sonucunuz: <strong>' . (int) $result['score'] . ' / ' . (int) $result['total'] . '</strong></p>';
            $html .= tamio_test_chart($questions, $stats, $chosen);
        } else {
            $html .= '<form method="post" action="' . e(url('/test/coz')) . '" class="test-form">' . csrf_field()
                . '<input type="hidden" name="quiz_id" value="' . $quizId . '">'
                . '<input type="hidden" name="return" value="' . e($returnPath) . '">';
            foreach ($questions as $qi => $q) {
                $html .= '<fieldset class="test-question"><legend>' . ($qi + 1) . '. ' . e($q['question']) . '</legend>';
                foreach ($q['options'] as $oi => $label) {
                    $rid = 'test-' . $quizId . '-' . $qi . '-' . $oi;
                    $html .= '<label class="test-option" for="' . e($rid) . '"><input id="' . e($rid) . '" type="radio" name="answers[' . $qi . ']" value="' . $oi . '" required> <span>' . e($label) . '</span></label>';
                }
                $html .= '</fieldset>';
            }
            $html .= '<button type="submit" class="btn btn-primary">Testi gönder</button></form>';
        }
        return $html . '</div>';
    }

    function tamio_test_admin_html(PDO $pdo): string
    {
        $quizzes = $pdo->query('SELECT * FROM test_quizzes ORDER BY id DESC LIMIT 100')->fetchAll();
        $html = '<style>.test-admin-chart{max-width:620px}.test-admin-chart .test-result-row{margin:6px 0}.test-admin-chart .test-result-head{display:flex;justify-content:space-between;gap:12px;font-size:.88rem}.test-admin-chart .test-bar-track{background:#e4e9e3;border-radius:999px;height:9px;overflow:hidden;margin-top:3px}.test-admin-chart .test-bar-fill{display:block;height:100%;background:#287e65;border-radius:999px;min-width:2px}.test-admin-chart .is-correct .test-bar-fill{background:#1c6c56}.test-admin-chart .is-correct .test-result-label{font-weight:600}</style>';
        $html .= '<div class="panel"><h2 class="panel-title">Yeni test</h2>';
        $html .= '<p class="hint">Testi bir yazıya veya sayfaya <code>[test=KİMLİK]</code> kısa koduyla ekleyin (ör. <code>[test=1]</code>). Her satır bir sorudur: <code>Soru | Seçenek 1 | Seçenek 2 | Doğru seçenek numarası</code>. En fazla 20 soru, her soruda 2–10 seçenek. Aynı ziyaretçi testi bir kez çözebilir.</p>';
        $html .= '<form method="post" action="' . e(url('/admin/test/olustur')) . '" class="form-stack">' . csrf_field();
        $html .= '<label class="field-label" for="test-title">Başlık</label><input id="test-title" type="text" name="title" maxlength="200" required>';
        $html .= '<label class="field-label" for="test-questions">Sorular</label><textarea id="test-questions" name="questions" rows="7" required placeholder="2 + 2 kaçtır? | 3 | 4 | 5 | 2"></textarea>';
        $html .= '<div class="form-buttons"><button type="submit" class="btn btn-primary">Testi oluştur</button></div></form></div>';

        $html .= '<div class="panel"><h2 class="panel-title">Testler</h2>';
        if ($quizzes === []) {
            $html .= '<p class="muted">Henüz test yok.</p>';
        } else {
            foreach ($quizzes as $quiz) {
                $qid = (int) $quiz['id'];
                $questions = tamio_test_questions($quiz);
                $stats = tamio_test_stats($pdo, $qid, $questions);
                $resultCount = (int) $pdo->query('SELECT COUNT(*) FROM test_results WHERE quiz_id = ' . $qid)->fetchColumn();
                $html .= '<section class="test-admin-item" style="border-top:1px solid var(--line,#d4dcd4);padding:14px 0">';
                $html .= '<p><strong>#' . $qid . ' · ' . e((string) $quiz['title']) . '</strong> <span class="muted">(' . e((string) $quiz['created_at']) . ')</span></p>';
                $html .= '<p class="hint">Kısa kod: <code>[test=' . $qid . ']</code> · ' . count($questions) . ' soru · ' . $resultCount . ' çözüm</p>';
                $html .= '<div class="test-admin-chart">' . tamio_test_chart($questions, $stats) . '</div>';
                $html .= '<form method="post" action="' . e(url('/admin/test/sil')) . '" class="inline-form" data-confirm="Test ve sonuçları silinsin mi?">' . csrf_field()
                    . '<input type="hidden" name="id" value="' . $qid . '"><button type="submit" class="table-action danger">Sil</button></form>';
                $html .= '</section>';
            }
        }
        return $html . '</div>';
    }
}

if (!class_exists('TamioTest')) {
    final class TamioTest
    {
        public static function solve(): void
        {
            verify_csrf();
            $quizId = (int) ($_POST['quiz_id'] ?? 0);
            $returnPath = tamio_test_safe_return((string) ($_POST['return'] ?? '/'));
            $quiz = tamio_test_quiz($quizId);
            if ($quiz === null) {
                flash('error', 'Test bulunamadı.');
                redirect($returnPath);
            }
            $questions = tamio_test_questions($quiz);
            $rawAnswers = $_POST['answers'] ?? [];
            if (!is_array($rawAnswers)) {
                $rawAnswers = [];
            }
            $answers = [];
            foreach ($questions as $qi => $q) {
                $raw = $rawAnswers[$qi] ?? $rawAnswers[(string) $qi] ?? '';
                $raw = is_int($raw) ? (string) $raw : (is_string($raw) ? trim($raw) : '');
                if ($raw === '' || !ctype_digit($raw) || (int) $raw >= count($q['options'])) {
                    flash('error', 'Lütfen tüm soruları yanıtlayın.');
                    redirect($returnPath . '#test-' . $quizId);
                }
                $answers[$qi] = (int) $raw;
            }
            $pdo = tamio_test_db();
            $voter = tamio_test_voter_hash();
            $exists = $pdo->prepare('SELECT id FROM test_results WHERE quiz_id = :q AND voter_hash = :v LIMIT 1');
            $exists->execute([':q' => $quizId, ':v' => $voter]);
            if ($exists->fetchColumn() !== false) {
                flash('success', 'Bu testi zaten çözdünüz.');
                redirect($returnPath . '#test-' . $quizId);
            }
            $score = 0;
            foreach ($questions as $qi => $q) {
                if ($answers[$qi] === $q['answer']) {
                    $score++;
                }
            }
            $total = count($questions);
            try {
                $stmt = $pdo->prepare('INSERT INTO test_results (quiz_id, voter_hash, score, total, answers, created_at) VALUES (:q, :v, :s, :t, :a, :now)');
                $stmt->execute([
                    ':q' => $quizId,
                    ':v' => $voter,
                    ':s' => $score,
                    ':t' => $total,
                    ':a' => (string) json_encode($answers, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    ':now' => date('Y-m-d H:i:s'),
                ]);
                flash('success', 'Test gönderildi. Sonucunuz: ' . $score . ' / ' . $total);
            } catch (\Throwable $error) {
                flash('success', 'Bu testi zaten çözdünüz.');
            }
            redirect($returnPath . '#test-' . $quizId);
        }

        public static function adminIndex(): void
        {
            Auth::requireRole('admin');
            $html = tamio_test_admin_html(tamio_test_db());
            echo View::partial('layouts/admin', ['pageTitle' => 'Testler', 'content' => $html]);
        }

        public static function create(): void
        {
            Auth::requireRole('admin');
            verify_csrf();
            $title = trim(strip_tags((string) ($_POST['title'] ?? '')));
            if ($title === '' || mb_strlen($title, 'UTF-8') > 200) {
                flash('error', 'Başlık zorunludur ve en fazla 200 karakter olabilir.');
                redirect('/admin/test');
            }
            $lines = preg_split('/\r\n|\r|\n/', (string) ($_POST['questions'] ?? '')) ?: [];
            $questions = [];
            foreach ($lines as $lineNo => $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $parts = array_map(static fn (string $p): string => trim(strip_tags($p)), explode('|', $line));
                if (count($parts) < 4 || count($parts) > 12) {
                    flash('error', 'Satır ' . ($lineNo + 1) . ': soru, en az 2 seçenek ve doğru seçenek numarası "|" ile ayrılmalı.');
                    redirect('/admin/test');
                }
                $correctRaw = array_pop($parts);
                $question = array_shift($parts);
                $options = array_values($parts);
                if ($question === '' || mb_strlen($question, 'UTF-8') > 300 || count($options) < 2 || count($options) > 10) {
                    flash('error', 'Satır ' . ($lineNo + 1) . ': soru ve seçenek sayısı geçersiz.');
                    redirect('/admin/test');
                }
                foreach ($options as &$opt) {
                    if (mb_strlen($opt, 'UTF-8') > 150) {
                        $opt = mb_substr($opt, 0, 150, 'UTF-8');
                    }
                    if ($opt === '') {
                        flash('error', 'Satır ' . ($lineNo + 1) . ': boş seçenek olamaz.');
                        redirect('/admin/test');
                    }
                }
                unset($opt);
                if (!ctype_digit($correctRaw) || (int) $correctRaw < 1 || (int) $correctRaw > count($options)) {
                    flash('error', 'Satır ' . ($lineNo + 1) . ': doğru seçenek numarası 1 ile ' . count($options) . ' arasında olmalı.');
                    redirect('/admin/test');
                }
                $questions[] = [
                    'question' => $question,
                    'options' => $options,
                    'answer' => (int) $correctRaw - 1,
                ];
                if (count($questions) >= 20) {
                    break;
                }
            }
            if ($questions === []) {
                flash('error', 'En az bir soru girin.');
                redirect('/admin/test');
            }
            $pdo = tamio_test_db();
            $stmt = $pdo->prepare('INSERT INTO test_quizzes (title, questions, active, created_at) VALUES (:t, :q, 1, :now)');
            $stmt->execute([
                ':t' => $title,
                ':q' => (string) json_encode($questions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ':now' => date('Y-m-d H:i:s'),
            ]);
            $id = (int) $pdo->lastInsertId();
            AuditLog::record('test.create', 'test_quiz', $id, $title);
            flash('success', 'Test oluşturuldu. Kısa kod: [test=' . $id . ']');
            redirect('/admin/test');
        }

        public static function delete(): void
        {
            Auth::requireRole('admin');
            verify_csrf();
            $id = (int) ($_POST['id'] ?? 0);
            $pdo = tamio_test_db();
            $stmt = $pdo->prepare('DELETE FROM test_quizzes WHERE id = :id');
            $stmt->execute([':id' => $id]);
            AuditLog::record('test.delete', 'test_quiz', $id, '');
            flash('success', 'Test silindi.');
            redirect('/admin/test');
        }
    }
}

Plugin::addAction('head', static function (): void {
    echo '<style id="tamio-test-css">'
        . '.test-box{border:1px solid var(--line,#d4dcd4);border-radius:12px;padding:16px;margin:20px 0;background:var(--surface,transparent)}'
        . '.test-title{margin:0 0 10px}'
        . '.test-form{display:flex;flex-direction:column;gap:12px;align-items:flex-start}'
        . '.test-question{border:0;padding:0;margin:0;min-width:0;width:100%}'
        . '.test-question legend{font-weight:700;margin-bottom:6px;padding:0}'
        . '.test-option{display:flex;align-items:flex-start;gap:8px;cursor:pointer;margin:4px 0}'
        . '.test-option input{margin-top:4px}'
        . '.test-results{display:flex;flex-direction:column;gap:14px;margin-top:8px}'
        . '.test-result-question{margin:0 0 6px}'
        . '.test-result-head{display:flex;justify-content:space-between;gap:12px;font-size:.9rem}'
        . '.test-bar-track{display:block;height:10px;background:rgba(128,128,128,.22);border-radius:999px;overflow:hidden;margin-top:4px}'
        . '.test-bar-fill{display:block;height:100%;background:var(--brand,#287e65);border-radius:999px;min-width:2px}'
        . '.test-result-row.is-correct .test-result-label{font-weight:700}'
        . '.test-result-row.is-chosen .test-result-head{text-decoration:underline;text-decoration-thickness:1px;text-underline-offset:3px}'
        . '.test-note{font-size:.86rem;opacity:.85;margin:0 0 8px}'
        . '</style>' . "\n";
});

Plugin::addFilter('content', static function (string $content): string {
    if (!str_contains($content, '[test')) {
        return $content;
    }
    $base = base_path();
    $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    $returnPath = tamio_test_safe_return($path);
    return (string) preg_replace_callback('/\[test[=\s]+(\d+)\]/', static function (array $m) use ($returnPath): string {
        return tamio_test_render((int) $m[1], $returnPath);
    }, $content);
});

Plugin::addFilter('page_cache', static function (bool $allow, string $template = '', array $data = []): bool {
    if (!$allow) {
        return false;
    }
    foreach (['post', 'page'] as $key) {
        $content = (string) ($data[$key]['content'] ?? '');
        if ($content !== '' && str_contains($content, '[test')) {
            return false;
        }
    }
    return $allow;
});

Plugin::addFilter('admin_menu', static function (array $menu): array {
    $menu[] = ['title' => 'Testler', 'path' => '/admin/test', 'icon' => '✓'];
    return $menu;
});

Plugin::addAction('routes', static function ($router): void {
    if (!$router instanceof \App\Core\Router) {
        return;
    }
    $router->post('/test/coz', [TamioTest::class, 'solve']);
    $router->get('/admin/test', [TamioTest::class, 'adminIndex']);
    $router->post('/admin/test/olustur', [TamioTest::class, 'create']);
    $router->post('/admin/test/sil', [TamioTest::class, 'delete']);
});
