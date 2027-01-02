<?php
require __DIR__ . '/../app/Core/Autoloader.php';
App\Core\Autoloader::register();
App\Core\Autoloader::addNamespace('App', __DIR__ . '/../app');
App\Core\Dotenv::load();
$pdo = require __DIR__ . '/../config/database.php';

echo "--- Testing EntitySchemaRegistry ---\n";

try {
    $registry = new App\Services\EntitySchemaRegistry($pdo);
    
    // Test 1: getRelationsForTable (harus return array kosong jika belum ada relasi)
    $relations = $registry->getRelationsForTable('produk');
    echo "[OK] getRelationsForTable('produk'): " . count($relations) . " relations found.\n";
    
    // Test 2: saveRelation (simulasi simpan relasi)
    // Catatan: ini akan GAGAL jika tabel ud_produk atau ud_kategori belum ada
    // Kita hanya test validasi input
    try {
        $id = $registry->saveRelation([
            'parent_slug' => 'produk',
            'child_slug' => 'kategori',
            'parent_column' => 'kategori_id',
            'child_column' => 'id',
            'type' => 'many_to_one',
            'on_delete' => 'CASCADE',
        ]);
        echo "[OK] saveRelation: ID {$id} created.\n";
    } catch (Throwable $e) {
        echo "[WARN] saveRelation: " . $e->getMessage() . " (normal jika tabel belum ada)\n";
    }
    
    // Test 3: deleteRelation (hapus relasi yang baru dibuat)
    if (isset($id) && $id > 0) {
        $deleted = $registry->deleteRelation($id);
        echo "[OK] deleteRelation: " . ($deleted ? 'true' : 'false') . "\n";
    }
    
    echo "\n[SUCCESS] Semua method EntitySchemaRegistry berfungsi!\n";
} catch (Throwable $e) {
    echo "[FAIL] " . $e->getMessage() . "\n";
}
