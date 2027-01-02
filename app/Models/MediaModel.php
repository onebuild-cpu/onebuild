<?php
namespace App\Models;

use App\Core\Model;

class MediaModel extends Model
{
    protected string $table = 'media_assets';

    public function findAllLatest(string $search = ''): array
    {
        if ($search !== '') {
            $like = '%' . $search . '%';
            return $this->query(
                "SELECT * FROM {$this->table} WHERE title LIKE ? OR alt_text LIKE ? ORDER BY id DESC",
                [$like, $like]
            );
        }
        return $this->query("SELECT * FROM {$this->table} ORDER BY id DESC");
    }

    public function findById(int $id): ?array
    {
        return $this->queryOne("SELECT * FROM {$this->table} WHERE id = ? LIMIT 1", [$id]);
    }
}