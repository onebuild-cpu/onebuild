<?php
/**
 * One-time database installer.
 *
 * Usage (from project root):
 *   php bin/install.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

echo "=== Onebuild Installer ===\n\n";

$projectRoot = dirname(__DIR__);

$envFile = $projectRoot . '/.env';
if (!file_exists($envFile)) {
    echo "Error: .env file not found at {$envFile}\n";
    echo "Copy .env.example to .env and fill in your database credentials first.\n";
    exit(1);
}

$lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
foreach ($lines as $line) {
    $line = trim($line);
    if ($line === '' || str_starts_with($line, '#')) {
        continue;
    }
    $parts = explode('=', $line, 2);
    if (count($parts) !== 2) {
        continue;
    }
    [$name, $value] = $parts;
    putenv(trim($name) . '=' . trim(trim($value), "\"'"));
}

function envValue(string $key, string $default = ''): string
{
    $value = getenv($key);
    return $value !== false ? $value : $default;
}

function splitSqlStatements(string $sql): array {
    // Hapus BOM UTF-8 di awal file, jika ada (migrasi 014 dan berkas lain yang
    // disimpan oleh editor Windows sering membawa BOM ini).
    if (substr($sql, 0, 3) === "\xEF\xBB\xBF") {
        $sql = substr($sql, 3);
    }

    $delimiter = ';';
    $statements = [];
    $current = '';
    $len = strlen($sql);
    $i = 0;

    // State quote: null = di luar string, atau salah satu dari ' " `
    $quoteChar = null;

    while ($i < $len) {
        $ch = $sql[$i];

        // Di dalam string literal: salin apa adanya sampai ketemu penutup,
        // dan jangan proses DELIMITER atau pemisah statement di sini.
        if ($quoteChar !== null) {
            $current .= $ch;
            if ($ch === '\\' && $quoteChar !== '`' && $i + 1 < $len) {
                // escape char (mis. \' atau \") ikut disalin, lalu lompat 2 karakter
                $current .= $sql[$i + 1];
                $i += 2;
                continue;
            }
            if ($ch === $quoteChar) {
                // Quote ganda (''  atau "" atau ``) berarti literal quote, bukan penutup
                if ($i + 1 < $len && $sql[$i + 1] === $quoteChar) {
                    $current .= $sql[$i + 1];
                    $i += 2;
                    continue;
                }
                $quoteChar = null;
            }
            $i++;
            continue;
        }

        // Komentar baris: -- ... atau # ... sampai akhir baris
        if (($ch === '-' && substr($sql, $i, 2) === '--') || $ch === '#') {
            $nl = strpos($sql, "\n", $i);
            if ($nl === false) {
                $i = $len;
            } else {
                $current .= substr($sql, $i, $nl - $i + 1);
                $i = $nl + 1;
            }
            continue;
        }

        // Komentar blok: /* ... */
        if ($ch === '/' && substr($sql, $i, 2) === '/*') {
            $end = strpos($sql, '*/', $i + 2);
            if ($end === false) {
                $i = $len;
            } else {
                $current .= substr($sql, $i, $end - $i + 2);
                $i = $end + 2;
            }
            continue;
        }

        // Masuk ke string literal
        if ($ch === "'" || $ch === '"' || $ch === '`') {
            $quoteChar = $ch;
            $current .= $ch;
            $i++;
            continue;
        }

        // Cek DELIMITER di awal baris (abaikan spasi/tab/komentar sebelumnya)
        $rest = substr($sql, $i);
        if (preg_match('/^\s*DELIMITER\s+(\S+)/i', $rest, $m)) {
            // Flush statement yang sedang dikumpulkan
            $trimmed = trim($current);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $current = '';
            $delimiter = $m[1];
            $i += strlen($m[0]);
            continue;
        }

        $dlen = strlen($delimiter);
        if (substr($sql, $i, $dlen) === $delimiter) {
            $trimmed = trim($current);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $current = '';
            $i += $dlen;
            continue;
        }

        $current .= $ch;
        $i++;
    }

    $trimmed = trim($current);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }
    return $statements;
}

$dbHost = envValue('DB_HOST', '127.0.0.1');
$dbPort = envValue('DB_PORT', '3306');
$dbName = envValue('DB_DATABASE', envValue('DB_NAME', 'onebuild'));
$dbUser = envValue('DB_USERNAME', envValue('DB_USER', 'root'));
$dbPass = envValue('DB_PASSWORD', envValue('DB_PASS', ''));
$dbCharset = envValue('DB_CHARSET', 'utf8mb4');

echo "Database target: {$dbUser}@{$dbHost}:{$dbPort}/{$dbName}\n\n";

try {
    $serverDsn = "mysql:host={$dbHost};port={$dbPort};charset={$dbCharset}";
    $pdo = new PDO($serverDsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    $pdo->exec(
        "CREATE DATABASE IF NOT EXISTS `{$dbName}` "
        . "CHARACTER SET {$dbCharset} COLLATE {$dbCharset}_unicode_ci"
    );
    echo "Database `{$dbName}` is ready.\n";

    $pdo->exec("USE `{$dbName}`");
} catch (PDOException $e) {
    echo "Connection/creation error: " . $e->getMessage() . "\n";
    exit(1);
}

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS `_migrations` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `filename` VARCHAR(255) NOT NULL UNIQUE,
        `applied_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )"
);

$applied = [];
foreach ($pdo->query("SELECT filename FROM `_migrations`") as $row) {
    $applied[$row['filename']] = true;
}

$migrationsDir = $projectRoot . '/database/migrations';
$files = glob($migrationsDir . '/*.sql') ?: [];
sort($files, SORT_STRING);

if (empty($files)) {
    echo "No .sql migration files found in {$migrationsDir}\n";
} else {
    echo "\nFound " . count($files) . " migration file(s).\n\n";
}

foreach ($files as $file) {
    $filename = basename($file);

    if (isset($applied[$filename])) {
        echo "  [skip]  {$filename} (already applied)\n";
        continue;
    }

    echo "  [apply] {$filename} ... ";

    $sql = file_get_contents($file);
    if ($sql === false || trim($sql) === '') {
        echo "EMPTY, skipped.\n";
        continue;
    }

    try {
        foreach (splitSqlStatements($sql) as $statement) {
                $pdo->exec($statement);
            }

        $stmt = $pdo->prepare("INSERT INTO `_migrations` (filename) VALUES (?)");
        $stmt->execute([$filename]);

        echo "OK\n";
    } catch (PDOException $e) {
        echo "FAILED\n";
        echo "    -> " . $e->getMessage() . "\n";
        echo "\nStopping here so you can fix the migration before continuing.\n";
        exit(1);
    }
}

echo "\nSeeding default settings...\n";

$defaultSettings = [
    'site_name'                => 'Onebuild Site',
    'chat_assistant_name'      => 'Asisten Virtual',
    'chat_site_name'           => 'Situs Kami',
    'chat_wa_number'           => '',
    'chat_wa_display'          => '',
    'chat_greeting'            => 'Halo! Selamat datang. Ada yang bisa saya bantu?',
    'chat_system_prompt_extra' => '',
];

$tableCheck = $pdo->query("SHOW TABLES LIKE 'settings'")->fetchAll();
if (empty($tableCheck)) {
    echo "  Warning: `settings` table not found, skipping seed step.\n";
} else {
    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM settings WHERE setting_key = ?");
    $insertStmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)");

    foreach ($defaultSettings as $key => $value) {
        $checkStmt->execute([$key]);
        if ((int) $checkStmt->fetchColumn() > 0) {
            echo "  [skip]  {$key} (already set)\n";
            continue;
        }
        $insertStmt->execute([$key, $value]);
        echo "  [added] {$key}\n";
    }
}

echo "\n=== Done ===\n";
echo "Next steps:\n";
echo "  1. Create your first admin/root user, e.g.:\n";
echo "       php bin/add_root.php \"+6281234567890\" \"your-password\"\n";
echo "  2. Log in to /auth/login and update settings (SEO Defaults, Chat Assistant) as needed.\n";


