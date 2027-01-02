<?php
// Load environment variables
\App\Core\Dotenv::load();

$host = \App\Core\Dotenv::required('DB_HOST');
$dbname = \App\Core\Dotenv::required('DB_NAME');
$username = \App\Core\Dotenv::required('DB_USER');
$password = \App\Core\Dotenv::required('DB_PASS');
$charset = \App\Core\Dotenv::get('DB_CHARSET', 'utf8mb4');

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    \Pdo\Mysql::ATTR_INIT_COMMAND => "SET sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION'",
];

// Determine if we're in production
$appEnv = \App\Core\Dotenv::get('APP_ENV', 'production');
$isProduction = ($appEnv === 'production');

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    
    if (!$isProduction) {
        die('Database connection error: ' . $e->getMessage());
    } else {
        http_response_code(503);
        die('Database connection error. Please try again later.');
    }
}

// ✅ RETURN the PDO instance so index.php can receive it
return $pdo;
