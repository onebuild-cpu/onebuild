<?php
namespace App\Controllers;

use PDO;
use App\Core\Controller;
use App\Core\CsrfProtection;
use App\Core\ReservedSlugs;
use App\Core\Validator;
use App\Models\CategoryModel;
use App\Models\SeoMetaModel;
use Exception;

class AdminCategoryController extends Controller
{
    private CategoryModel $categoryModel;
    private SeoMetaModel $seoMetaModel;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->categoryModel = new CategoryModel($pdo);
        $this->seoMetaModel = new SeoMetaModel($pdo);
    }

    public function index(): void
    {
        $this->requireAdmin();
        $categories = $this->categoryModel->findAllOrdered();
        foreach ($categories as &$cat) {
            $cat['article_count'] = $this->categoryModel->countArticles((int) $cat['id']);
        }
        unset($cat);

        $this->view('dashboard/categories/index', [
            'pageTitle' => 'Categories',
            'metaDescription' => 'Manage article categories',
            'currentPage' => 'categories',
            'categories' => $categories,
        ]);
    }

    public function create(): void
    {
        $this->requireAdmin();
        $this->view('dashboard/categories/form', [
            'pageTitle' => 'Create Category',
            'currentPage' => 'categories',
            'mode' => 'create',
            'error' => '',
            'old' => ['name' => '', 'slug' => '', 'description' => '', 'is_active' => 1],
            'seoMeta' => [],
        ]);
    }

    public function store(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/dashboard/categories');
            return;
        }
        CsrfProtection::requireValidToken();

        try {
            $data = $this->collectInput(0);
            $seoData = $this->collectSeoInput();
            $newId = $this->categoryModel->insert($data);
            $this->seoMetaModel->saveMeta('category', $newId, $seoData);
            $_SESSION['success'] = 'Category created successfully.';
            $this->redirect('/dashboard/categories');
        } catch (Exception $e) {
            $this->view('dashboard/categories/form', [
                'pageTitle' => 'Create Category',
                'currentPage' => 'categories',
                'mode' => 'create',
                'error' => $e->getMessage(),
                'old' => $_POST,
                'seoMeta' => $_POST,
            ]);
        }
    }

    public function edit(string $id): void
    {
        $this->requireAdmin();
        $id = (int) $id;
        $category = $this->categoryModel->findById($id);
        if (!$category) {
            $_SESSION['error'] = 'Category not found.';
            $this->redirect('/dashboard/categories');
            return;
        }
        $seo = $this->seoMetaModel->findByMeta('category', $id) ?? [];

        $this->view('dashboard/categories/form', [
            'pageTitle' => 'Edit Category',
            'currentPage' => 'categories',
            'mode' => 'edit',
            'category' => $category,
            'error' => '',
            'old' => $category,
            'seoMeta' => $seo,
        ]);
    }

    public function update(string $id): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/dashboard/categories');
            return;
        }
        CsrfProtection::requireValidToken();

        $id = (int) $id;
        $category = $this->categoryModel->findById($id);
        if (!$category) {
            $_SESSION['error'] = 'Category not found.';
            $this->redirect('/dashboard/categories');
            return;
        }

        try {
            $data = $this->collectInput($id);
            $seoData = $this->collectSeoInput();
            $this->categoryModel->update($id, $data);
            $this->seoMetaModel->saveMeta('category', $id, $seoData);
            $_SESSION['success'] = 'Category updated successfully.';
            $this->redirect('/dashboard/categories');
        } catch (Exception $e) {
            $this->view('dashboard/categories/form', [
                'pageTitle' => 'Edit Category',
                'currentPage' => 'categories',
                'mode' => 'edit',
                'category' => $category,
                'error' => $e->getMessage(),
                'old' => $_POST,
                'seoMeta' => $_POST,
            ]);
        }
    }

    public function delete(string $id): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/dashboard/categories');
            return;
        }
        CsrfProtection::requireValidToken();

        $id = (int) $id;
        if ($this->categoryModel->countArticles($id) > 0) {
            $_SESSION['error'] = 'Cannot delete category that still contains articles.';
            $this->redirect('/dashboard/categories');
            return;
        }

        $this->categoryModel->delete($id);
        $seo = $this->seoMetaModel->findByMeta('category', $id);
        if ($seo) {
            $this->seoMetaModel->delete((int) $seo['id']);
        }
        $_SESSION['success'] = 'Category deleted successfully.';
        $this->redirect('/dashboard/categories');
    }

    private function collectInput(int $ignoreId): array
    {
        $name = Validator::sanitize($_POST['name'] ?? '', 120);
        if ($name === '') {
            throw new Exception('Category name is required.');
        }

        $slug = $this->slugify($_POST['slug'] ?? '');
        if ($slug === '') {
            $slug = $this->slugify($name);
        }
        if ($slug === '' || ReservedSlugs::isReserved($slug) || $slug === 'artikel') {
            throw new Exception('Slug is invalid or reserved by system routes.');
        }
        if ($this->categoryModel->slugExists($slug, $ignoreId)) {
            throw new Exception('Category slug is already in use.');
        }

        $description = Validator::sanitize($_POST['description'] ?? '', 2000);
        $isActive = isset($_POST['is_active']) && $_POST['is_active'] === '1' ? 1 : 0;

        return [
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'is_active' => $isActive,
        ];
    }

    private function collectSeoInput(): array
    {
        $seoData = [
            'seo_title' => Validator::sanitize($_POST['seo_title'] ?? '', 255),
            'seo_description' => Validator::sanitize($_POST['seo_description'] ?? '', 5000),
            'canonical_url' => Validator::sanitize($_POST['canonical_url'] ?? '', 255),
            'robots_tag' => Validator::sanitize($_POST['robots_tag'] ?? 'index, follow', 50),
            'og_description' => Validator::sanitize($_POST['og_description'] ?? '', 5000),
            'twitter_description' => Validator::sanitize($_POST['twitter_description'] ?? '', 5000),
        ];
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'root') {
            $rawSchema = trim((string) ($_POST['schema_markup'] ?? ''));
            if ($rawSchema !== '') {
                $rawSchema = preg_replace('/^<script\b[^>]*>(.*)<\/script>$/is', '$1', $rawSchema);
                json_decode($rawSchema, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new Exception('Schema markup must be valid JSON.');
                }
            }
            $seoData['schema_markup'] = $rawSchema;
        }
        return $seoData;
    }

    private function slugify(string $val): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(trim($val))), '-');
    }
}