<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
require_once __DIR__ . '/../app/Core/Autoloader.php';
App\Core\Autoloader::register();
App\Core\Autoloader::addNamespace('App', __DIR__ . '/../app');
App\Core\Dotenv::load();
$appEnv = App\Core\Dotenv::get('APP_ENV', 'production');
$appEnv = (string) $appEnv;
if ($appEnv === 'local' || $appEnv === 'development') {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
}
$securityConfig = require __DIR__ . '/../config/security.php';
if ($securityConfig['cookie_httponly']) {
    ini_set('session.cookie_httponly', '1');
} else {
    ini_set('session.cookie_httponly', '0');
}
if ($securityConfig['cookie_secure']) {
    ini_set('session.cookie_secure', '1');
} else {
    ini_set('session.cookie_secure', '0');
}
if ($securityConfig['use_strict_mode']) {
    ini_set('session.use_strict_mode', '1');
} else {
    ini_set('session.use_strict_mode', '0');
}
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_samesite', $securityConfig['cookie_samesite']);
ini_set('session.gc_maxlifetime', (string)$securityConfig['session_timeout']);
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => $securityConfig['cookie_secure'],
    'httponly' => $securityConfig['cookie_httponly'],
    'samesite' => $securityConfig['cookie_samesite']
]);
$sessionPath = __DIR__ . '/../storage/sessions';
if (!is_dir($sessionPath)) {
    @mkdir($sessionPath, 0755, true);
}
if (is_writable($sessionPath)) {
    ini_set('session.save_path', $sessionPath);
}
$isTokenApi = str_contains((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/api/entities/');
if (!$isTokenApi && session_status() === PHP_SESSION_NONE) {
    session_start();
    if (!isset($_SESSION['last_regeneration'])) {
        $_SESSION['last_regeneration'] = time();
    } elseif (time() - $_SESSION['last_regeneration'] > $securityConfig['session_regenerate_interval']) {
        $sessionBackup = $_SESSION;
        session_regenerate_id(false);
        $_SESSION = $sessionBackup;
        $_SESSION['last_regeneration'] = time();
    }
}
require_once __DIR__ . '/../app/Core/FrameworkHeader.php';
$pdo = require_once __DIR__ . '/../config/database.php';
$router = new \App\Core\Router($pdo);
$router->addRoute('', 'HomeController', 'index');
$router->addRoute('search', 'PublicSearchController', 'index');
$router->addRoute('search/([a-z0-9-]+)', 'PublicSearchController', 'show');
$router->addRoute('artikel', 'PublicArticleController', 'index');
$router->addRoute('artikel/([a-z0-9-]+)', 'PublicArticleController', 'show');
$router->addRoute('sitemap\.xml', 'SitemapController', 'index');
$router->addRoute('sitemap-articles\.xml', 'SitemapController', 'articles');
$router->addRoute('sitemap-search\.xml', 'SitemapController', 'search');
$router->addRoute('about', 'PageController', 'about');
$router->addRoute('contact', 'PageController', 'contact');
$router->addRoute('privacy', 'PageController', 'privacy');
$router->addRoute('terms', 'PageController', 'terms');
$router->addRoute('disclosure', 'PageController', 'disclosure');
$router->addRoute('login', 'AuthController', 'showLogin');
$router->addRoute('login/submit', 'AuthController', 'login');
$router->addRoute('logout', 'AuthController', 'logout');
$router->addRoute('register', 'AuthController', 'showRegister');
$router->addRoute('register/submit', 'AuthController', 'register');
$router->addRoute('verify-email/([a-zA-Z0-9]+)', 'AuthController', 'verifyEmail');
$router->addRoute('member', 'MemberAreaController', 'index');
$router->addRoute('member/profile', 'MemberAreaController', 'profile');
$router->addRoute('dashboard', 'DashboardController', 'index');
$router->addRoute('dashboard/profile', 'DashboardController', 'profile');
$router->addRoute('dashboard/search', 'AdminSearchController', 'index');
$router->addRoute('dashboard/search/(\d+)/toggle', 'AdminSearchController', 'toggleSitemap');
$router->addRoute('dashboard/search-analytics', 'AdminSearchController', 'index');
$router->addRoute('dashboard/search-analytics/(\d+)/toggle', 'AdminSearchController', 'toggleSitemap');
$router->addRoute('dashboard/search-analytics/(\d+)/promote', 'AdminSearchController', 'promote');
$router->addRoute('dashboard/search-analytics/(\d+)/unpromote', 'AdminSearchController', 'unpromote');
$router->addRoute('dashboard/search-analytics/(\d+)/edit', 'AdminSearchController', 'editSeo');
$router->addRoute('dashboard/search-analytics/(\d+)/update', 'AdminSearchController', 'updateSeo');
$router->addRoute('dashboard/admins', 'AdminUserController', 'index');
$router->addRoute('dashboard/admins/create', 'AdminUserController', 'create');
$router->addRoute('dashboard/admins/store', 'AdminUserController', 'store');
$router->addRoute('dashboard/admins/(\d+)/edit', 'AdminUserController', 'edit');
$router->addRoute('dashboard/admins/(\d+)/update', 'AdminUserController', 'update');
$router->addRoute('dashboard/admins/(\d+)/delete', 'AdminUserController', 'delete');
$router->addRoute('dashboard/admins/(\d+)/verify', 'AdminUserController', 'verify');
$router->addRoute('dashboard/admins/(\d+)/unverify', 'AdminUserController', 'unverify');
$router->addRoute('dashboard/members', 'MemberController', 'index');
$router->addRoute('dashboard/members/export', 'MemberController', 'exportAudience');
$router->addRoute('dashboard/members/(\d+)/activate', 'MemberController', 'activate');
$router->addRoute('dashboard/members/(\d+)/ban', 'MemberController', 'ban');
$router->addRoute('dashboard/articles', 'AdminBlogController', 'index');
$router->addRoute('dashboard/articles/create', 'AdminBlogController', 'create');
$router->addRoute('dashboard/articles/store', 'AdminBlogController', 'store');
$router->addRoute('dashboard/articles/(\d+)/edit', 'AdminBlogController', 'edit');
$router->addRoute('dashboard/articles/(\d+)/update', 'AdminBlogController', 'update');
$router->addRoute('dashboard/articles/(\d+)/delete', 'AdminBlogController', 'delete');
$router->addRoute('dashboard/articles/(\d+)/toggle', 'AdminBlogController', 'toggleStatus');
$router->addRoute('dashboard/categories', 'AdminCategoryController', 'index');
$router->addRoute('dashboard/categories/create', 'AdminCategoryController', 'create');
$router->addRoute('dashboard/categories/store', 'AdminCategoryController', 'store');
$router->addRoute('dashboard/categories/(\d+)/edit', 'AdminCategoryController', 'edit');
$router->addRoute('dashboard/categories/(\d+)/update', 'AdminCategoryController', 'update');
$router->addRoute('dashboard/categories/(\d+)/delete', 'AdminCategoryController', 'delete');
$router->addRoute('dashboard/site-pages', 'AdminSitePageController', 'index');
$router->addRoute('dashboard/site-pages/([a-z0-9-]+)/edit', 'AdminSitePageController', 'edit');
$router->addRoute('dashboard/site-pages/([a-z0-9-]+)/update', 'AdminSitePageController', 'update');
$router->addRoute('dashboard/pages', 'AdminPageController', 'index');
$router->addRoute('dashboard/pages/create', 'AdminPageController', 'create');
$router->addRoute('dashboard/pages/store', 'AdminPageController', 'store');
$router->addRoute('dashboard/pages/(\d+)/edit', 'AdminPageController', 'edit');
$router->addRoute('dashboard/pages/(\d+)/update', 'AdminPageController', 'update');
$router->addRoute('dashboard/pages/(\d+)/delete', 'AdminPageController', 'delete');
$router->addRoute('dashboard/queries', 'AdminQueryController', 'index');
$router->addRoute('dashboard/queries/create', 'AdminQueryController', 'create');
$router->addRoute('dashboard/queries/store', 'AdminQueryController', 'store');
$router->addRoute('dashboard/queries/preview', 'AdminQueryController', 'preview');
$router->addRoute('dashboard/queries/(\d+)/edit', 'AdminQueryController', 'edit');
$router->addRoute('dashboard/queries/(\d+)/update', 'AdminQueryController', 'update');
$router->addRoute('dashboard/queries/(\d+)/delete', 'AdminQueryController', 'delete');
$router->addRoute('telegram/webhook', 'TelegramWebhookController', 'webhook');
$router->addRoute('dashboard/theme', 'AdminThemeController', 'index');
$router->addRoute('dashboard/theme/create', 'AdminThemeController', 'create');
$router->addRoute('dashboard/theme/store', 'AdminThemeController', 'store');
$router->addRoute('dashboard/theme/layouts', 'AdminThemeController', 'layouts');
$router->addRoute('dashboard/theme/layouts/save', 'AdminThemeController', 'saveLayouts');
$router->addRoute('dashboard/theme/(\d+)/edit', 'AdminThemeController', 'edit');
$router->addRoute('dashboard/theme/(\d+)/update', 'AdminThemeController', 'update');
$router->addRoute('dashboard/theme/(\d+)/delete', 'AdminThemeController', 'delete');
$router->addRoute('dashboard/media', 'AdminMediaController', 'index');
$router->addRoute('dashboard/media/upload', 'AdminMediaController', 'upload');
$router->addRoute('dashboard/media/list', 'AdminMediaController', 'listJson');
$router->addRoute('dashboard/media/(\d+)/delete', 'AdminMediaController', 'delete');
$router->addRoute('dashboard/settings', 'AdminSettingController', 'index');
$router->addRoute('dashboard/settings/update', 'AdminSettingController', 'update');
$router->addRoute('dashboard/chat-leads', 'ChatLeadsController', 'index');
$router->addRoute('dashboard/chat-leads/view', 'ChatLeadsController', 'show');
$router->addRoute('dashboard/chat-leads/status', 'ChatLeadsController', 'updateStatus');
$router->addRoute('dashboard/chat-kb', 'ChatKbController', 'index');
$router->addRoute('dashboard/chat-kb/edit', 'ChatKbController', 'edit');
$router->addRoute('dashboard/chat-kb/save', 'ChatKbController', 'save');
$router->addRoute('chat', 'ChatController', 'index');
$router->addRoute('chat/send', 'ChatController', 'send');
$router->addRoute('dashboard/entities', 'Api\EntitySchemaAdminController', 'index');
$router->addRoute('dashboard/entities/create', 'Api\EntitySchemaAdminController', 'createEntity');
$router->addRoute('dashboard/entities/tokens', 'Api\EntitySchemaAdminController', 'issueToken');
$router->addRoute('dashboard/entities/tokens/([0-9]+)/revoke', 'Api\EntitySchemaAdminController', 'revokeToken');
$router->addRoute('dashboard/entity-relations', 'Api\EntitySchemaAdminController', 'relations');
$router->addRoute('dashboard/entities/relations/([a-z0-9_]+)', 'Api\EntitySchemaAdminController', 'getRelations');
$router->addRoute('dashboard/entities/relations', 'Api\EntitySchemaAdminController', 'saveRelation');
$router->addRoute('dashboard/entities/relations/([0-9]+)/delete', 'Api\EntitySchemaAdminController', 'deleteRelation');
$router->addRoute('api/entities/([a-z0-9_]+)/([0-9]+)', 'Api\EntityApiController', 'item');
$router->addRoute('api/entities/([a-z0-9_]+)', 'Api\EntityApiController', 'collection');
$router->addRoute('([a-z0-9-]+)', 'PageController', 'show');
$requestUri = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?? '');
$scriptDir = dirname($_SERVER['SCRIPT_NAME']);
if ($scriptDir !== '/' && $scriptDir !== '\\') {
    if (stripos($requestUri, $scriptDir) === 0) {
        $requestUri = substr($requestUri, strlen($scriptDir));
    }
}
if (stripos($requestUri, '/public') === 0) {
    $requestUri = substr($requestUri, strlen('/public'));
}
$requestUri = trim($requestUri, '/');
$GLOBALS['requestUri'] = $requestUri;
$router->dispatch($requestUri);