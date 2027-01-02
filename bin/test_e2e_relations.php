<?php
require __DIR__ . '/../app/Core/Autoloader.php';
App\Core\Autoloader::register();
App\Core\Autoloader::addNamespace('App', __DIR__ . '/../app');
App\Core\Dotenv::load();
$pdo = require __DIR__ . '/../config/database.php';
$reg = new App\Services\EntitySchemaRegistry($pdo);
$writer = new App\Services\EntityWriter($pdo, $reg);

echo "--- E2E: Visual Builder Join + Cascade ---\n";

// Cleanup sisa test sebelumnya (aman: ud_test_* hanya dibuat oleh test ini)
foreach (['ud_test_kategori', 'ud_test_produk'] as $t) {
    try { $pdo->exec("DROP TABLE IF EXISTS `$t`"); } catch (Throwable) {}
}
$pdo->exec("DELETE FROM entity_schemas WHERE slug LIKE 'test_%'");
$pdo->exec("DELETE FROM entity_relations WHERE parent_table LIKE 'ud_test_%' OR child_table LIKE 'ud_test_%'");

// 1. Buat entitas parent (kategori) & child (produk)
$writer->createDynamicTable('test_kategori', 'Test Kategori', [
    ['name' => 'nama', 'type' => 'string'],
]);
$writer->createDynamicTable('test_produk', 'Test Produk', [
    ['name' => 'judul', 'type' => 'string'],
    ['name' => 'kategori_id', 'type' => 'int', 'nullable' => true],
]);
echo "[1] Entitas ud_test_kategori & ud_test_produk dibuat.\n";

// 2. Daftarkan relasi: produk.kategori_id -> kategori.id, CASCADE
$reg->saveRelation([
    'parent_slug' => 'test_kategori',
    'child_slug'  => 'test_produk',
    'parent_column' => 'id',
    'child_column'  => 'kategori_id',
    'type' => 'one_to_many',
    'on_delete' => 'CASCADE',
]);
echo "[2] Relasi CASCADE terdaftar.\n";

// 3. Insert 1 kategori + 2 produk anak
$catId = $writer->insert('test_kategori', ['nama' => 'Elektronik']);
$p1 = $writer->insert('test_produk', ['judul' => 'HP', 'kategori_id' => $catId]);
$p2 = $writer->insert('test_produk', ['judul' => 'Laptop', 'kategori_id' => $catId]);
echo "[3] Kategori #$catId + Produk #$p1,#$p2 dibuat.\n";

// 4. Hapus parent dengan cascade
$affected = $writer->deleteCascade('test_kategori', $catId);
$left = (int)$pdo->query("SELECT COUNT(*) FROM ud_test_produk WHERE kategori_id = $catId")->fetchColumn();
echo "[4] deleteCascade() affected=$affected, anak tersisa=$left\n";
if ($left === 0) {
    echo "[PASS] Cascade delete bekerja: produk anak ikut terhapus.\n";
} else {
    echo "[FAIL] Cascade TIDAK menghapus anak!\n";
}

// 5. Verifikasi QueryCompiler membaca relasi dinamis
App\Core\QueryCompiler::loadDynamicRelations($pdo);
$hints = App\Core\QueryCompiler::getRelationHints();
$found = false;
foreach ($hints as $h) {
    if ($h['from_table'] === 'ud_test_kategori' && $h['to_table'] === 'ud_test_produk') { $found = true; }
}
echo ($found ? "[PASS]" : "[FAIL]") . " QueryCompiler memuat relasi dinamis.\n";

// Cleanup
$pdo->exec("DROP TABLE IF EXISTS `ud_test_produk`");
$pdo->exec("DROP TABLE IF EXISTS `ud_test_kategori`");
$pdo->exec("DELETE FROM entity_schemas WHERE slug LIKE 'test_%'");
$pdo->exec("DELETE FROM entity_relations WHERE parent_table LIKE 'ud_test_%' OR child_table LIKE 'ud_test_%'");
echo "[5] Cleanup selesai.\n";

