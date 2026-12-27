<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Security;
use App\Core\Settings;
use App\Models\Post;
use PDO;

final class Media
{
    /**
     * Mevcut görsel yükleme akışı: dosyayı doğrular ve GD ile yeniden kodlayarak kaydeder.
     *
     * @return array{0: string|null, 1: string|null} [yol, hata]
     */
    public static function handleUpload(): array
    {
        $file = $_FILES['featured_image'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return [null, 'Görsel yüklenemedi.'];
        }
        if ((int) ($file['size'] ?? 0) > (int) config('upload_max_bytes', 5 * 1024 * 1024)) {
            return [null, 'Görsel en fazla 5 MB olabilir.'];
        }
        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            return [null, 'Geçersiz dosya yüklemesi.'];
        }
        $info = @getimagesize($tmpName);
        $mime = is_array($info) ? (string) ($info['mime'] ?? '') : '';
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if (!isset($allowed[$mime])) {
            return [null, 'Desteklenmeyen görsel türü. JPEG, PNG, WebP veya GIF kullanın.'];
        }
        if ((int) $info[0] * (int) $info[1] > 40_000_000) {
            return [null, 'Görsel çözünürlüğü çok büyük.'];
        }
        $formatFunctions = ['image/jpeg' => 'imagejpeg', 'image/png' => 'imagepng', 'image/webp' => 'imagewebp', 'image/gif' => 'imagegif'];
        if (!function_exists('imagecreatefromstring') || !function_exists($formatFunctions[$mime])) {
            return [null, 'Sunucuda bu görsel türü için GD desteği yok. Görsel URL alanını kullanın.'];
        }
        $data = file_get_contents($tmpName);
        $image = $data !== false ? @imagecreatefromstring($data) : false;
        if ($image === false) {
            return [null, 'Görsel dosyası açılamadı.'];
        }

        $subDir = date('Y/m');
        $dir = rtrim((string) config('upload_dir'), '/\\') . '/' . $subDir;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            imagedestroy($image);
            return [null, 'Yükleme klasörü oluşturulamadı.'];
        }

        $name = bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
        $destination = $dir . '/' . $name;

        $saved = match ($mime) {
            'image/jpeg' => imagejpeg($image, $destination, 85),
            'image/png' => imagepng($image, $destination, 6),
            'image/webp' => imagewebp($image, $destination, 85),
            'image/gif' => imagegif($image, $destination),
            default => false,
        };
        if ($saved !== true) {
            imagedestroy($image);
            return [null, 'Görsel kaydedilemedi.'];
        }
        @chmod($destination, 0644);

        // Responsive variants for srcset.
        $width = (int) imagesx($image);
        $height = (int) imagesy($image);
        $variants = [320, 640, 960];
        foreach ($variants as $vw) {
            if ($width <= $vw) {
                continue;
            }
            $vh = (int) round($height * ($vw / $width));
            $thumb = imagecreatetruecolor($vw, $vh);
            if ($thumb === false) {
                continue;
            }
            imagecopyresampled($thumb, $image, 0, 0, 0, 0, $vw, $vh, $width, $height);
            $vname = pathinfo($name, PATHINFO_FILENAME) . '-' . $vw . 'w.' . $allowed[$mime];
            $vdest = $dir . '/' . $vname;
            $vsaved = match ($mime) {
                'image/jpeg' => imagejpeg($thumb, $vdest, 82),
                'image/png' => imagepng($thumb, $vdest, 6),
                'image/webp' => imagewebp($thumb, $vdest, 82),
                'image/gif' => imagegif($thumb, $vdest),
                default => false,
            };
            if ($vsaved === true) {
                @chmod($vdest, 0644);
            }
            imagedestroy($thumb);
        }
        imagedestroy($image);
        return ['/uploads/' . $subDir . '/' . $name, null];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        $dir = rtrim((string) config('upload_dir'), '/\\');
        if (!is_dir($dir)) {
            return [];
        }

        $items = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );
        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile()) {
                continue;
            }
            $full = $file->getPathname();
            $relativeToUploads = str_replace('\\', '/', substr($full, strlen($dir) + 1));
            if ($relativeToUploads === '' || str_contains($relativeToUploads, '..')) {
                continue;
            }
            $path = '/uploads/' . $relativeToUploads;
            $info = @getimagesize($full);
            if (!is_array($info)) {
                continue;
            }
            $usedBy = self::usedBy($path);
            $alt = '';
            try {
                $stmt = Database::pdo()->prepare('SELECT alt_text FROM media_meta WHERE path = :p');
                $stmt->execute([':p' => $path]);
                $row = $stmt->fetch();
                if (is_array($row)) {
                    $alt = (string) ($row['alt_text'] ?? '');
                }
            } catch (\Throwable $e) {
            }
            $items[] = [
                'path' => $path,
                'alt' => $alt,
                'fullPath' => $full,
                'name' => basename($path),
                'size' => (int) $file->getSize(),
                'modified' => (int) $file->getMTime(),
                'width' => (int) ($info[0] ?? 0),
                'height' => (int) ($info[1] ?? 0),
                'mime' => (string) ($info['mime'] ?? ''),
                'used' => $usedBy !== [],
                'usedBy' => $usedBy,
            ];
        }

        usort($items, static fn (array $a, array $b): int => $b['modified'] <=> $a['modified']);
        return $items;
    }

    /**
     * @return list<array{type: string, title: string, id: int|null}>
     */
    public static function usedBy(string $path): array
    {
        $path = trim($path);
        if ($path === '') {
            return [];
        }
        $used = [];

        $rows = Database::pdo()->query(
            'SELECT id, title, type, featured_image, content FROM posts'
        )->fetchAll();
        foreach ($rows as $row) {
            $title = (string) ($row['title'] ?? '');
            $id = isset($row['id']) ? (int) $row['id'] : null;
            $type = (string) ($row['type'] ?? 'post');
            $labelType = $type === 'page' ? 'Sayfa' : 'Yazı';
            $featured = trim((string) ($row['featured_image'] ?? ''));
            $content = (string) ($row['content'] ?? '');
            if (($featured !== '' && str_contains($featured, $path))
                || str_contains($content, $path)) {
                $used[] = ['type' => $labelType, 'title' => $title, 'id' => $id];
            }
        }

        foreach (Settings::all() as $key => $value) {
            if (str_contains((string) $value, $path)) {
                $used[] = ['type' => 'Ayar', 'title' => (string) $key, 'id' => null];
            }
        }

        return $used;
    }

    /**
     * @return array{0: bool, 1: string|null}
     */
    public static function delete(string $path): array
    {
        $path = trim($path);
        if (!str_starts_with($path, '/uploads/')) {
            return [false, 'Geçersiz görsel yolu.'];
        }
        if (str_contains($path, '..') || str_contains($path, '\\')) {
            return [false, 'Geçersiz görsel yolu.'];
        }

        $full = realpath(ROOT_PATH . '/public' . $path);
        $base = realpath((string) config('upload_dir'));
        if ($full === false || $base === false || !is_file($full)) {
            return [false, 'Görsel bulunamadı.'];
        }
        if (!str_starts_with($full, $base . DIRECTORY_SEPARATOR)) {
            return [false, 'Geçersiz görsel yolu.'];
        }

        $used = self::usedBy($path);
        if ($used !== []) {
            $names = array_map(static fn (array $item): string => $item['title'], $used);
            return [false, 'Bu görsel kullanılıyor: ' . implode(', ', $names) . '.'];
        }

        if (!@unlink($full)) {
            return [false, 'Görsel silinemedi.'];
        }
        return [true, null];
    }

    public static function setAlt(string $path, string $alt): void
    {
        $stmt = Database::pdo()->prepare('INSERT INTO media_meta (path, alt_text) VALUES (:p, :a) ON CONFLICT(path) DO UPDATE SET alt_text = :a');
        $stmt->execute([':p' => $path, ':a' => $alt]);
    }

    public static function addToPost(int $postId, string $path, string $mode): ?string
    {
        $path = trim($path);
        if ($postId <= 0) {
            return 'Yazı seçilmelidir.';
        }
        if (!str_starts_with($path, '/uploads/')) {
            return 'Geçersiz görsel yolu.';
        }
        $post = Post::find($postId);
        if ($post === null) {
            return 'Kayıt bulunamadı.';
        }

        $data = [
            'type' => (string) $post['type'],
            'title' => (string) $post['title'],
            'slug' => (string) $post['slug'],
            'excerpt' => (string) $post['excerpt'],
            'content' => (string) $post['content'],
            'category_id' => $post['category_id'] !== null ? (int) $post['category_id'] : null,
            'status' => (string) $post['status'],
            'featured_image' => (string) ($post['featured_image'] ?? ''),
            'seo_title' => (string) $post['seo_title'],
            'seo_description' => (string) $post['seo_description'],
            'published_at' => $post['published_at'] !== null ? (string) $post['published_at'] : null,
        ];

        if ($mode === 'featured') {
            $data['featured_image'] = $path;
        } else {
            $snippet = '<p><img src="' . $path . '" alt=""></p>';
            $data['content'] = Security::sanitizeHtml($data['content'] . "\n" . $snippet);
        }

        Post::update($postId, $data);
        return null;
    }
}
