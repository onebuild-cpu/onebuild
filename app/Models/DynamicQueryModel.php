<?php
namespace App\Models;

use App\Core\Model;

class DynamicQueryModel extends Model
{
    protected string $table = 'dynamic_queries';
    protected bool $timestamps = true;

    public function findAllOrdered(): array
    {
        return $this->query("SELECT * FROM {$this->table} ORDER BY updated_at DESC, id DESC");
    }

    public function findActiveBySlug(string $slug): ?array
    {
        return $this->queryOne(
            "SELECT * FROM {$this->table} WHERE slug = ? AND is_active = 1 LIMIT 1",
            [$slug]
        );
    }

    public function slugExists(string $slug, int $ignoreId = 0): bool
    {
        $row = $this->queryOne(
            "SELECT id FROM {$this->table} WHERE slug = ? AND id != ? LIMIT 1",
            [$slug, $ignoreId]
        );
        return $row !== null;
    }
}
