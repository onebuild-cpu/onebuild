<?php
require __DIR__ . '/../app/Core/Autoloader.php';
App\Core\Autoloader::register();
App\Core\Autoloader::addNamespace('App', __DIR__ . '/../app');
App\Core\Dotenv::load();
$pdo = require __DIR__ . '/../config/database.php';

$check = $pdo->query("SHOW INDEX FROM rate_limits WHERE Key_name = 'uniq_bucket_action'")->fetchAll(PDO::FETCH_ASSOC);
if (!empty($check)) {
    echo "[SKIP] Index uniq_bucket_action sudah ada.\n";
    exit(0);
}
try {
    $pdo->exec("ALTER TABLE rate_limits ADD UNIQUE KEY uniq_bucket_action (bucket, action)");
    echo "[OK] UNIQUE index (bucket, action) berhasil dibuat.\n";
} catch (Throwable $e) {
    echo "[ERROR] " . $e->getMessage() . "\n";
    echo "Catatan: jika masih ada baris duplikat (bucket, action), hapus dulu:\n";
    echo "DELETE t1 FROM rate_limits t1 INNER JOIN rate_limits t2 WHERE t1.id > t2.id AND t1.bucket=t2.bucket AND t1.action=t2.action;\n";
}
