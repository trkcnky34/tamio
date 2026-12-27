<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class Post
{
    private const SELECT = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug
        FROM posts p LEFT JOIN categories c ON c.id = p.category_id';

    /** SQL fragment: a published post that is already due (not scheduled for the future). */
    private const DUE = "(p.published_at IS NULL OR p.published_at <= datetime('now'))";

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(self::SELECT . ' WHERE p.id = :id AND p.deleted_at IS NULL LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public static function findBySlug(string $slug, bool $publishedOnly = true): ?array
    {
        $sql = self::SELECT . ' WHERE p.slug = :slug AND p.deleted_at IS NULL';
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
        if ($search !== null && $search !== '') {
            $safe = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $search);
            $terms = preg_split('/\s+/u', trim((string) $safe), -1, PREG_SPLIT_NO_EMPTY);
            $match = implode(' ', array_map(static fn (string $t): string => '"' . str_replace('"', '', $t) . '"*', $terms));
            if ($match !== '') {
                $where[] = 'p.id IN (SELECT rowid FROM posts_fts WHERE posts_fts MATCH :match)';
                $params[':match'] = $match;
            } else {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $where[] = "(p.title LIKE :search ESCAPE '\\' OR p.excerpt LIKE :search ESCAPE '\\' OR p.content LIKE :search ESCAPE '\\')";
                $params[':search'] = $like;
            }
        }

        $whereSql = implode(' AND ', $where);
        $pdo = Database::pdo();

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM posts p WHERE ' . $whereSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $order = $status === 'trash' ? 'p.deleted_at' : ($status === 'published' ? 'COALESCE(p.published_at, p.created_at)' : 'p.updated_at');
        $offset = max(0, ($page - 1) * $perPage);

        $sql = self::SELECT . ' WHERE ' . $whereSql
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
            self::SELECT . " WHERE p.type = :type AND p.status = 'published' AND p.deleted_at IS NULL AND " . self::DUE . "
             ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC LIMIT :limit"
        );
        $stmt->bindValue(':type', $type);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function publishedPages(): array
    {
        $stmt = Database::pdo()->prepare(
            self::SELECT . " WHERE p.type = 'page' AND p.status = 'published' AND p.deleted_at IS NULL AND " . self::DUE . "
             ORDER BY p.created_at ASC, p.id ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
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
                self::SELECT . " WHERE p.type = 'post' AND p.status = 'published' AND p.deleted_at IS NULL AND " . self::DUE . " AND p.category_id = :category_id AND p.id != :id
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
                self::SELECT . " WHERE p.type = 'post' AND p.status = 'published' AND p.deleted_at IS NULL AND " . self::DUE . " AND p.id NOT IN ($placeholders)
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
                SUM(CASE WHEN status = 'published' AND (published_at IS NULL OR published_at <= datetime('now')) THEN 1 ELSE 0 END) AS published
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
        $stmt = Database::pdo()->prepare(self::SELECT . ' WHERE p.source_url = :url AND p.deleted_at IS NULL LIMIT 1');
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
            'INSERT INTO posts (type, title, slug, excerpt, content, category_id, status, featured_image,
                seo_title, seo_description, focus_keyword, robots, source_url, created_at, updated_at, published_at, author_id)
             VALUES (:type, :title, :slug, :excerpt, :content, :category_id, :status, :featured_image,
                :seo_title, :seo_description, :focus_keyword, :robots, :source_url, :created_at, :updated_at, :published_at, :author_id)'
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
            ':seo_title' => $data['seo_title'],
            ':seo_description' => $data['seo_description'],
            ':focus_keyword' => $data['focus_keyword'] ?? '',
            ':robots' => $data['robots'] ?? '',
            ':source_url' => $data['source_url'] ?? '',
            ':created_at' => $now,
            ':updated_at' => $now,
            ':published_at' => $data['published_at'],
            ':author_id' => $data['author_id'] ?? null,
        ]);
        return (int) Database::pdo()->lastInsertId();
    }
    /**
     * @param array<string, mixed> $data
     */
    public static function update(int $id, array $data): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE posts SET type = :type, title = :title, slug = :slug, excerpt = :excerpt,
                content = :content, category_id = :category_id, status = :status,
                featured_image = :featured_image, seo_title = :seo_title,
                seo_description = :seo_description, focus_keyword = :focus_keyword,
                robots = :robots, updated_at = :updated_at, published_at = :published_at
             WHERE id = :id'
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
            ':seo_title' => $data['seo_title'],
            ':seo_description' => $data['seo_description'],
            ':focus_keyword' => $data['focus_keyword'] ?? '',
            ':robots' => $data['robots'] ?? '',
            ':updated_at' => date('Y-m-d H:i:s'),
            ':published_at' => $data['published_at'],
            ':id' => $id,
        ]);
    }

    public static function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM posts WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public static function softDelete(int $id): void
    {
        $stmt = Database::pdo()->prepare('UPDATE posts SET deleted_at = :now, updated_at = :now WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute([':now' => date('Y-m-d H:i:s'), ':id' => $id]);
    }

    public static function restore(int $id): void
    {
        $stmt = Database::pdo()->prepare('UPDATE posts SET deleted_at = NULL, updated_at = :now WHERE id = :id');
        $stmt->execute([':now' => date('Y-m-d H:i:s'), ':id' => $id]);
    }

    /** @return list<array<string, mixed>> */
    public static function scheduled(string $type = 'post', ?int $authorId = null): array
    {
        $sql = self::SELECT . " WHERE p.type = :type AND p.status = 'published' AND p.deleted_at IS NULL AND p.published_at > datetime('now')";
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
        $stmt = Database::pdo()->query('SELECT type, title, slug, excerpt, content, status, featured_image, seo_title, seo_description, published_at FROM posts WHERE deleted_at IS NULL ORDER BY id ASC');
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public static function trashed(string $type = 'post', ?int $authorId = null): array
    {
        $sql = self::SELECT . ' WHERE p.type = :type AND p.deleted_at IS NOT NULL';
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
