<?php
namespace App\Models;

use App\Core\Model;

class CustomAssetModel extends Model
{
    protected string $table = 'custom_assets';
    protected bool $timestamps = true;

    public function findAllOrdered(): array
    {
        return $this->query(
            "SELECT * FROM {$this->table} ORDER BY type ASC, sort_order ASC, id DESC"
        );
    }

    public function findActiveByType(string $type, bool $includeFrontendOnly = true): array
    {
        if ($includeFrontendOnly) {
            return $this->query(
                "SELECT * FROM {$this->table} WHERE type = ? AND is_active = 1 ORDER BY sort_order ASC, id ASC",
                [$type]
            );
        }
        return $this->query(
            "SELECT * FROM {$this->table} WHERE type = ? AND is_active = 1 AND scope = 'global' ORDER BY sort_order ASC, id ASC",
            [$type]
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

    public function getLayout(string $slot): ?array
    {
        return $this->queryOne(
            "SELECT * FROM theme_layouts WHERE slot = ? LIMIT 1",
            [$slot]
        );
    }

    public function saveLayout(string $slot, string $html, int $isActive): void
    {
        $existing = $this->getLayout($slot);
        if ($existing) {
            $stmt = $this->pdo->prepare(
                "UPDATE theme_layouts SET html_content = ?, is_active = ?, updated_at = NOW() WHERE slot = ?"
            );
            $stmt->execute([$html, $isActive, $slot]);
        } else {
            $stmt = $this->pdo->prepare(
                "INSERT INTO theme_layouts (slot, html_content, is_active) VALUES (?, ?, ?)"
            );
            $stmt->execute([$slot, $html, $isActive]);
        }
    }

    /**
     * Compile semua CSS/JS aktif menjadi file statis di public/assets/generated/
     * agar frontend tidak menambah beban query database.
     */
    public function rebuildStaticBundles(string $publicDir): void
    {
        $dir = rtrim($publicDir, '/\\') . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'generated';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        foreach (['css', 'js'] as $type) {
            $rows = $this->findActiveByType($type, true);
            $chunks = [];
            foreach ($rows as $r) {
                $chunks[] = "/* {$r['name']} ({$r['slug']}) */\n" . $r['content'];
            }
            $compiled = implode("\n\n", $chunks);
            file_put_contents($dir . DIRECTORY_SEPARATOR . 'custom.' . $type, $compiled);
        }
    }
}
