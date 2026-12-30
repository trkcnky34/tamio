<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\HttpClient;
use App\Core\PageCache;
use App\Core\Security;
use App\Core\Settings;
use App\Models\Post;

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

        $detectedMime = '';
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $detected = @finfo_file($finfo, $tmpName);
                if (is_string($detected)) {
                    $detectedMime = $detected;
                }
            }
        } elseif (function_exists('mime_content_type')) {
            $detected = @mime_content_type($tmpName);
            if (is_string($detected)) {
                $detectedMime = $detected;
            }
        }
        if ($detectedMime !== '' && ($mime === '' || !isset($allowed[$detectedMime]) || $detectedMime !== $mime)) {
            return [null, 'Desteklenmeyen görsel türü. JPEG, PNG, WebP veya GIF kullanın.'];
        }
        if (!isset($allowed[$mime])) {
            return [null, 'Desteklenmeyen görsel türü. JPEG, PNG, WebP veya GIF kullanın.'];
        }
        $formatFunctions = ['image/jpeg' => 'imagejpeg', 'image/png' => 'imagepng', 'image/webp' => 'imagewebp', 'image/gif' => 'imagegif'];
        $outputMime = in_array($mime, ['image/jpeg', 'image/png'], true) ? 'image/webp' : $mime;
        if ($outputMime === 'image/webp' && !function_exists('imagewebp')) {
            $outputMime = $mime;
        }
        $outputExt = $outputMime === 'image/webp' ? 'webp' : $allowed[$mime];
        if ((int) $info[0] * (int) $info[1] > 40_000_000) {
            return [null, 'Görsel çözünürlüğü çok büyük.'];
        }
        if (!function_exists('imagecreatefromstring') || !function_exists($formatFunctions[$outputMime])) {
            return [null, 'Sunucuda bu görsel türü için GD desteği yok. Görsel URL alanını kullanın.'];
        }
        $data = file_get_contents($tmpName);
        $image = $data !== false ? @imagecreatefromstring($data) : false;
        if ($image === false) {
            return [null, 'Görsel dosyası açılamadı.'];
        }

        return self::storeImageResource($image, $outputMime, $outputExt);
    }

    /**
     * GD görsel kaynağını özgün ve duyarlı boyutlarla medya klasörüne yazar.
     *
     * @param \GdImage $image
     * @return array{0: string|null, 1: string|null} [yol, hata]
     */
    private static function storeImageResource(\GdImage $image, string $outputMime, string $outputExt): array
    {
        $subDir = date('Y/m');
        $dir = rtrim((string) config('upload_dir'), '/\\') . '/' . $subDir;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return [null, 'Yükleme klasörü oluşturulamadı.'];
        }

        $name = bin2hex(random_bytes(8)) . '.' . $outputExt;
        $destination = $dir . '/' . $name;
        $saved = match ($outputMime) {
            'image/jpeg' => imagejpeg($image, $destination, 85),
            'image/png' => imagepng($image, $destination, 6),
            'image/webp' => imagewebp($image, $destination, 85),
            'image/gif' => imagegif($image, $destination),
            default => false,
        };
        if ($saved !== true) {
            return [null, 'Görsel kaydedilemedi.'];
        }
        @chmod($destination, 0644);

        // Responsive variants for srcset.
        $width = (int) imagesx($image);
        $height = (int) imagesy($image);
        foreach ([320, 640, 960] as $vw) {
            if ($width <= $vw) {
                continue;
            }
            $vh = (int) round($height * ($vw / $width));
            $thumb = imagecreatetruecolor($vw, $vh);
            if ($thumb === false) {
                continue;
            }
            imagecopyresampled($thumb, $image, 0, 0, 0, 0, $vw, $vh, $width, $height);
            $vname = pathinfo($name, PATHINFO_FILENAME) . '-' . $vw . 'w.' . $outputExt;
            $vdest = $dir . '/' . $vname;
            $vsaved = match ($outputMime) {
                'image/jpeg' => imagejpeg($thumb, $vdest, 82),
                'image/png' => imagepng($thumb, $vdest, 6),
                'image/webp' => imagewebp($thumb, $vdest, 82),
                'image/gif' => imagegif($thumb, $vdest),
                default => false,
            };
            if ($vsaved === true) {
                @chmod($vdest, 0644);
            }
        }
        return ['/uploads/' . $subDir . '/' . $name, null];
    }

    /**
     * Uzak görseli HttpClient güvenlik kontrolünden geçirerek indirir, doğrular ve
     * yerel medya klasörüne GD ile yeniden kodlayarak kaydeder.
     *
     * @return array{0: string|null, 1: string|null} [yol, hata]
     */
    public static function importFromUrl(string $url, string $alt = '', string $source = ''): array
    {
        $url = trim($url);
        if ($url === '' || !Security::isSafeUrl($url, ['http', 'https']) || !Security::isSafeExternalUrl($url, ['http', 'https'])) {
            return [null, 'Güvenli olmayan görsel adresi.'];
        }
        $maxImageBytes = 10 * 1024 * 1024;
        $data = HttpClient::get($url, 20, 0, $maxImageBytes);
        if (!is_string($data) || $data === '') {
            return [null, 'Görsel indirilemedi.'];
        }
        if (strlen($data) > $maxImageBytes) {
            return [null, 'Görsel en fazla 10 MB olabilir.'];
        }
        $info = @getimagesizefromstring($data);
        $mime = is_array($info) ? (string) ($info['mime'] ?? '') : '';
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        $detectedMime = '';
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $detected = @finfo_buffer($finfo, $data);
                if (is_string($detected)) {
                    $detectedMime = $detected;
                }
            }
        }
        if ($detectedMime !== '' && ($mime === '' || !isset($allowed[$detectedMime]) || $detectedMime !== $mime)) {
            return [null, 'Desteklenmeyen görsel türü. JPEG, PNG, WebP veya GIF kullanın.'];
        }
        if (!isset($allowed[$mime]) || !is_array($info)) {
            return [null, 'Desteklenmeyen görsel türü. JPEG, PNG, WebP veya GIF kullanın.'];
        }
        if ((int) $info[0] * (int) $info[1] > 40_000_000) {
            return [null, 'Görsel çözünürlüğü çok büyük.'];
        }
        $formatFunctions = ['image/jpeg' => 'imagejpeg', 'image/png' => 'imagepng', 'image/webp' => 'imagewebp', 'image/gif' => 'imagegif'];
        $outputMime = in_array($mime, ['image/jpeg', 'image/png'], true) ? 'image/webp' : $mime;
        if ($outputMime === 'image/webp' && !function_exists('imagewebp')) {
            $outputMime = $mime;
        }
        if (!function_exists('imagecreatefromstring') || !function_exists($formatFunctions[$outputMime])) {
            return [null, 'Sunucuda bu görsel türü için GD desteği yok.'];
        }
        $image = @imagecreatefromstring($data);
        if ($image === false) {
            return [null, 'Görsel dosyası açılamadı.'];
        }
        $outputExt = $outputMime === 'image/webp' ? 'webp' : $allowed[$mime];
        [$path, $error] = self::storeImageResource($image, $outputMime, $outputExt);
        if ($error !== null || $path === null) {
            return [null, $error ?? 'Görsel kaydedilemedi.'];
        }
        try {
            if ($alt !== '') {
                self::setAlt($path, mb_substr($alt, 0, 200, 'UTF-8'));
            }
            if ($source !== '') {
                self::setSource($path, mb_substr($source, 0, 500, 'UTF-8'));
            }
        } catch (\Throwable $ignore) {
        }
        return [$path, null];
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
            if (!$file instanceof \SplFileInfo || !$file->isFile() || $file->isLink()) {
                continue;
            }
            if (preg_match('/-\d+w\.[a-z0-9]+$/i', $file->getFilename()) === 1) {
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
            $source = '';
            try {
                $stmt = Database::pdo()->prepare('SELECT alt_text, source FROM media_meta WHERE path = :p');
                $stmt->execute([':p' => $path]);
                $row = $stmt->fetch();
                if (is_array($row)) {
                    $alt = (string) ($row['alt_text'] ?? '');
                    $source = (string) ($row['source'] ?? '');
                }
            } catch (\Throwable $e) {
            }
            $items[] = [
                'path' => $path,
                'alt' => $alt,
                'source' => $source,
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

    /** @return list<array{path:string,name:string,alt:string,width:int,height:int}> */
    public static function search(string $query, int $limit = 50): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }
        $dir = rtrim((string) config('upload_dir'), '/\\');
        if (!is_dir($dir)) {
            return [];
        }

        $results = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );
        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile() || $file->isLink()
                || preg_match('/-\d+w\.[a-z0-9]+$/i', $file->getFilename()) === 1
                || mb_stripos($file->getFilename(), $query, 0, 'UTF-8') === false) {
                continue;
            }
            $full = $file->getPathname();
            $info = @getimagesize($full);
            if (!is_array($info)) {
                continue;
            }
            $path = '/uploads/' . str_replace('\\', '/', substr($full, strlen($dir) + 1));
            $stmt = Database::pdo()->prepare('SELECT alt_text FROM media_meta WHERE path = :path');
            $stmt->execute([':path' => $path]);
            $results[] = [
                'path' => $path,
                'name' => basename($path),
                'alt' => (string) ($stmt->fetchColumn() ?: ''),
                'width' => (int) $info[0],
                'height' => (int) $info[1],
            ];
            if (count($results) >= max(1, min(100, $limit))) {
                break;
            }
        }
        return $results;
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
        $full = self::managedFilePath($path);
        if ($full === null) {
            return [false, 'Geçersiz görsel yolu.'];
        }
        if (!is_file($full)) {
            return [false, 'Görsel bulunamadı.'];
        }

        $used = self::usedBy($path);
        if ($used !== []) {
            $names = array_map(static fn (array $item): string => $item['title'], $used);
            return [false, 'Bu görsel kullanılıyor: ' . implode(', ', $names) . '.'];
        }

        if (!@unlink($full)) {
            return [false, 'Görsel silinemedi.'];
        }
        self::deleteResponsiveVariants($full);
        return [true, null];
    }

    /**
     * Replace every post reference to an uploaded image and remove the old file.
     *
     * @return array{0: bool, 1: string|null}
     */
    public static function replace(string $oldPath, string $newPath): array
    {
        $oldPath = trim($oldPath);
        $newPath = trim($newPath);
        $oldFile = self::managedFilePath($oldPath);
        $newFile = self::managedFilePath($newPath);
        if ($oldFile === null || $newFile === null || $oldPath === $newPath) {
            return [false, 'Geçersiz görsel yolu.'];
        }
        if (!is_file($oldFile) || !is_file($newFile)) {
            return [false, 'Eski veya yeni görsel bulunamadı.'];
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $updatedAt = date('Y-m-d H:i:s');
            $stmt = $pdo->prepare('UPDATE posts SET featured_image = :new, updated_at = :updated WHERE featured_image = :old');
            $stmt->execute([':new' => $newPath, ':updated' => $updatedAt, ':old' => $oldPath]);
            $stmt = $pdo->prepare('UPDATE posts SET content = REPLACE(content, :old, :new), updated_at = :updated WHERE instr(content, :old) > 0');
            $stmt->execute([':old' => $oldPath, ':new' => $newPath, ':updated' => $updatedAt]);

            $altStmt = $pdo->prepare('SELECT alt_text FROM media_meta WHERE path = :path');
            $altStmt->execute([':path' => $oldPath]);
            $alt = $altStmt->fetchColumn();
            if (is_string($alt) && $alt !== '') {
                self::setAlt($newPath, $alt);
            }
            $pdo->prepare('DELETE FROM media_meta WHERE path = :path')->execute([':path' => $oldPath]);
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Media replace database update failed: ' . $error->getMessage());
            return [false, 'Görsel referansları güncellenemedi.'];
        }

        PageCache::clearAll();
        self::deleteResponsiveVariants($oldFile);
        if (!@unlink($oldFile)) {
            error_log('Media replace: could not delete old managed image ' . $oldFile);
            return [true, 'Görsel referansları güncellendi ancak eski dosya silinemedi.'];
        }
        return [true, null];
    }

    public static function isStoredPath(string $path): bool
    {
        return self::managedFilePath(trim($path)) !== null;
    }

    private static function managedFilePath(string $path): ?string
    {
        if (preg_match('#^/uploads/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.(?:jpe?g|png|webp|gif)$#i', $path) !== 1) {
            return null;
        }
        $base = realpath((string) config('upload_dir'));
        if ($base === false) {
            return null;
        }
        $relative = substr($path, strlen('/uploads/'));
        $candidate = $base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $full = realpath($candidate);
        if ($full === false || !is_file($full)) {
            return null;
        }
        $prefix = rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $inside = DIRECTORY_SEPARATOR === '\\'
            ? str_starts_with(strtolower($full), strtolower($prefix))
            : str_starts_with($full, $prefix);
        return $inside ? $full : null;
    }

    /** @return list<string> */
    private static function responsiveVariants(string $fullPath): array
    {
        $extension = pathinfo($fullPath, PATHINFO_EXTENSION);
        $stem = substr($fullPath, 0, -(strlen($extension) + 1));
        return array_map(static fn (int $width): string => $stem . '-' . $width . 'w.' . $extension, [320, 640, 960]);
    }

    private static function deleteResponsiveVariants(string $fullPath): void
    {
        foreach (self::responsiveVariants($fullPath) as $variant) {
            if (is_file($variant) && !@unlink($variant)) {
                error_log('Media cleanup failed for responsive image ' . $variant);
            }
        }
    }

    /**
     * Görselden dikdörtgen bir alanı kırpıp yeni bir kopya olarak kaydeder; özgün dosya korunur.
     * Oranlar 0-1 arasındadır (x, y, w, h).
     *
     * @return array{0: string|null, 1: string|null} [yeni yol, hata]
     */
    public static function crop(string $path, float $x, float $y, float $w, float $h): array
    {
        $full = self::managedFilePath($path);
        if ($full === null) {
            return [null, 'Geçersiz görsel yolu.'];
        }
        $info = @getimagesize($full);
        if (!is_array($info)) {
            return [null, 'Görsel okunamadı.'];
        }
        $width = (int) $info[0];
        $height = (int) $info[1];
        $mime = (string) ($info['mime'] ?? '');
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if (!isset($allowed[$mime]) || $width < 1 || $height < 1) {
            return [null, 'Desteklenmeyen görsel türü.'];
        }
        if (!is_finite($x) || !is_finite($y) || !is_finite($w) || !is_finite($h)
            || $x < 0 || $y < 0 || $w < 0.05 || $h < 0.05 || $x + $w > 1.0001 || $y + $h > 1.0001) {
            return [null, 'Geçersiz kırpma alanı. Alan görselin en az %5’i olmalı ve dışına taşmamalı.'];
        }
        $cx = (int) round($width * $x);
        $cy = (int) round($height * $y);
        $cw = (int) round($width * $w);
        $ch = (int) round($height * $h);
        $cx = max(0, min($width - 1, $cx));
        $cy = max(0, min($height - 1, $cy));
        $cw = max(1, min($width - $cx, $cw));
        $ch = max(1, min($height - $cy, $ch));
        if ($cw < 8 || $ch < 8) {
            return [null, 'Kırpma alanı çok küçük.'];
        }
        $data = @file_get_contents($full);
        $source = is_string($data) ? @imagecreatefromstring($data) : false;
        if ($source === false) {
            return [null, 'Görsel dosyası açılamadı.'];
        }
        $target = imagecreatetruecolor($cw, $ch);
        if ($target === false) {
            return [null, 'Kırpma görseli oluşturulamadı.'];
        }
        imagecopyresampled($target, $source, 0, 0, $cx, $cy, $cw, $ch, $cw, $ch);
        $outputMime = in_array($mime, ['image/jpeg', 'image/png'], true) ? 'image/webp' : $mime;
        if ($outputMime === 'image/webp' && !function_exists('imagewebp')) {
            $outputMime = $mime;
        }
        $outputExt = $outputMime === 'image/webp' ? 'webp' : $allowed[$mime];
        $result = self::storeImageResource($target, $outputMime, $outputExt);
        PageCache::clearAll();
        return $result;
    }

    public static function setAlt(string $path, string $alt): void
    {
        $stmt = Database::pdo()->prepare('INSERT INTO media_meta (path, alt_text) VALUES (:p, :a) ON CONFLICT(path) DO UPDATE SET alt_text = :a');
        $stmt->execute([':p' => $path, ':a' => $alt]);
    }

    public static function setSource(string $path, string $source): void
    {
        $stmt = Database::pdo()->prepare('INSERT INTO media_meta (path, source) VALUES (:p, :s) ON CONFLICT(path) DO UPDATE SET source = :s');
        $stmt->execute([':p' => $path, ':s' => $source]);
    }

    /** @return array{0:list<string>,1:list<string>} */
    public static function handleUploads(): array
    {
        $paths = [];
        $errors = [];
        $files = $_FILES['files'] ?? null;
        if (!is_array($files)) {
            return [$paths, $errors];
        }
        $count = count($files['name'] ?? []);
        for ($i = 0; $i < $count; $i++) {
            if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $_FILES['featured_image'] = [
                'name' => $files['name'][$i] ?? '',
                'type' => $files['type'][$i] ?? '',
                'tmp_name' => $files['tmp_name'][$i] ?? '',
                'error' => $files['error'][$i] ?? UPLOAD_ERR_OK,
                'size' => $files['size'][$i] ?? 0,
            ];
            [$path, $error] = self::handleUpload();
            if ($error !== null) {
                $errors[] = $error;
            } elseif ($path !== null) {
                $paths[] = $path;
            }
        }
        unset($_FILES['featured_image']);
        return [$paths, $errors];
    }

    public static function addToPost(int $postId, string $path, string $mode): ?string
    {
        $path = trim($path);
        if ($postId <= 0) {
            return 'Yazı seçilmelidir.';
        }
        if (!self::isStoredPath($path)) {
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
            'focus_keyword' => (string) ($post['focus_keyword'] ?? ''),
            'robots' => (string) ($post['robots'] ?? ''),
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
