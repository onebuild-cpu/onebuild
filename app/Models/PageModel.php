<?php
namespace App\Models;

use App\Core\Model;

class PageModel extends Model
{
    protected string $table = 'pages';

    public function findAllOrdered(): array
    {
        $sql = "SELECT * FROM {$this->table} ORDER BY updated_at DESC, id DESC";
        return $this->query($sql);
    }

    public function findById(int $id): ?array
    {
        return $this->queryOne("SELECT * FROM {$this->table} WHERE id = ? LIMIT 1", [$id]);
    }

    public function findPublishedBySlug(string $slug): ?array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE slug = ? AND status = 'published' AND is_site_page = 0
                LIMIT 1";
        return $this->queryOne($sql, [$slug]);
    }

    public function findPublishedSitePage(string $slug): ?array
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE slug = ? AND status = 'published' AND is_site_page = 1
                LIMIT 1";
        return $this->queryOne($sql, [$slug]);
    }

    public function slugExists(string $slug, int $ignoreId = 0): bool
    {
        $row = $this->queryOne(
            "SELECT id FROM {$this->table} WHERE slug = ? AND id != ?",
            [$slug, $ignoreId]
        );
        return $row !== null;
    }

    public function getAllPublishedForSitemap(): array
    {
        $sql = "SELECT slug, updated_at, created_at
                FROM {$this->table}
                WHERE status = 'published' AND is_site_page = 0
                ORDER BY updated_at DESC";
        return $this->query($sql);
    }

    public function findAllRegular(): array
    {
        return $this->query("SELECT * FROM {$this->table} WHERE is_site_page = 0 ORDER BY updated_at DESC, id DESC");
    }

    public function findBySlugAny(string $slug): ?array
    {
        return $this->queryOne("SELECT * FROM {$this->table} WHERE slug = ? LIMIT 1", [$slug]);
    }
}