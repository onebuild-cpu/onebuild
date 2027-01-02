<?php
require __DIR__ . '/../app/Core/Autoloader.php';
App\Core\Autoloader::register();
App\Core\Autoloader::addNamespace('App', __DIR__ . '/../app');
App\Core\Dotenv::load();
$pdo = require __DIR__ . '/../config/database.php';

try {
    $stmt = $pdo->query("SELECT slot, is_active, LENGTH(html_content) as content_length FROM theme_layouts");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($rows)) {
        echo "[INFO] Tabel theme_layouts kosong. Custom navbar/footer belum dibuat.\n";
    } else {
        foreach ($rows as $row) {
            $status = $row['is_active'] ? 'AKTIF' : 'NON-AKTIF';
            echo "[OK] Slot: {$row['slot']}, Status: $status, Content Length: {$row['content_length']} bytes\n";
        }
    }
} catch (Throwable $e) {
    echo "[ERROR] " . $e->getMessage() . "\n";
}
