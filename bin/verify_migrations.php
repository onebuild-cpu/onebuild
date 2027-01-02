<?php
require __DIR__ . '/../app/Core/Autoloader.php';
App\Core\Autoloader::register();
App\Core\Autoloader::addNamespace('App', __DIR__ . '/../app');
App\Core\Dotenv::load();
$pdo = require __DIR__ . '/../config/database.php';
$t = $pdo->query("SHOW TABLES LIKE 'entity_relations'")->fetchAll();
echo (empty($t) ? "[FAIL] entity_relations TIDAK ada.\n" : "[PASS] entity_relations ada.\n");
$idx = $pdo->query("SHOW INDEX FROM rate_limits WHERE Key_name='uniq_bucket_action'")->fetchAll();
echo (empty($idx) ? "[FAIL] uniq_bucket_action TIDAK ada.\n" : "[PASS] uniq_bucket_action ada.\n");
