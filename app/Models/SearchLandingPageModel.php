<?php
namespace App\Models;

use App\Core\Model;

/**
 * Stores curated search landing pages promoted from search analytics.
 */
class SearchLandingPageModel extends Model
{
    protected string $table = 'search_landing_pages';

    /**
     * Find a landing page by its public slug.
     */
    public function findBySlug(string $slug): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE slug = ? LIMIT 1";

        return $this->queryOne($sql, [$slug]);
    }

    /**
     * Find a landing page by the original search query text.
     */
    public function findByQueryText(string $queryText): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE query_text = ? LIMIT 1";

        return $this->queryOne($sql, [$queryText]);
    }

    /**
     * Check whether a landing page slug is already used by another row.
     */
    public function slugExists(string $slug, int $ignoreId = 0): bool
    {
        $sql = "SELECT id FROM {$this->table} WHERE slug = ? AND id != ? LIMIT 1";
        $row = $this->queryOne($sql, [$slug, $ignoreId]);

        if ($row !== null) {
            return true;
        }

        return false;
    }

    /**
     * Return promoted landing pages for the public sitemap.
     */
    public function getPromotedForSitemap(): array
    {
        $sql = "SELECT slug, promoted_at, updated_at FROM {$this->table}
                WHERE is_promoted = 1
                ORDER BY promoted_at DESC, id DESC";

        return $this->query($sql);
    }
}
