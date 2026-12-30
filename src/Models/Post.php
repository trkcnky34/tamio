<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\PageCache;
use App\Core\Plugin;
use PDO;

final class Post
{
    private const SELECT_FROM = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug, u.username AS author_username, u.display_name AS author_display_name FROM posts p';
    private const CATEGORY_JOIN = ' LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN users u ON u.id = p.author_id';
    private const FTS_JOIN = ' JOIN posts_fts f ON f.rowid = p.id';

    private static function select(bool $fts = false): string
    {
        return self::SELECT_FROM . ($fts ? self::FTS_JOIN : '') . self::CATEGORY_JOIN;
    }

    /** SQL fragment: a published post that is already due (not scheduled for the future). */
    private const DUE = '(p.published_at IS NULL OR p.published_at <= tamio_now())';

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(self::select() . ' WHERE p.id = :id AND p.deleted_at IS NULL LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public static function findBySlug(string $slug, bool $publishedOnly = true): ?array
    {
        $sql = self::select() . ' WHERE p.slug = :slug AND p.deleted_at IS NULL';
        if ($publishedOnly) {
            $sql .= " AND p.status = 'published' AND " . self::DUE;
        }
        $stmt = Database::pdo()->prepare($sql . ' LIMIT 1');
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public static function paginate(
        string $type = 'post',
        int $page = 1,
        int $perPage = 9,
        ?int $categoryId = null,
        ?string $status = 'published',
        ?string $search = null,
        ?int $authorId = null
    ): array {
        $where = ['p.type = :type'];
        $params = [':type' => $type];

        if ($status === 'trash') {
            $where[] = 'p.deleted_at IS NOT NULL';
        } else {
            $where[] = 'p.deleted_at IS NULL';
            if ($status !== null) {
                $where[] = 'p.status = :status';
                $params[':status'] = $status;
                if ($status === 'published') {
                    $where[] = self::DUE;
                }
            }
        }
        if ($categoryId !== null) {
            $where[] = 'p.category_id = :category_id';
            $params[':category_id'] = $categoryId;
        }
        if ($authorId !== null) {
            $where[] = 'p.author_id = :author_id';
            $params[':author_id'] = $authorId;
        }
        $useFts = false;
        if ($search !== null && $search !== '') {
            $safe = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $search);
            $terms = preg_split('/\s+/u', trim((string) $safe), -1, PREG_SPLIT_NO_EMPTY);
            $match = implode(' ', array_map(static fn (string $t): string => '"' . str_replace('"', '', $t) . '"*', $terms));
            if ($match !== '') {
                $where[] = 'f.posts_fts MATCH :match';
                $params[':match'] = $match;
                $useFts = true;
            } else {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $where[] = "(p.title LIKE :search ESCAPE '\\' OR p.excerpt LIKE :search ESCAPE '\\' OR p.content LIKE :search ESCAPE '\\')";
                $params[':search'] = $like;
            }
        }

        $whereSql = implode(' AND ', $where);
        $pdo = Database::pdo();
        $fromSql = $useFts ? 'posts p JOIN posts_fts f ON f.rowid = p.id' : 'posts p';

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM ' . $fromSql . ' WHERE ' . $whereSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $order = $status === 'trash' ? 'p.deleted_at' : ($status === 'published' ? 'COALESCE(p.published_at, p.created_at)' : 'p.updated_at');
        if ($useFts) {
            // Arama sonuçlarını FTS5 bm25 sıralamasına göre önceliklendir (korelasyonlu alt sorgu yerine JOIN).
            $order = 'bm25(f.posts_fts) ASC, ' . $order;
        }
        $offset = max(0, ($page - 1) * $perPage);
        $selectSql = self::select($useFts);

        $sql = $selectSql . ' WHERE ' . $whereSql
            . ' ORDER BY ' . $order . ' DESC, p.id DESC'
            . ' LIMIT :limit OFFSET :offset';
        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return ['items' => $stmt->fetchAll(), 'total' => $total];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function latest(int $limit = 5, string $type = 'post'): array
    {
        $stmt = Database::pdo()->prepare(
            self::select() . " WHERE p.type = :type AND p.status = 'published' AND p.deleted_at IS NULL AND " . self::DUE . "
             ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC LIMIT :limit"
        );
        $stmt->bindValue(':type', $type);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public static function publishedForSitemap(int $limit = 50000): array
    {
        $stmt = Database::pdo()->prepare(
            self::select() . " WHERE p.type = 'post' AND p.status = 'published' AND p.deleted_at IS NULL AND " . self::DUE
            . ' ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC LIMIT :limit'
        );
        $stmt->bindValue(':limit', max(1, min(50000, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public static function allPublished(): array
    {
        $stmt = Database::pdo()->query(
            self::select() . " WHERE p.type = 'post' AND p.status = 'published' AND p.deleted_at IS NULL AND " . self::DUE
            . ' ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC'
        );
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public static function publishedCustom(): array
    {
        $stmt = Database::pdo()->query(
            self::select() . " WHERE p.type NOT IN ('post', 'page') AND p.status = 'published' AND p.deleted_at IS NULL AND " . self::DUE
            . ' ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC'
        );
        return $stmt->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function publishedPages(): array
    {
        $stmt = Database::pdo()->prepare(
            self::select() . " WHERE p.type = 'page' AND p.status = 'published' AND p.deleted_at IS NULL AND " . self::DUE . "
             ORDER BY p.created_at ASC, p.id ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public static function headline(): ?array
    {
        $stmt = Database::pdo()->query(
            self::select() . " WHERE p.type = 'post' AND p.status = 'published' AND p.deleted_at IS NULL AND p.is_headline = 1 AND " . self::DUE
            . ' ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC LIMIT 1'
        );
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function related(int $postId, ?int $categoryId, int $limit = 3): array
    {
        $pdo = Database::pdo();
        $items = [];
        if ($categoryId !== null) {
            $stmt = $pdo->prepare(
                self::select() . " WHERE p.type = 'post' AND p.status = 'published' AND p.deleted_at IS NULL AND " . self::DUE . " AND p.category_id = :category_id AND p.id != :id
                 ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC LIMIT :limit"
            );
            $stmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
            $stmt->bindValue(':id', $postId, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $items = $stmt->fetchAll();
        }
        if (count($items) < $limit) {
            $exclude = array_merge([$postId], array_map(static fn (array $p): int => (int) $p['id'], $items));
            $placeholders = implode(',', array_fill(0, count($exclude), '?'));
            $stmt = $pdo->prepare(
                self::select() . " WHERE p.type = 'post' AND p.status = 'published' AND p.deleted_at IS NULL AND " . self::DUE . " AND p.id NOT IN ($placeholders)
                 ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC LIMIT " . (int) ($limit - count($items))
            );
            $stmt->execute($exclude);
            $items = array_merge($items, $stmt->fetchAll());
        }
        return $items;
    }

    public static function incrementViews(int $id): void
    {
        $stmt = Database::pdo()->prepare('UPDATE posts SET views = views + 1 WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute([':id' => $id]);
    }

    /**
     * @return array{posts:int, pages:int, drafts:int, published:int}
     */
    public static function counts(): array
    {
        $pdo = Database::pdo();
        $row = $pdo->query("SELECT
                SUM(CASE WHEN type = 'post' THEN 1 ELSE 0 END) AS posts,
                SUM(CASE WHEN type = 'page' THEN 1 ELSE 0 END) AS pages,
                SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) AS drafts,
                SUM(CASE WHEN type = 'post' AND status = 'published' AND (published_at IS NULL OR published_at <= tamio_now()) THEN 1 ELSE 0 END) AS published
            FROM posts WHERE deleted_at IS NULL")->fetch();
        return [
            'posts' => (int) ($row['posts'] ?? 0),
            'pages' => (int) ($row['pages'] ?? 0),
            'drafts' => (int) ($row['drafts'] ?? 0),
            'published' => (int) ($row['published'] ?? 0),
        ];
    }

    /** @return array<string, mixed>|null */
    public static function findBySourceUrl(string $url): ?array
    {
        if ($url === '') {
            return null;
        }
        $stmt = Database::pdo()->prepare(self::select() . ' WHERE p.source_url = :url AND p.deleted_at IS NULL LIMIT 1');
        $stmt->execute([':url' => $url]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function uniqueSlug(string $slug, ?int $ignoreId = null): string
    {
        $base = $slug !== '' ? $slug : 'icerik';
        $candidate = $base;
        $i = 2;
        $pdo = Database::pdo();
        while (true) {
            // slug sütunu tüm satırlarda (çöpe taşınanlar dahil) UNIQUE; çakışmayı önlemek için hepsini kontrol et.
            $sql = 'SELECT id FROM posts WHERE slug = :slug';
            $params = [':slug' => $candidate];
            if ($ignoreId !== null) {
                $sql .= ' AND id != :id';
                $params[':id'] = $ignoreId;
            }
            $stmt = $pdo->prepare($sql . ' LIMIT 1');
            $stmt->execute($params);
            if ($stmt->fetch() === false) {
                return $candidate;
            }
            $candidate = $base . '-' . $i;
            $i++;
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function create(array $data): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = Database::pdo()->prepare(
            'INSERT INTO posts (type, title, slug, excerpt, content, category_id, status, featured_image, is_headline,
                seo_title, seo_description, focus_keyword, robots, source_url, created_at, updated_at, published_at, author_id, editor_note)
             VALUES (:type, :title, :slug, :excerpt, :content, :category_id, :status, :featured_image, :is_headline,
                :seo_title, :seo_description, :focus_keyword, :robots, :source_url, :created_at, :updated_at, :published_at, :author_id, :editor_note)'
        );
        $stmt->execute([
            ':type' => $data['type'],
            ':title' => $data['title'],
            ':slug' => $data['slug'],
            ':excerpt' => $data['excerpt'],
            ':content' => $data['content'],
            ':category_id' => $data['category_id'],
            ':status' => $data['status'],
            ':featured_image' => $data['featured_image'],
            ':is_headline' => (int) ($data['is_headline'] ?? 0),
            ':seo_title' => $data['seo_title'],
            ':seo_description' => $data['seo_description'],
            ':focus_keyword' => $data['focus_keyword'] ?? '',
            ':robots' => $data['robots'] ?? '',
            ':source_url' => $data['source_url'] ?? '',
            ':created_at' => $now,
            ':updated_at' => $now,
            ':published_at' => $data['published_at'],
            ':author_id' => $data['author_id'] ?? null,
            ':editor_note' => (string) ($data['editor_note'] ?? ''),
        ]);
        $id = (int) Database::pdo()->lastInsertId();
        PageCache::clearAll();
        Plugin::doAction('post_save', $id, $data, true);
        if (($data['status'] ?? '') === 'published') {
            Plugin::doAction('post_publish', $id, $data);
        }
        return $id;
    }
    /**
     * @param array<string, mixed> $data
     */
    public static function update(int $id, array $data): void
    {
        $oldStatus = null;
        try {
            $statusStmt = Database::pdo()->prepare('SELECT status FROM posts WHERE id = :id LIMIT 1');
            $statusStmt->execute([':id' => $id]);
            $oldStatus = $statusStmt->fetchColumn();
        } catch (\Throwable $ignore) {
            $oldStatus = null;
        }
        $stmt = Database::pdo()->prepare(
            "UPDATE posts SET type = :type, title = :title, slug = :slug, excerpt = :excerpt,
                content = :content, category_id = :category_id, status = :status,
                featured_image = :featured_image, is_headline = :is_headline, seo_title = :seo_title,
                seo_description = :seo_description, focus_keyword = :focus_keyword,
                robots = :robots, editor_note = COALESCE(:editor_note, editor_note), updated_at = :updated_at, published_at = :published_at,
                published_notified_at = CASE
                    WHEN :status != 'published' OR (:published_at IS NOT NULL AND :published_at > :now) THEN NULL
                    ELSE published_notified_at END
             WHERE id = :id"
        );
        $stmt->execute([
            ':type' => $data['type'],
            ':title' => $data['title'],
            ':slug' => $data['slug'],
            ':excerpt' => $data['excerpt'],
            ':content' => $data['content'],
            ':category_id' => $data['category_id'],
            ':status' => $data['status'],
            ':featured_image' => $data['featured_image'],
            ':is_headline' => (int) ($data['is_headline'] ?? 0),
            ':seo_title' => $data['seo_title'],
            ':seo_description' => $data['seo_description'],
            ':focus_keyword' => $data['focus_keyword'] ?? '',
            ':robots' => $data['robots'] ?? '',
            ':updated_at' => date('Y-m-d H:i:s'),
            ':published_at' => $data['published_at'],
            // editor_note verilmezse mevcut not korunur (ör. medya ekleme gibi kısmi güncellemeler).
            ':editor_note' => array_key_exists('editor_note', $data) ? (string) $data['editor_note'] : null,
            ':now' => date('Y-m-d H:i:s'),
            ':id' => $id,
        ]);
        PageCache::clearAll();
        Plugin::doAction('post_save', $id, $data, false);
        if (($data['status'] ?? '') === 'published' && $oldStatus !== 'published') {
            Plugin::doAction('post_publish', $id, $data);
        }
    }

    public static function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM posts WHERE id = :id');
        $stmt->execute([':id' => $id]);
        PageCache::clearAll();
    }

    public static function softDelete(int $id): void
    {
        $stmt = Database::pdo()->prepare('UPDATE posts SET deleted_at = :now, updated_at = :now WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute([':now' => date('Y-m-d H:i:s'), ':id' => $id]);
        PageCache::clearAll();
    }

    public static function restore(int $id): void
    {
        $stmt = Database::pdo()->prepare('UPDATE posts SET deleted_at = NULL, updated_at = :now WHERE id = :id');
        $stmt->execute([':now' => date('Y-m-d H:i:s'), ':id' => $id]);
        PageCache::clearAll();
    }

    /** @return list<int> */
    public static function duePublicationIds(int $limit = 100): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT id FROM posts WHERE status = 'published' AND deleted_at IS NULL
                AND published_notified_at IS NULL AND (published_at IS NULL OR published_at <= tamio_now())
             ORDER BY COALESCE(published_at, created_at) ASC, id ASC LIMIT :limit"
        );
        $stmt->bindValue(':limit', max(1, min(500, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        return array_map(static fn (array $row): int => (int) $row['id'], $stmt->fetchAll());
    }

    public static function markPublicationNotified(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            "UPDATE posts SET published_notified_at = :now
             WHERE id = :id AND status = 'published' AND deleted_at IS NULL
                AND published_notified_at IS NULL AND (published_at IS NULL OR published_at <= tamio_now())"
        );
        $stmt->execute([':now' => date('Y-m-d H:i:s'), ':id' => $id]);
        return $stmt->rowCount() === 1 ? self::find($id) : null;
    }

    /** @return list<array<string, mixed>> */
    public static function scheduled(string $type = 'post', ?int $authorId = null): array
    {
        $sql = self::select() . " WHERE p.type = :type AND p.status = 'published' AND p.deleted_at IS NULL AND p.published_at > tamio_now()";
        $params = [':type' => $type];
        if ($authorId !== null) {
            $sql .= ' AND p.author_id = :author_id';
            $params[':author_id'] = $authorId;
        }
        $sql .= ' ORDER BY p.published_at ASC, p.id DESC';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public static function allForExport(): array
    {
        $rows = Database::pdo()->query('SELECT p.id, p.type, p.title, p.slug, p.excerpt, p.content, p.status, p.featured_image, p.is_headline,
            p.seo_title, p.seo_description, p.focus_keyword, p.robots, p.published_at, c.name AS category_name, u.username AS author_username
            FROM posts p LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN users u ON u.id = p.author_id
            WHERE p.deleted_at IS NULL ORDER BY p.id ASC')->fetchAll();
        $tags = Database::pdo()->prepare('SELECT t.name FROM tags t JOIN post_tags pt ON pt.tag_id = t.id WHERE pt.post_id = :id ORDER BY t.name');
        foreach ($rows as &$row) {
            $tags->execute([':id' => (int) $row['id']]);
            $row['tags'] = array_map('strval', $tags->fetchAll(PDO::FETCH_COLUMN));
            $row['fields'] = \App\Models\ContentType::values((int) $row['id']);
            unset($row['id']);
        }
        unset($row);
        return $rows;
    }

    /** @return list<array<string, mixed>> */
    public static function trashed(string $type = 'post', ?int $authorId = null): array
    {
        $sql = self::select() . ' WHERE p.type = :type AND p.deleted_at IS NOT NULL';
        $params = [':type' => $type];
        if ($authorId !== null) {
            $sql .= ' AND p.author_id = :author_id';
            $params[':author_id'] = $authorId;
        }
        $sql .= ' ORDER BY p.deleted_at DESC, p.id DESC';
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
