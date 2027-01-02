<?php
namespace App\Models;

use App\Core\Model;

class CategoryModel extends Model
{
    protected string $table = 'categories';

    public function findAllOrdered(): array
    {
        return $this->query("SELECT * FROM {$this->table} ORDER BY name ASC");
    }

    public function findActive(): array
    {
        return $this->query("SELECT * FROM {$this->table} WHERE is_active = 1 ORDER BY name ASC");
    }

    public function findById(int $id): ?array
    {
        return $this->queryOne("SELECT * FROM {$this->table} WHERE id = ?", [$id]);
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->queryOne("SELECT * FROM {$this->table} WHERE slug = ? AND is_active = 1 LIMIT 1", [$slug]);
    }

    public function slugExists(string $slug, int $ignoreId = 0): bool
    {
        $row = $this->queryOne("SELECT id FROM {$this->table} WHERE slug = ? AND id != ?", [$slug, $ignoreId]);
        return $row !== null;
    }

    public function countArticles(int $categoryId): int
    {
        $row = $this->queryOne("SELECT COUNT(*) AS c FROM articles WHERE category_id = ?", [$categoryId]);
        return $row ? (int) $row['c'] : 0;
    }
}