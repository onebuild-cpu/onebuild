<?php
namespace App\Models;

use PDO;
use App\Core\Model;

class ArticleModel extends Model
{
    protected string $table = 'articles';
    protected bool $timestamps = true;

    public function findAll(string $order = 'created_at DESC'): array
    {
        if (!preg_match('/^[a-zA-Z0-9_]+ (ASC|DESC)$/i', $order)) {
            $order = 'created_at DESC';
        }

        $sql = "SELECT a.id, a.category_id, a.title, a.slug, a.excerpt, a.content, a.thumbnail, a.status,
                       a.meta_title, a.meta_description, a.created_at, a.updated_at,
                       c.name AS category_name, c.slug AS category_slug
                FROM {$this->table} a
                LEFT JOIN categories c ON c.id = a.category_id
                ORDER BY a.{$order}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findAllPublished(string $order = 'created_at DESC', ?int $categoryId = null): array
    {
        if (!preg_match('/^[a-zA-Z0-9_]+ (ASC|DESC)$/i', $order)) {
            $order = 'created_at DESC';
        }

        $params = [];
        $where = "a.status = 'published'";
        if ($categoryId !== null) {
            $where .= " AND a.category_id = ?";
            $params[] = $categoryId;
        }

        $sql = "SELECT a.id, a.category_id, a.title, a.slug, a.excerpt, a.content, a.thumbnail, a.status,
                       a.meta_title, a.meta_description, a.created_at, a.updated_at,
                       c.name AS category_name, c.slug AS category_slug
                FROM {$this->table} a
                LEFT JOIN categories c ON c.id = a.category_id
                WHERE {$where}
                ORDER BY a.{$order}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array
    {
        $sql = "SELECT a.id, a.category_id, a.title, a.slug, a.excerpt, a.content, a.thumbnail, a.status,
                       a.meta_title, a.meta_description, a.created_at, a.updated_at,
                       c.name AS category_name, c.slug AS category_slug
                FROM {$this->table} a
                LEFT JOIN categories c ON c.id = a.category_id
                WHERE a.id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findBySlug(string $slug): ?array
    {
        $sql = "SELECT a.id, a.category_id, a.title, a.slug, a.excerpt, a.content, a.thumbnail, a.status,
                       a.meta_title, a.meta_description, a.created_at, a.updated_at,
                       c.name AS category_name, c.slug AS category_slug
                FROM {$this->table} a
                LEFT JOIN categories c ON c.id = a.category_id
                WHERE a.slug = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function slugExists(string $slug, int $ignoreId = 0): bool
    {
        $article = $this->queryOne(
            "SELECT id FROM {$this->table} WHERE slug = ? AND id != ?",
            [$slug, $ignoreId]
        );
        return $article !== null;
    }

    public function insert(array $data): int
    {
        $sql = "INSERT INTO {$this->table} (category_id, title, slug, excerpt, content, thumbnail, status, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
        $stmt = $this->pdo->prepare($sql);
        $categoryId = !empty($data['category_id']) ? (int) $data['category_id'] : null;
        $thumbnail = isset($data['thumbnail']) ? $data['thumbnail'] : '';

        $stmt->execute([
            $categoryId,
            $data['title'],
            $data['slug'],
            $data['excerpt'],
            $data['content'],
            $thumbnail,
            $data['status'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $allowed = ['category_id', 'title', 'slug', 'excerpt', 'content', 'thumbnail', 'status', 'meta_title', 'meta_description'];
        $sets = [];
        $params = [];

        foreach ($allowed as $col) {
            if (array_key_exists($col, $data)) {
                $sets[] = "{$col} = ?";
                if ($col === 'category_id') {
                    $params[] = !empty($data[$col]) ? (int) $data[$col] : null;
                } else {
                    $params[] = $data[$col];
                }
            }
        }

        if (empty($sets)) {
            return false;
        }

        $sets[] = "updated_at = NOW()";
        $params[] = $id;

        $sql = "UPDATE {$this->table} SET " . implode(', ', $sets) . " WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }
}