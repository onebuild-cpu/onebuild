<?php
require __DIR__ . '/../app/Core/Autoloader.php';
App\Core\Autoloader::register();
App\Core\Autoloader::addNamespace('App', __DIR__ . '/../app');
App\Core\Dotenv::load();
$pdo = require __DIR__ . '/../config/database.php';

echo "--- Fixing entity_relations table ---\n";
try {
    // Hapus tabel lama (aman karena tabel ini baru dan pasti kosong)
    $pdo->exec("DROP TABLE IF EXISTS `entity_relations`");
    echo "[OK] Dropped old table (if any).\n";
    
    // Buat ulang dengan skema yang benar
    $pdo->exec("CREATE TABLE `entity_relations` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `parent_table` VARCHAR(64) NOT NULL,
      `child_table` VARCHAR(64) NOT NULL,
      `parent_column` VARCHAR(64) NOT NULL,
      `child_column` VARCHAR(64) NOT NULL,
      `relation_type` ENUM('one_to_many','many_to_one','many_to_many') NOT NULL DEFAULT 'one_to_many',
      `on_delete_rule` ENUM('RESTRICT','CASCADE','SET_NULL') NOT NULL DEFAULT 'RESTRICT',
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uniq_relation` (`parent_table`,`child_table`,`parent_column`,`child_column`),
      KEY `idx_er_parent` (`parent_table`),
      KEY `idx_er_child` (`child_table`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "[OK] Recreated table with correct schema.\n";
} catch (Throwable $e) {
    echo "[FAIL] " . $e->getMessage() . "\n";
}
