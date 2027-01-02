<?php
namespace App\Controllers;

use PDO;
use App\Core\Controller;
use App\Core\CsrfProtection;
use App\Core\QueryCompiler;
use App\Models\DynamicQueryModel;
use Throwable;

class AdminQueryController extends Controller
{
    private DynamicQueryModel $model;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->model = new DynamicQueryModel($pdo);
    }

    public function index(): void
    {
        $this->requireAdmin();
        $queries = $this->model->findAllOrdered();
        $this->view('dashboard/queries/index', [
            'pageTitle'       => 'Dynamic Queries & Shortcodes',
            'metaDescription' => 'Manage dynamic database queries and shortcodes',
            'currentPage'     => 'queries',
            'queries'         => $queries,
        ]);
    }

    public function create(): void
    {
        $this->requireAdmin();
        $this->view('dashboard/queries/form', [
            'pageTitle'       => 'Buat Query Baru',
            'metaDescription' => 'Build a new dynamic query shortcode',
            'currentPage'     => 'queries',
            'query'           => null,
            'schema'          => QueryCompiler::withDynamicSchemas($this->pdo, static fn(): array => QueryCompiler::getSchema()),
            'relationHints'   => QueryCompiler::getRelationHints(),
            'maxJoins'        => QueryCompiler::MAX_JOINS,
        ]);
    }

    public function store(): void
    {
        // Menyimpan query custom bisa menghasilkan <script> yang tampil dengan
        // nonce CSP sah lewat shortcode di Site Page. Dibatasi ke root saja.
        $this->requireRoot();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Method Not Allowed'); }
        CsrfProtection::requireValidToken();
        $data = $this->collectAndValidate();
        if ($data === null) {
            return;
        }

        $this->model->insert($data);
        $this->redirect('/dashboard/queries?success=created');
    }

    public function edit(int $id): void
    {
        $this->requireAdmin();
        $query = $this->model->find($id);
        if (!$query) {
            $this->redirect('/dashboard/queries?error=not_found');
            return;
        }

        $this->view('dashboard/queries/form', [
            'pageTitle'       => 'Edit Query: ' . $query['name'],
            'metaDescription' => 'Edit dynamic query shortcode',
            'currentPage'     => 'queries',
            'query'           => $query,
            'schema'          => QueryCompiler::withDynamicSchemas($this->pdo, static fn(): array => QueryCompiler::getSchema()),
            'relationHints'   => QueryCompiler::getRelationHints(),
            'maxJoins'        => QueryCompiler::MAX_JOINS,
        ]);
    }

    public function update(int $id): void
    {
        // Sama seperti store(): hanya root yang boleh mengubah isi query custom.
        $this->requireRoot();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Method Not Allowed'); }
        CsrfProtection::requireValidToken();
        $existing = $this->model->find($id);
        if (!$existing) {
            $this->redirect('/dashboard/queries?error=not_found');
            return;
        }

        $data = $this->collectAndValidate($id);
        if ($data === null) {
            return;
        }

        $this->model->update($id, $data);
        $this->redirect('/dashboard/queries?success=updated');
    }

    public function delete(int $id): void
    {
        $this->requireAdmin();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Method Not Allowed'); }
        CsrfProtection::requireValidToken();
        $this->model->delete($id);
        $this->redirect('/dashboard/queries?success=deleted');
    }

    public function preview(): void
    {
        $this->requireAdmin();
        header('Content-Type: application/json; charset=utf-8');

        $raw = file_get_contents('php://input');
        $payload = json_decode($raw ?: '{}', true);
        $config = $payload['config'] ?? [];

        try {
            $compiled = QueryCompiler::withDynamicSchemas($this->pdo, static fn(): array => QueryCompiler::compile($config));
            $rows = QueryCompiler::execute($this->pdo, $config);

            echo json_encode([
                'ok'    => true,
                'sql'   => $compiled['sql'],
                'count' => count($rows),
                'rows'  => array_slice($rows, 0, 10),
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode([
                'ok'    => false,
                'error' => $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    private function collectAndValidate(int $ignoreId = 0): ?array
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        $slug = strtolower(trim((string) ($_POST['slug'] ?? '')));
        $slug = preg_replace('/[^a-z0-9\-_]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-_');
        $configJson = trim((string) ($_POST['config_json'] ?? '{}'));
        $templateHtml = (string) ($_POST['template_html'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($name === '' || $slug === '') {
            $this->redirect('/dashboard/queries?error=invalid_input');
            return null;
        }

        if ($this->model->slugExists($slug, $ignoreId)) {
            $this->redirect('/dashboard/queries?error=slug_exists');
            return null;
        }

        $decoded = json_decode($configJson, true);
        if (!is_array($decoded)) {
            $this->redirect('/dashboard/queries?error=invalid_json');
            return null;
        }

        $joins = is_array($decoded['joins'] ?? null) ? $decoded['joins'] : [];
        $decoded['joins'] = array_values(array_filter($joins, static function ($j) {
            return is_array($j)
                && trim((string) ($j['table'] ?? '')) !== ''
                && trim((string) ($j['left_col'] ?? '')) !== ''
                && trim((string) ($j['right_col'] ?? '')) !== '';
        }));
        $decoded['distinct'] = !empty($decoded['distinct']);
        try {
            QueryCompiler::withDynamicSchemas($this->pdo, static fn(): array => QueryCompiler::compile($decoded));
        } catch (Throwable $e) {
            $this->redirect('/dashboard/queries?error=compile_failed');
            return null;
        }

        return [
            'name'          => $name,
            'slug'          => $slug,
            'config_json'   => json_encode($decoded, JSON_UNESCAPED_UNICODE),
            'template_html' => $templateHtml,
            'is_active'     => $isActive,
        ];
    }
}




