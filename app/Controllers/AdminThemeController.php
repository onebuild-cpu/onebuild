<?php
namespace App\Controllers;

use PDO;
use App\Core\Controller;
use App\Core\CsrfProtection;
use App\Models\CustomAssetModel;

class AdminThemeController extends Controller
{
    private CustomAssetModel $model;
    private string $publicDir;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->model = new CustomAssetModel($pdo);
        $this->publicDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public';
    }

    public function index(): void
    {
        $this->requireAdmin();
        $assets = $this->model->findAllOrdered();
        $this->view('dashboard/theme/index', [
            'pageTitle'       => 'Custom CSS / JS',
            'metaDescription' => 'Kelola custom CSS, JS, dan layout frontend',
            'currentPage'     => 'theme-assets',
            'assets'          => $assets,
        ]);
    }

    public function create(): void
    {
        $this->requireAdmin();
        $this->view('dashboard/theme/form', [
            'pageTitle'       => 'Tambah CSS / JS',
            'metaDescription' => 'Buat snippet CSS atau JS baru',
            'currentPage'     => 'theme-assets',
            'asset'           => null,
        ]);
    }

    public function store(): void
    {
        $this->requireAdmin();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Method Not Allowed'); }
        CsrfProtection::requireValidToken();
        $data = $this->collectData();
        if ($data === null) {
            return;
        }
        if (($data['type'] ?? '') === 'js' && ($_SESSION['role'] ?? '') !== 'root') {
            http_response_code(403);
            exit('Forbidden: Only root can create JavaScript snippets.');
        }
        $this->model->insert($data);
        $this->model->rebuildStaticBundles($this->publicDir);
        $this->redirect('/dashboard/theme?success=created');
    }

    public function edit(int $id): void
    {
        $this->requireAdmin();
        $asset = $this->model->findById($id);
        if (!$asset) {
            $this->redirect('/dashboard/theme?error=not_found');
            return;
        }
        $this->view('dashboard/theme/form', [
            'pageTitle'       => 'Edit: ' . $asset['name'],
            'metaDescription' => 'Edit snippet CSS atau JS',
            'currentPage'     => 'theme-assets',
            'asset'           => $asset,
        ]);
    }

    public function update(int $id): void
    {
        $this->requireAdmin();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Method Not Allowed'); }
        CsrfProtection::requireValidToken();
        $existing = $this->model->findById($id);
        if (!$existing) {
            $this->redirect('/dashboard/theme?error=not_found');
            return;
        }
        $data = $this->collectData($id);
        if ($data === null) {
            return;
        }
        if ((($existing['type'] ?? '') === 'js' || ($data['type'] ?? '') === 'js') && ($_SESSION['role'] ?? '') !== 'root') {
            http_response_code(403);
            exit('Forbidden: Only root can modify JavaScript snippets.');
        }
        $this->model->update($id, $data);
        $this->model->rebuildStaticBundles($this->publicDir);
        $this->redirect('/dashboard/theme?success=updated');
    }

    public function delete(int $id): void
    {
        $this->requireAdmin();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Method Not Allowed'); }
        CsrfProtection::requireValidToken();
        $asset = $this->model->findById($id);
        if ($asset && (($asset["type"] ?? "") === "js") && (($_SESSION["role"] ?? "") !== "root")) {
            http_response_code(403);
            exit("Forbidden: Only root can delete JavaScript snippets.");
        }
        $this->model->delete($id);
        $this->model->rebuildStaticBundles($this->publicDir);
        $this->redirect('/dashboard/theme?success=deleted');
    }

    public function layouts(): void
    {
        $this->requireAdmin();
        $navbar = $this->model->getLayout('navbar') ?: ['html_content' => '', 'is_active' => 0];
        $footer = $this->model->getLayout('footer') ?: ['html_content' => '', 'is_active' => 0];

        $this->view('dashboard/theme/layouts', [
            'pageTitle'       => 'Frontend Layout (Navbar & Footer)',
            'metaDescription' => 'Edit HTML navbar dan footer khusus halaman publik',
            'currentPage'     => 'theme-layouts',
            'navbar'          => $navbar,
            'footer'          => $footer,
        ]);
    }

    public function saveLayouts(): void
    {
        $this->requireAdmin();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Method Not Allowed'); }
        CsrfProtection::requireValidToken();
        $navHtml = (string) ($_POST['navbar_html'] ?? '');
        $navActive = isset($_POST['navbar_active']) ? 1 : 0;
        $footHtml = (string) ($_POST['footer_html'] ?? '');
        $footActive = isset($_POST['footer_active']) ? 1 : 0;

        if (strlen($navHtml) > 512000 || strlen($footHtml) > 512000) {
            $this->redirect('/dashboard/theme/layouts?error=layout_too_large');
            return;
        }
        if (strlen($navHtml) > 512000 || strlen($footHtml) > 512000) { $this->redirect('/dashboard/theme/layouts?error=layout_too_large'); return; }
        $this->model->saveLayout('navbar', $navHtml, $navActive);
        $this->model->saveLayout('footer', $footHtml, $footActive);

        $this->redirect('/dashboard/theme/layouts?success=saved');
    }

    private function collectData(int $ignoreId = 0): ?array
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        $slug = strtolower(trim((string) ($_POST['slug'] ?? '')));
        $slug = trim((string) preg_replace('/[^a-z0-9\-_]+/', '-', $slug), '-_');
        $type = in_array($_POST['type'] ?? '', ['css', 'js'], true) ? $_POST['type'] : 'css';
        $scope = in_array($_POST['scope'] ?? '', ['frontend', 'global'], true) ? $_POST['scope'] : 'frontend';
        $content = (string) ($_POST['content'] ?? '');
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($name === '' || $slug === '') {
            $this->redirect('/dashboard/theme?error=invalid_input');
            return null;
        }
        if ($this->model->slugExists($slug, $ignoreId)) {
            $this->redirect('/dashboard/theme?error=slug_exists');
            return null;
        }

        return [
            'name'       => $name,
            'slug'       => $slug,
            'type'       => $type,
            'scope'      => $scope,
            'content'    => $content,
            'sort_order' => $sortOrder,
            'is_active'  => $isActive,
        ];
    }
}





