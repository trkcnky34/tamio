<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\PageCache;

final class Menu
{
    /** @return list<array<string,mixed>> */
    public static function items(string $menu = 'primary'): array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM menu_items WHERE menu = :menu ORDER BY sort_order ASC, id ASC');
        $stmt->execute([':menu' => $menu]);
        return $stmt->fetchAll();
    }

    public static function create(string $menu, string $label, string $url, ?int $parentId = null, int $sort = 0): int
    {
        $stmt = Database::pdo()->prepare('INSERT INTO menu_items (menu, label, url, parent_id, sort_order) VALUES (:menu,:label,:url,:parent,:sort)');
        $stmt->execute([':menu'=>$menu,':label'=>$label,':url'=>$url,':parent'=>$parentId,':sort'=>$sort]);
        PageCache::clearAll();
        return (int) Database::pdo()->lastInsertId();
    }

    public static function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM menu_items WHERE id = :id');
        $stmt->execute([':id' => $id]);
        PageCache::clearAll();
    }

    public static function update(int $id, string $label, string $url): void
    {
        $stmt = Database::pdo()->prepare('UPDATE menu_items SET label = :label, url = :url WHERE id = :id');
        $stmt->execute([':label'=>$label,':url'=>$url,':id'=>$id]);
        PageCache::clearAll();
    }
}
