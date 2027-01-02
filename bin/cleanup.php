<?php
/**
 * Housekeeping: keeps the database and log files from growing forever.
 *
 *   php bin/cleanup.php           DRY RUN - only shows what WOULD be removed
 *   php bin/cleanup.php --apply   really removes it (use this in cron)
 *
 * Options (defaults in brackets):
 *   --chat-empty-days=N  anonymous chats with 1 message or less        [3]
 *   --chat-anon-days=N   anonymous chats with a real conversation       [30]
 *   --chat-lead-days=N   CLOSED chats that have a name/phone, 0 = keep  [0]
 *   --search-days=N      cached searches with 0 results, not promoted   [30]
 *   --log-max-mb=N       rotate a log file when it is bigger than this  [5]
 *   --log-keep-days=N    delete rotated logs older than this            [30]
 *   --optimize           run OPTIMIZE TABLE afterwards (slow, use rarely)
 *
 * Never touched: chats with a name/phone (leads) unless --chat-lead-days is
 * set and the chat is closed; search results that have hits (they feed the
 * sitemap); promoted landing pages.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$root = dirname(__DIR__);

$o = getopt('', [
    'apply', 'optimize', 'help',
    'chat-empty-days:', 'chat-anon-days:', 'chat-lead-days:',
    'search-days:', 'log-max-mb:', 'log-keep-days:',
]);

if (isset($o['help'])) {
    $self = file_get_contents(__FILE__);
    preg_match('#/\*\*(.*?)\*/#s', (string) $self, $m);
    echo preg_replace('#^\s*\* ?#m', '', $m[1] ?? '') . "\n";
    exit(0);
}

$apply = isset($o['apply']);
$num = static fn (string $key, int $default): int => isset($o[$key]) ? max(0, (int) $o[$key]) : $default;

$emptyDays = $num('chat-empty-days', 3);
$anonDays  = $num('chat-anon-days', 30);
$leadDays  = $num('chat-lead-days', 0);
$searchDays = $num('search-days', 30);
$logMaxMb  = max(1, $num('log-max-mb', 5));
$logKeep   = $num('log-keep-days', 30);

// Do not let two cron runs overlap.
$lock = @fopen($root . '/storage/.cleanup.lock', 'c');
if ($lock && !flock($lock, LOCK_EX | LOCK_NB)) {
    exit("Another cleanup is already running. Skipped.\n");
}

// ---------------------------------------------------------------- .env
$envFile = $root . '/.env';
if (!is_file($envFile)) {
    fwrite(STDERR, "Error: .env not found at {$envFile}\n");
    exit(1);
}
foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    $line = trim($line);
    if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
        continue;
    }
    [$k, $v] = explode('=', $line, 2);
    putenv(trim($k) . '=' . trim(trim($v), "\"'"));
}
$env = static function (string $key, string $default = ''): string {
    $v = getenv($key);
    return $v !== false ? $v : $default;
};

try {
    $pdo = new PDO(
        sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $env('DB_HOST', '127.0.0.1'),
            $env('DB_PORT', '3306'),
            $env('DB_DATABASE', $env('DB_NAME', 'onebuild'))
        ),
        $env('DB_USERNAME', $env('DB_USER', 'root')),
        $env('DB_PASSWORD', $env('DB_PASS', '')),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    fwrite(STDERR, 'Database connection failed: ' . $e->getMessage() . "\n");
    exit(1);
}

// ------------------------------------------------------------- helpers
/** Count (dry run) or delete in small batches (apply). Returns the number of rows. */
function purge(PDO $pdo, string $label, string $table, string $where, bool $apply): int
{
    try {
        $count = (int) $pdo->query("SELECT COUNT(*) FROM `{$table}` WHERE {$where}")->fetchColumn();
        $done = 0;
        if ($apply && $count > 0) {
            do {
                $batch = (int) $pdo->exec("DELETE FROM `{$table}` WHERE {$where} LIMIT 2000");
                $done += $batch;
            } while ($batch === 2000);
        }
        $n = $apply ? $done : $count;
        printf("  %-40s %7d %s\n", $label, $n, $apply ? 'removed' : 'to remove');
        return $n;
    } catch (PDOException $e) {
        printf("  %-40s skipped (%s)\n", $label, $e->getMessage());
        return 0;
    }
}

function gzipFile(string $src): bool
{
    if (!function_exists('gzopen')) {
        return false;
    }
    $in = @fopen($src, 'rb');
    $out = @gzopen($src . '.gz', 'wb6');
    if (!$in || !$out) {
        return false;
    }
    while (!feof($in)) {
        gzwrite($out, (string) fread($in, 1048576));
    }
    fclose($in);
    gzclose($out);
    // Keep the original date, otherwise "older than N days" would restart from today.
    @touch($src . '.gz', (int) filemtime($src));
    return @unlink($src);
}

function rotateLog(string $file, int $maxBytes, bool $apply): string
{
    if (!is_file($file)) {
        return 'not found, nothing to do';
    }
    $size = (int) filesize($file);
    $mb = sprintf('%.1f MB', $size / 1048576);
    if ($size <= $maxBytes) {
        return "{$mb}, ok";
    }
    if (!$apply) {
        return "{$mb}, would rotate";
    }
    $rotated = $file . '.' . date('Ymd-His');
    if (!@rename($file, $rotated)) {
        return "{$mb}, rotate FAILED";
    }
    gzipFile($rotated);
    return "{$mb}, rotated";
}

function pruneOld(array $patterns, int $keepDays, bool $apply): int
{
    $cut = time() - $keepDays * 86400;
    $n = 0;
    foreach ($patterns as $pattern) {
        foreach (glob($pattern) ?: [] as $f) {
            if (is_file($f) && filemtime($f) < $cut && (!$apply || @unlink($f))) {
                $n++;
            }
        }
    }
    return $n;
}

// ----------------------------------------------------------------- run
echo ($apply ? "=== CLEANUP (APPLY) ===" : "=== CLEANUP (DRY RUN - nothing is deleted) ===") . ' ' . date('Y-m-d H:i:s') . "\n\n";

echo "Database\n";
$anon = "COALESCE(customer_name,'') = '' AND COALESCE(customer_phone,'') = '' AND status = 'new'";
$msgCount = '(SELECT COUNT(*) FROM chat_messages m WHERE m.session_id = chat_sessions.id)';

$total = 0;
$total += purge($pdo, "Chats: anonymous, <=1 msg, >{$emptyDays}d", 'chat_sessions',
    "{$anon} AND updated_at < NOW() - INTERVAL {$emptyDays} DAY AND {$msgCount} <= 1", $apply);
$total += purge($pdo, "Chats: anonymous, talked, >{$anonDays}d", 'chat_sessions',
    "{$anon} AND updated_at < NOW() - INTERVAL {$anonDays} DAY AND {$msgCount} > 1", $apply);
if ($leadDays > 0) {
    $total += purge($pdo, "Chats: closed leads, >{$leadDays}d", 'chat_sessions',
        "(COALESCE(customer_name,'') <> '' OR COALESCE(customer_phone,'') <> '') "
        . "AND status = 'closed' AND updated_at < NOW() - INTERVAL {$leadDays} DAY", $apply);
} else {
    echo "  Chats: leads with name/phone              kept forever\n";
}
$total += purge($pdo, "Search cache: 0 results, >{$searchDays}d", 'search_cache',
    "COALESCE(result_count,0) = 0 AND created_at < NOW() - INTERVAL {$searchDays} DAY "
    . "AND query_text NOT IN (SELECT query_text FROM search_landing_pages WHERE is_promoted = 1)", $apply);
$total += purge($pdo, 'Rate limits: expired (>1 day)', 'rate_limits',
    'window_start < UNIX_TIMESTAMP() - 86400', $apply);
echo "  (chat messages are removed together with their chat)\n";

echo "\nLog files\n";
$logs = [
    'PHP errors'   => [
        'file'  => "{$root}/storage/logs/php_errors.log",
        'prune' => ["{$root}/storage/logs/php_errors.log.*"],
    ],
    'Security log' => [
        'file'  => "{$root}/storage/logs/security/security.log",
        'prune' => ["{$root}/storage/logs/security/security.log.*", "{$root}/storage/logs/security/security_*.log*"],
    ],
];
foreach ($logs as $name => $cfg) {
    printf("  %-14s %s\n", $name, rotateLog($cfg['file'], $logMaxMb * 1048576, $apply));
    if ($apply) {
        foreach (glob("{$root}/storage/logs/security/security_*.log") ?: [] as $plain) {
            gzipFile($plain); // the app rotates uncompressed; shrink those too
        }
    }
    $old = pruneOld($cfg['prune'], $logKeep, $apply);
    printf("  %-14s %d old rotated file(s) %s\n", '', $old, $apply ? 'deleted' : 'to delete');
}

if ($apply && isset($o['optimize'])) {
    echo "\nOptimizing tables (this can take a while)...\n";
    foreach (['chat_messages', 'chat_sessions', 'search_cache', 'rate_limits'] as $t) {
        try {
            $pdo->query("OPTIMIZE TABLE `{$t}`")->fetchAll();
            echo "  optimized {$t}\n";
        } catch (PDOException $e) {
            echo "  {$t}: skipped ({$e->getMessage()})\n";
        }
    }
}

echo "\n" . ($apply ? "Done. {$total} database row(s) removed.\n" : "Dry run finished. Run again with --apply to really delete.\n");
