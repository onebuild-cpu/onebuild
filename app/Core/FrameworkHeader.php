<?php
/**
 * One Build - Security Headers & Configuration
 * Version: 1.0
 * Author: Awan
 *
 * This file sends all important HTTP headers for security & caching,
 * replacing .htaccess rules when using Nginx shared hosting.
 */

// Determine environment early
$appEnv = 'production';
if (class_exists('\\App\\Core\\Dotenv')) {
    $appEnv = (string) \App\Core\Dotenv::get('APP_ENV', $_ENV['APP_ENV'] ?? 'production');
} elseif (isset($_ENV['APP_ENV'])) {
    $appEnv = $_ENV['APP_ENV'];
}
$isProduction = ($appEnv === 'production');

// Global error handler - hide errors by default, show them only in local/development
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../../storage/logs/php_errors.log');
if ($appEnv === 'local' || $appEnv === 'development') {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
}

set_error_handler(function ($severity, $message, $file, $line) use ($appEnv) {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    error_log("PHP Error [$severity]: $message in $file:$line");
    if ($appEnv === 'local' || $appEnv === 'development') {
        return false;
    }
    return true;
});

register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE])) {
        error_log("Fatal Error: {$error['message']} in {$error['file']}:{$error['line']}");
    }
});

// Session cookie hardening (before session_start)
if (session_status() === PHP_SESSION_NONE) {
    $cookieParams = session_get_cookie_params();
    $trustedProxiesRaw = (string) (class_exists(\App\Core\Dotenv::class) ? \App\Core\Dotenv::get('TRUSTED_PROXY_IPS', '') : getenv('TRUSTED_PROXY_IPS'));
    $trustedProxies = array_filter(array_map('trim', explode(',', $trustedProxiesRaw)));
    $remoteAddr = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $isFromTrustedProxy = !empty($trustedProxies) && in_array($remoteAddr, $trustedProxies, true);

    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($isFromTrustedProxy && !empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    
    $cookiePath = '/';
    if (isset($cookieParams['path'])) {
        $cookiePath = $cookieParams['path'];
    }
    $cookieDomain = '';
    if (isset($cookieParams['domain'])) {
        $cookieDomain = $cookieParams['domain'];
    }
    session_set_cookie_params([
        'lifetime' => 3600,
        'path' => $cookiePath,
        'domain' => $cookieDomain,
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    $secureFlag = '0';
    if ($secure) {
        $secureFlag = '1';
    }
    ini_set('session.cookie_secure', $secureFlag);
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.gc_maxlifetime', '3600');
    ini_set('session.sid_length', '32');
    if (PHP_VERSION_ID < 80400) {
        ini_set('session.sid_bits_per_character', '6');
    }
}

// Generate CSP nonce
if (!isset($GLOBALS['csp_nonce'])) {
    $GLOBALS['csp_nonce'] = base64_encode(random_bytes(16));
}

// Load security configuration early so $isLocalhost is available below
$securityConfig = require __DIR__ . '/../../config/security.php';

// Utility: check if a header already exists (case-insensitive)
if (!function_exists('header_exists')) {
    function header_exists($name) {
        $name = trim($name);
        foreach (headers_list() as $header) {
            if (stripos($header, $name . ':') === 0) {
                return true;
            }
        }
        return false;
    }
}

// Add header only if not already set
if (!function_exists('safe_header')) {
    function safe_header($string) {
        [$name] = explode(":", $string, 2);
        if (!header_exists(trim($name))) {
            header($string);
        }
    }
}

// Detect the raw HTTP host (used for base URL and HTTPS redirect)
$httpHost = '';
if (isset($_SERVER['HTTP_HOST'])) {
    $httpHost = $_SERVER['HTTP_HOST'];
}
if (!preg_match('/^[a-zA-Z0-9.\-:\[\]]+$/', $httpHost)) {
    $httpHost = 'localhost';
}

// Localhost detection comes from config/security.php â€” single source of truth
$isLocalhost = $securityConfig['is_localhost'];

// Detect HTTPS (direct or via trusted reverse proxy)
$trustedProxiesRaw = (string) (class_exists(\App\Core\Dotenv::class) ? \App\Core\Dotenv::get('TRUSTED_PROXY_IPS', '') : getenv('TRUSTED_PROXY_IPS'));
$trustedProxies = array_filter(array_map('trim', explode(',', $trustedProxiesRaw)));
$remoteAddr = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$isFromTrustedProxy = !empty($trustedProxies) && in_array($remoteAddr, $trustedProxies, true);

$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
if ($isFromTrustedProxy && !empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
    $isHttps = true;
}
// ------------------------------------------------------------------

// Force HTTPS redirect (only in production, not localhost, not already HTTPS)
if ($isProduction && !$isLocalhost && !$isHttps) {
    if (!headers_sent()) {
        $redirectURL = 'https://' . $httpHost . $_SERVER['REQUEST_URI'];
        header("Location: $redirectURL", true, 301);
        exit();
    }
}

// Security headers
safe_header("X-Powered-By: ");
safe_header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
safe_header("Pragma: no-cache");
safe_header("Expires: 0");
// Managed by public/.htaccess: X-Content-Type-Options: nosniff
safe_header("X-Frame-Options: DENY");
safe_header("Referrer-Policy: strict-origin-when-cross-origin");
safe_header("X-Permitted-Cross-Domain-Policies: none");
safe_header("Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=(), usb=()");

// Keep opener relationship intact across all page navigations so Google Tag Assistant stays connected
if ($isHttps) {
    safe_header("Cross-Origin-Opener-Policy: unsafe-none");
}

// HSTS only on HTTPS
if ($isHttps) {
    // Managed by public/.htaccess: Strict-Transport-Security
}

// Content Security Policy (CSP)
$nonce = $GLOBALS['csp_nonce'];
$csp = "default-src 'self'; "
     . "base-uri 'self'; "
     . "object-src 'none'; "
     . "frame-ancestors 'self'; "

// Script sources - Nonce-based + Google Tag Manager / Tag Assistant
     . "script-src 'wasm-unsafe-eval' 'self' 'nonce-{$nonce}' "
     . "https://cdn.jsdelivr.net "
     . "https://www.googletagmanager.com "
     . "https://*.googletagmanager.com "
     . "https://googletagmanager.com "
     . "https://tagmanager.google.com "
     . "https://tagassistant.google.com "
     . "https://www.google-analytics.com "
     . "https://*.google-analytics.com "
     . "https://analytics.google.com "
     . "https://*.analytics.google.com "
     . "https://connect.facebook.net "
     . "https://www.instagram.com "
     . "https://platform.instagram.com "
     . "https://www.tiktok.com "
     . "https://s0.wp.com https://s1.wp.com https://s2.wp.com; "

// Style sources - includes Google Fonts & Tag Assistant preview badge styles
     . "style-src 'self' 'unsafe-inline' "
     . "https://cdn.jsdelivr.net "
     . "https://fonts.googleapis.com "
     . "https://googletagmanager.com "
     . "https://tagmanager.google.com "
     . "https://tagassistant.google.com "
     . "https://www.googletagmanager.com "
     . "https://sf16-website-login.neutral.ttwstatic.com; "

// Image sources
     . "img-src 'self' data: blob: https: "
     . "https://www.googletagmanager.com "
     . "https://*.google-analytics.com "
     . "https://*.googletagmanager.com "
     . "https://ssl.gstatic.com "
     . "https://www.gstatic.com "
     . "https://*.g.doubleclick.net "
     . "https://*.google.com "
     . "https://www.google.com "
     . "https://p16-va.tiktokcdn.com "
     . "https://www.facebook.com "
     . "https://scontent.xx.fbcdn.net; "

// Connection sources
     . "connect-src blob: 'self' "
     . "https://ipinfo.io "
     . "https://www.googletagmanager.com "
     . "https://*.googletagmanager.com "
     . "https://tagassistant.google.com "
     . "https://www.google-analytics.com "
     . "https://*.google-analytics.com "
     . "https://analytics.google.com "
     . "https://*.analytics.google.com "
     . "https://www.google.com "
     . "https://*.google.com "
     . "https://*.g.doubleclick.net "
     . "https://pagead2.googlesyndication.com "
     . "https://region1.google-analytics.com "
     . "https://region1.analytics.google.com "
     . "https://stats.g.doubleclick.net "
     . "https://www.instagram.com "
     . "https://www.tiktok.com "
     . "https://www.facebook.com; "

// Font sources
     . "font-src 'self' data: blob: https://fonts.gstatic.com https://cdn.jsdelivr.net; "

// Frame sources
     . "frame-src 'self' "
     . "https://www.googletagmanager.com "
     . "https://googletagmanager.com "
     . "https://tagmanager.google.com "
     . "https://tagassistant.google.com "
     . "https://www.google.com "
     . "https://www.youtube.com "
     . "https://youtube.com "
     . "https://www.facebook.com "
     . "https://connect.facebook.net "
     . "https://www.instagram.com "
     . "https://platform.instagram.com "
     . "https://www.tiktok.com "
     . "https://www.tiktokcdn.com; "

// Media sources
     . "media-src 'self' data: blob:; "

// Worker sources
     . "worker-src blob: 'self' blob:; "
     . "child-src 'self' blob:; "

// Form submissions restricted to same-origin endpoints
     . "form-action 'self';";

safe_header("Content-Security-Policy: $csp");

// Define base URL
$protocol = 'http';
if ($isHttps) {
    $protocol = 'https';
}
$host = 'localhost';
if ($httpHost) {
    $host = $httpHost;
}
$scriptDir = dirname($_SERVER['SCRIPT_NAME']);
$scriptDir = rtrim($scriptDir, '/\\');
$base = $protocol . '://' . $host . $scriptDir;

$baseImg = $base . '/uploads/media/';
$baseImgThumb = $base . '/uploads/media/thumbs/thumb_';

// Set as globals
$GLOBALS['base'] = $base;
$GLOBALS['baseImg'] = $baseImg;
$GLOBALS['baseImgThumb'] = $baseImgThumb;
$GLOBALS['is_localhost'] = $isLocalhost;
$GLOBALS['is_https'] = $isHttps;
$GLOBALS['is_production'] = $isProduction;
$GLOBALS['app_env'] = $appEnv;

// Unified exception handler (loads views/errors/500.php cleanly)
set_exception_handler(function ($exception) {
    error_log("Uncaught Exception: " . $exception->getMessage() . " in " . $exception->getFile() . ":" . $exception->getLine());
    while (ob_get_level() > 0) { ob_end_clean(); }
    if (($GLOBALS['app_env'] ?? '') === 'local') {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
        echo "DEBUG MODE - Exception Detail:\n\n";
        echo get_class($exception) . ": " . $exception->getMessage() . "\n";
        echo "File: " . $exception->getFile() . ":" . $exception->getLine() . "\n\n";
        echo "Stack trace:\n" . $exception->getTraceAsString() . "\n";
        exit();
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }
    
    $file = __DIR__ . '/../../views/errors/500.php';
    if (file_exists($file)) {
        $pageTitle = '500 Internal Server Error';
        require $file;
    } else {
        echo '<!DOCTYPE html><html><head><title>Server Error</title>'
             . '<meta name="viewport" content="width=device-width, initial-scale=1">'
             . '<style>body{font-family:sans-serif;max-width:600px;margin:50px auto;padding:20px;text-align:center}'
             . 'h1{color:#dc3545}</style></head><body>'
             . '<h1>500 - Internal Server Error</h1>'
             . '<p>Something went wrong. Please try again later.</p>'
             . '</body></html>';
    }
    exit();
}); 
