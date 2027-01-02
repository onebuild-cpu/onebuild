<?php
declare(strict_types=1);
namespace App\Controllers\Api;
use App\Core\CsrfProtection;
use App\Services\EntitySchemaRegistry;
use App\Services\EntityWriter;
use DomainException;
use InvalidArgumentException;
use PDO;
use Throwable;
final class EntitySchemaAdminController
{
private readonly EntitySchemaRegistry $registry;
private readonly EntityWriter $writer;
public function __construct(private readonly PDO $pdo)
{
$this->registry = new EntitySchemaRegistry($this->pdo);
$this->writer = new EntityWriter($this->pdo, $this->registry);
}
public function index(): void
{
if (!$this->isVerifiedRoot()) {
http_response_code(403);
echo 'Forbidden: root required';
return;
}
$this->pruneExpiredRateLimits();
$schemas = $this->pdo->query(
'SELECT id, slug, table_name, display_name, is_active, created_at FROM entity_schemas ORDER BY id DESC'
)?->fetchAll(PDO::FETCH_ASSOC) ?: [];
$tokens = $this->pdo->query(
'SELECT id, name, scopes_json, allowed_entities_json, rate_limit_per_min, expires_at, revoked_at, last_used_at, created_at FROM api_tokens ORDER BY id DESC'
)?->fetchAll(PDO::FETCH_ASSOC) ?: [];
$viewFile = dirname(__DIR__, 3) . '/views/dashboard/entities.php';
if (is_file($viewFile)) {
require $viewFile;
return;
}
$this->json(['ok' => true, 'schemas' => $schemas, 'tokens' => $tokens], 200);
}
private function pruneExpiredRateLimits(): void
{
try {
$cutoff = time() - 86400;
$stmt = $this->pdo->prepare('DELETE FROM rate_limits WHERE window_start < :cutoff');
$stmt->execute([':cutoff' => $cutoff]);
} catch (Throwable) {
// Abaikan jika tabel rate_limits belum dimigrasikan
}
}
public function createEntity(): void
{
$this->requireRootSessionAndCsrf();
try {
$body = $this->readJsonBody();
$slug = (string) ($body['slug'] ?? '');
$displayName = (string) ($body['display_name'] ?? $slug);
$fields = is_array($body['fields'] ?? null) ? $body['fields'] : [];
$table = $this->writer->createDynamicTable($slug, $displayName, $fields);
$this->json(['ok' => true, 'slug' => $slug, 'table' => $table], 201);
} catch (Throwable $e) {
$this->fail($e);
}
}
public function issueToken(): void
{
$this->requireRootSessionAndCsrf();
try {
$body = $this->readJsonBody();
$name = trim((string) ($body['name'] ?? ''));
if ($name === '') {
throw new InvalidArgumentException('Token name is required.');
}
if (mb_strlen($name, 'UTF-8') > 120) {
throw new InvalidArgumentException('Token name is too long (max 120).');
}
$scopes = is_array($body['scopes'] ?? null) ? $body['scopes'] : ['read'];
if ($scopes === [] || array_filter($scopes, static fn($s): bool => !in_array($s, ['read', 'write', 'delete'], true)) !== []) {
throw new InvalidArgumentException('Scopes must be read, write or delete.');
}
$allowed = is_array($body['allowed_entities'] ?? null) ? $body['allowed_entities'] : [];
if ($allowed === [] || array_filter($allowed, static fn($s): bool => !is_string($s)) !== []) {
throw new InvalidArgumentException('Choose at least one entity, or * for all.');
}
$allowed = array_map(fn(string $s): string => trim($s) === '*' ? '*' : $this->registry->normalizeSlug($s), $allowed);
$limit = max(1, min(600, (int) ($body['rate_limit_per_min'] ?? 60)));
$ttlHours = max(1, min(8760, (int) ($body['ttl_hours'] ?? 720)));
$rawToken = 'ob_live_' . bin2hex(random_bytes(24));
$hash = hash('sha256', $rawToken);
$stmt = $this->pdo->prepare(
'INSERT INTO api_tokens (name, token_hash, scopes_json, allowed_entities_json, rate_limit_per_min, expires_at, revoked_at)
VALUES (:name, :hash, :scopes, :allowed, :limit, DATE_ADD(NOW(), INTERVAL :ttl HOUR), NULL)'
);
$stmt->execute([
':name'    => $name,
':hash'    => $hash,
':scopes'  => json_encode(array_values($scopes), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
':allowed' => json_encode(array_values($allowed), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
':limit'   => $limit,
':ttl'     => $ttlHours,
]);
$this->json([
'ok'    => true,
'id'    => (int) $this->pdo->lastInsertId(),
'name'  => $name,
'token' => $rawToken,
], 201);
} catch (Throwable $e) {
$this->fail($e);
}
}
public function revokeToken(string $id): void
{
$this->requireRootSessionAndCsrf();
if (!ctype_digit($id) || (int) $id <= 0) {
$this->json(['error' => 'Invalid token id'], 400);
return;
}
$stmt = $this->pdo->prepare('UPDATE api_tokens SET revoked_at = NOW() WHERE id = :id AND revoked_at IS NULL');
$stmt->execute([':id' => (int) $id]);
$this->json(['ok' => true, 'id' => (int) $id, 'revoked' => $stmt->rowCount() > 0], 200);
}
/**
* Cek root langsung ke database, supaya root yang diturunkan atau dihapus
* kehilangan akses di request berikutnya.
*/
private function isVerifiedRoot(): bool
{
if (($_SESSION['auth_source'] ?? '') !== 'users' || !empty($_SESSION['member_id']) || empty($_SESSION['user_id'])) {
return false;
}
$stmt = $this->pdo->prepare('SELECT role FROM users WHERE id = :id');
$stmt->execute([':id' => (int) $_SESSION['user_id']]);
return $stmt->fetchColumn() === 'root';
}
private function requireRootSessionAndCsrf(): void
{
if (!$this->isVerifiedRoot()) {
$this->json(['error' => 'Forbidden: root required'], 403);
exit();
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
header('Allow: POST');
$this->json(['error' => 'Method not allowed'], 405);
exit();
}
if (!CsrfProtection::checkRequest()) {
$this->json(['error' => 'Invalid CSRF token'], 419);
exit();
}
}
private function fail(Throwable $e): void
{
if ($e instanceof InvalidArgumentException) {
$this->json(['error' => $e->getMessage()], 400);
return;
}
if ($e instanceof DomainException) {
$this->json(['error' => $e->getMessage()], 409);
return;
}
error_log('Entity admin: ' . $e->getMessage());
$this->json(['error' => 'Internal server error'], 500);
}
/**
* @return array<string, mixed>
*/
private function readJsonBody(): array
{
$raw = file_get_contents('php://input');
if ($raw === false || trim($raw) === '') {
return [];
}
$decoded = json_decode($raw, true);
if (!is_array($decoded)) {
throw new InvalidArgumentException('JSON body must be an object.');
}
return $decoded;
}
/**
* @param array<string, mixed> $payload
*/
private function json(array $payload, int $status): void
{
http_response_code($status);
header('Content-Type: application/json; charset=utf-8');
echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}

    public function getRelations(string $slug): void
    {
        // GET request, cukup cek root tanpa CSRF
        if (!$this->isVerifiedRoot()) {
            $this->json(['error' => 'Forbidden: root required'], 403);
            return;
        }
        try {
            $relations = $this->registry->getRelationsForTable($slug);
            $this->json(['ok' => true, 'relations' => $relations], 200);
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    public function saveRelation(): void
    {
        $this->requireRootSessionAndCsrf();
        try {
            $body = $this->readJsonBody();
            $id = $this->registry->saveRelation($body);
            $this->json(['ok' => true, 'id' => $id], 201);
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    public function deleteRelation(string $id): void
    {
        $this->requireRootSessionAndCsrf();
        if (!ctype_digit($id) || (int) $id <= 0) {
            $this->json(['error' => 'Invalid relation id'], 400);
            return;
        }
        try {
            $deleted = $this->registry->deleteRelation((int) $id);
            $this->json(['ok' => true, 'deleted' => $deleted], 200);
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    public function relations(): void
    {
        if (!$this->isVerifiedRoot()) {
            http_response_code(403);
            echo 'Forbidden: root required';
            return;
        }
        $schemas = $this->pdo->query(
            'SELECT slug, display_name FROM entity_schemas WHERE is_active = 1 ORDER BY display_name ASC'
        )?->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $relations = $this->pdo->query(
            'SELECT * FROM entity_relations ORDER BY id DESC'
        )?->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $csrf = \App\Core\CsrfProtection::getToken();
        $viewFile = dirname(__DIR__, 3) . '/views/dashboard/entity_relations.php';
        if (is_file($viewFile)) {
            require $viewFile;
            return;
        }
        $this->json(['error' => 'View not found'], 404);
    }
}