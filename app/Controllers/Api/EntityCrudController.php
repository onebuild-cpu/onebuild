<?php
declare(strict_types=1);
namespace App\Controllers\Api;
use App\Services\ApiTokenAuth;
use App\Services\EntitySchemaRegistry;
use App\Services\EntityWriter;
use InvalidArgumentException;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;
final class EntityCrudController
{
private readonly EntitySchemaRegistry $registry;
private readonly EntityWriter $writer;
private readonly ApiTokenAuth $tokenAuth;
public function __construct(private readonly PDO $pdo)
{
$this->registry = new EntitySchemaRegistry($this->pdo);
$this->writer = new EntityWriter($this->pdo, $this->registry);
$this->tokenAuth = new ApiTokenAuth($this->pdo);
}
public function index(string $slug): void
{
$this->authorize($slug, 'read');
try {
$schema = $this->registry->findActiveSchemaBySlug($slug);
if ($schema === null) {
$this->json(['error' => 'Entity not found'], 404);
return;
}
$table = $this->registry->toTableName((string) $schema['slug']);
$allowedCols = $this->extractAllowedColumns((string) $schema['fields_json']);
$limit = min(100, max(1, (int) ($_GET['limit'] ?? 20)));
$offset = max(0, (int) ($_GET['offset'] ?? 0));
$orderCol = strtolower(trim((string) ($_GET['order_by'] ?? 'id')));
if ($orderCol !== 'id' && !isset($allowedCols[$orderCol])) {
$orderCol = 'id';
}
$orderDir = strtoupper(trim((string) ($_GET['order_dir'] ?? 'DESC'))) === 'ASC' ? 'ASC' : 'DESC';
$sql = sprintf(
'SELECT * FROM `%s` ORDER BY `%s` %s LIMIT :limit OFFSET :offset',
$table,
$orderCol,
$orderDir
);
$stmt = $this->pdo->prepare($sql);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$this->json([
'entity' => $schema['slug'],
'data'   => $rows,
'meta'   => [
'limit'  => $limit,
'offset' => $offset,
'count'  => count($rows),
],
], 200);
} catch (Throwable $e) {
$this->handleException($e);
}
}
public function show(string $slug, int $id): void
{
$this->authorize($slug, 'read');
try {
if ($id <= 0) {
$this->json(['error' => 'Invalid id'], 400);
return;
}
$schema = $this->registry->findActiveSchemaBySlug($slug);
if ($schema === null) {
$this->json(['error' => 'Entity not found'], 404);
return;
}
$table = $this->registry->toTableName((string) $schema['slug']);
$stmt = $this->pdo->prepare(sprintf('SELECT * FROM `%s` WHERE `id` = :id LIMIT 1', $table));
$stmt->execute([':id' => $id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) {
$this->json(['error' => 'Record not found'], 404);
return;
}
$this->json(['entity' => $schema['slug'], 'data' => $row], 200);
} catch (Throwable $e) {
$this->handleException($e);
}
}
public function store(string $slug): void
{
$this->authorize($slug, 'write');
try {
$payload = $this->readJsonBody();
$id = $this->writer->insert($slug, $payload);
$this->json(['entity' => $slug, 'id' => $id], 201);
} catch (Throwable $e) {
$this->handleException($e);
}
}
public function update(string $slug, int $id): void
{
$this->authorize($slug, 'write');
try {
$payload = $this->readJsonBody();
$affected = $this->writer->update($slug, $id, $payload);
if ($affected === 0 && !$this->writer->exists($slug, $id)) {
$this->json(['error' => 'Record not found'], 404);
return;
}
$this->json(['entity' => $slug, 'id' => $id, 'affected' => $affected], 200);
} catch (Throwable $e) {
$this->handleException($e);
}
}
public function destroy(string $slug, int $id): void
{
$this->authorize($slug, 'delete');
try {
$affected = $this->writer->delete($slug, $id);
if ($affected === 0) {
$this->json(['error' => 'Record not found'], 404);
return;
}
$this->json(['entity' => $slug, 'id' => $id, 'affected' => $affected], 200);
} catch (Throwable $e) {
$this->handleException($e);
}
}
private function authorize(string $slug, string $requiredScope): void
{
$header = (string) (
$_SERVER['HTTP_AUTHORIZATION']
?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
?? (function_exists('getallheaders') ? (getallheaders()['Authorization'] ?? '') : '')
);
$token = '';
if (preg_match('/^Bearer\s+(.+)$/i', trim($header), $m)) {
$token = trim($m[1]);
}
try {
$this->tokenAuth->authenticate($token, $slug, $requiredScope);
} catch (PDOException $e) {
$this->handleException($e);
exit();
} catch (RuntimeException $e) {
$msg = $e->getMessage();
$status = str_contains(strtolower($msg), 'rate limit') ? 429
: (str_contains(strtolower($msg), 'scope') || str_contains(strtolower($msg), 'permitted') ? 403 : 401);
$this->json(['error' => $msg], $status);
exit();
}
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
* @return array<string, bool>
*/
private function extractAllowedColumns(string $fieldsJson): array
{
$fields = json_decode($fieldsJson, true, 512, JSON_THROW_ON_ERROR);
$cols = [];
if (is_array($fields)) {
foreach ($fields as $field) {
if (is_array($field) && isset($field['name'])) {
$col = $this->registry->assertColumnName((string) $field['name']);
$cols[$col] = true;
}
}
}
return $cols;
}
private function handleException(Throwable $e): void
{
if ($e instanceof InvalidArgumentException) {
$this->json(['error' => $e->getMessage()], 400);
return;
}
// PDOException adalah turunan RuntimeException, jadi harus dicek lebih dulu.
if ($e instanceof PDOException) {
// Kosong, di luar rentang, terpotong, wajib diisi, tipe salah, terlalu panjang.
$invalidValue = in_array((int) ($e->errorInfo[1] ?? 0), [1048, 1264, 1265, 1292, 1364, 1366, 1406], true);
if ($invalidValue) {
$this->json(['error' => 'A field is missing or has an invalid value.'], 422);
return;
}
error_log('Entity API: ' . $e->getMessage());
$this->json(['error' => 'Internal server error'], 500);
return;
}
if ($e instanceof RuntimeException) {
$this->json(['error' => $e->getMessage()], 404);
return;
}
error_log('Entity API: ' . $e->getMessage());
$this->json(['error' => 'Internal server error'], 500);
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
}