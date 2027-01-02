<?php
namespace App\Models;

use App\Core\Model;

class MediaModel extends Model
{
    protected string $table = 'media_assets';

    // Tabel media_assets (migrasi 005) hanya punya kolom created_at, tidak
    // ada updated_at. Model::insert()/update() di base class mengisi
    // updated_at secara otomatis saat $timestamps = true (default), sehingga
    // setiap insert/update gagal dengan "Unknown column 'updated_at'".
    protected bool $timestamps = false;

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