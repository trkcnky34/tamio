<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\RateLimiter;
use App\Models\Comment;
use App\Models\Post;

final class CommentController
{
    public function submit(string $slug): void
    {
        $post = Post::findBySlug($slug);
        if ($post === null || $post['type'] !== 'post' || $post['status'] !== 'published') {
            http_response_code(404);
            exit;
        }

        verify_csrf();
        if (trim((string) ($_POST['website'] ?? '')) !== '') {
            redirect('/' . $slug);
        }

        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        if (!RateLimiter::attempt('comment', $ip, 5, 300)) {
            flash('error', 'Çok fazla yorum denemesi. Lütfen birkaç dakika sonra tekrar deneyin.');
            redirect('/' . $slug);
        }

        $name = trim((string) ($_POST['author_name'] ?? ''));
        $email = trim((string) ($_POST['author_email'] ?? ''));
        $url = trim((string) ($_POST['author_url'] ?? ''));
        $content = trim((string) ($_POST['content'] ?? ''));
        $parentId = isset($_POST['parent_id']) && $_POST['parent_id'] !== '' ? (int) $_POST['parent_id'] : null;
        if ($parentId !== null) {
            $parent = Comment::find($parentId);
            if ($parent === null || (int) $parent['post_id'] !== (int) $post['id']) {
                $parentId = null;
            }
        }

        if ($name === '' || mb_strlen($name, 'UTF-8') > 80 || $content === '' || mb_strlen($content, 'UTF-8') > 2000) {
            $_SESSION['_old_comment'] = ['author_name' => $name, 'author_email' => $email, 'author_url' => $url, 'content' => $content];
            flash('error', 'Ad ve yorum zorunludur (yorum en fazla 2000 karakter).');
            redirect('/' . $slug);
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $_SESSION['_old_comment'] = ['author_name' => $name, 'author_email' => $email, 'author_url' => $url, 'content' => $content];
            flash('error', 'E-posta adresi geçersiz.');
            redirect('/' . $slug);
        }
        if ($url !== '' && !\App\Core\Security::isSafeUrl($url, ['http', 'https'])) {
            $_SESSION['_old_comment'] = ['author_name' => $name, 'author_email' => $email, 'author_url' => $url, 'content' => $content];
            flash('error', 'Web adresi http:// veya https:// ile başlamalı.');
            redirect('/' . $slug);
        }

        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        unset($_SESSION['_old_comment']);
        $commentId = Comment::create((int) $post['id'], $name, $email, $url, $content, $ip, $parentId);
        $spamScore = 0;
        if (preg_match_all('#https?://#i', $content . ' ' . $url) > 2) {
            $spamScore += 3;
        }
        if (preg_match('/(viagra|casino|crypto|loan|porn)/i', $content)) {
            $spamScore += 5;
        }
        if ($email !== '' && preg_match('/@(mailinator|guerrillamail|tempmail)\./i', $email)) {
            $spamScore += 4;
        }
        if ($spamScore >= 5) {
            Comment::setStatus($commentId, 'spam');
        }
        \App\Core\Plugin::doAction('comment_created', $commentId, [
            'post_id' => (int) $post['id'],
            'post_slug' => (string) $post['slug'],
            'author_name' => $name,
            'author_email' => $email,
            'author_url' => $url,
            'content' => $content,
            'status' => $spamScore >= 5 ? 'spam' : 'pending',
        ]);
        $adminEmail = setting('contact_email', '');
        if ($adminEmail !== '' && filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            \App\Core\Mailer::send($adminEmail, 'Yeni yorum: ' . $post['title'], "Yazar: {$name}\nE-posta: {$email}\n\n{$content}\n\nYönetim: " . url('/admin/yorumlar'), ['reply_to' => $email]);
        }
        flash('success', 'Yorumunuz alındı. Onaylandıktan sonra yayınlanacaktır.');
        redirect('/' . $slug . '#yorumlar');
    }

    // ---- Yönetim ----
    public function adminIndex(): void
    {
        Auth::requireLogin();
        Auth::requireRole('editor');
        $status = isset($_GET['durum']) ? (string) $_GET['durum'] : null;
        if ($status !== null && !in_array($status, ['pending', 'approved', 'spam', 'trash'], true)) {
            $status = null;
        }
        view('admin/comments/index', [
            'pageTitle' => 'Yorumlar',
            'comments' => Comment::all($status),
            'status' => $status,
            'pending' => Comment::countPending(),
        ], 'layouts/admin');
    }

    public function adminUpdate(): void
    {
        Auth::requireLogin();
        Auth::requireRole('editor');
        verify_csrf();
        $id = (int) ($_POST['id'] ?? 0);
        $action = (string) ($_POST['action'] ?? '');
        $comment = Comment::find($id);
        if ($comment === null) {
            flash('error', 'Yorum bulunamadı.');
            redirect('/admin/yorumlar');
        }
        if ($action === 'approve') {
            Comment::setStatus($id, 'approved');
            \App\Core\Plugin::doAction('comment_approved', $id, $comment);
            \App\Models\Webhook::dispatch('comment.approved', ['id' => $id, 'post_id' => $comment['post_id']]);
        } elseif ($action === 'spam') {
            Comment::setStatus($id, 'spam');
        } elseif ($action === 'trash') {
            Comment::setStatus($id, 'trash');
        } elseif ($action === 'restore') {
            Comment::setStatus($id, 'pending');
        } elseif ($action === 'purge') {
            Comment::delete($id);
        } else {
            flash('error', 'Geçersiz işlem.');
            redirect('/admin/yorumlar');
        }
        flash('success', 'Yorum güncellendi.');
        redirect('/admin/yorumlar');
    }
}
