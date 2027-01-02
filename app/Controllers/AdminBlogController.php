<?php
namespace App\Controllers;

use PDO;
use App\Core\Controller;
use App\Core\CsrfProtection;
use App\Core\Validator;
use App\Models\ArticleModel;
use App\Models\CategoryModel;
use App\Models\SeoMetaModel;
use App\Models\SettingModel;
use Exception;

/**
 * Manages blog articles for admins and root users.
 */
class AdminBlogController extends Controller
{
    private ArticleModel $articleModel;
    private CategoryModel $categoryModel;
    private SeoMetaModel $seoMetaModel;
    private SettingModel $settingModel;

    /**
     * Inject the database connection and build the article and SEO models.
     */
    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->articleModel = new ArticleModel($pdo);
        $this->categoryModel = new CategoryModel($pdo);
        $this->seoMetaModel = new SeoMetaModel($pdo);
        $this->settingModel = new SettingModel($pdo);
    }

    /**
     * List all articles ordered by created_at desc.
     */
    public function index(): void
    {
        $this->requireAdmin();

        $articles = $this->articleModel->findAll('created_at DESC');

        $this->view('dashboard/articles/index', [
            'pageTitle' => 'Articles',
            'metaDescription' => 'Manage blog articles',
            'currentPage' => 'articles',
            'articles' => $articles,
        ]);
    }

    /**
     * Show the create article form.
     */
    public function create(): void
    {
        $this->requireAdmin();

        $this->view('dashboard/articles/create', [
            'pageTitle' => 'Create Article',
            'metaDescription' => 'Create a new blog article',
            'currentPage' => 'articles',
            'loadSummernote' => true,
            'error' => '',
            'categories' => $this->categoryModel->findActive(),
            'old' => $this->emptyFormData(),
        ]);
    }

    /**
     * Create a new article from the submitted form.
     */
    public function store(): void
    {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/dashboard/articles');
            return;
        }

        CsrfProtection::requireValidToken();

        $newFile = '';
        try {
            $data = $this->collectInput(0);

            $seoData = $this->collectSeoInput($data['slug']);

            if (isset($_FILES['thumbnail'])) {
                if ($_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
                    $newFile = $this->handleThumbnailUpload($_FILES['thumbnail']);
                    $data['thumbnail'] = $newFile;
                } elseif ($_FILES['thumbnail']['error'] !== UPLOAD_ERR_NO_FILE) {
                    throw new Exception('Thumbnail upload failed. Please try again.');
                }
            }

            $newId = $this->articleModel->insert($data);
            $this->seoMetaModel->saveMeta('article', $newId, $seoData);
            $_SESSION['success'] = 'Article created successfully.';
            $this->redirect('/dashboard/articles');
        } catch (Exception $e) {
            if ($newFile !== '') {
                $this->deleteThumbnailFile($newFile);
            }
            $this->view('dashboard/articles/create', [
                'pageTitle' => 'Create Article',
                'metaDescription' => 'Create a new blog article',
                'currentPage' => 'articles',
                'loadSummernote' => true,
                'error' => $e->getMessage(),
                'categories' => $this->categoryModel->findActive(),
                'old' => $this->collectOldInput($this->emptyFormData()),
            ]);
        }
    }

    /**
     * Show the edit article form.
     */
    public function edit(string $id): void
    {
        $this->requireAdmin();

        $id = (int) $id;
        $article = $this->articleModel->findById($id);

        if (!$article) {
            $_SESSION['error'] = 'Article not found.';
            $this->redirect('/dashboard/articles');
            return;
        }

        $seo = $this->seoMetaModel->findByMeta('article', $id);
        $seo = $this->normaliseSeoForForm($seo);

        $this->view('dashboard/articles/edit', [
            'pageTitle' => 'Edit Article',
            'metaDescription' => 'Edit a blog article',
            'currentPage' => 'articles',
            'loadSummernote' => true,
            'article' => $article,
            'error' => '',
            'seoMeta' => $seo,
            'categories' => $this->categoryModel->findActive(),
            'old' => $this->formDataForArticle($article),
        ]);
    }

    /**
     * Update an existing article from the submitted form.
     */
    public function update(string $id): void
    {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/dashboard/articles');
            return;
        }

        CsrfProtection::requireValidToken();

        $id = (int) $id;
        $article = $this->articleModel->findById($id);

        if (!$article) {
            $_SESSION['error'] = 'Article not found.';
            $this->redirect('/dashboard/articles');
            return;
        }

        $newFile = '';
        $transactionStarted = false;
        try {
            $data = $this->collectInput($id);

            $seoData = $this->collectSeoInput($data['slug']);

            if (isset($_FILES['thumbnail'])) {
                if ($_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
                    $newFile = $this->handleThumbnailUpload($_FILES['thumbnail']);
                    $data['thumbnail'] = $newFile;
                } elseif ($_FILES['thumbnail']['error'] !== UPLOAD_ERR_NO_FILE) {
                    throw new Exception('Thumbnail upload failed. Please try again.');
                }
            }
            if (!isset($data['thumbnail'])) {
                $data['thumbnail'] = '';
                if (isset($article['thumbnail'])) {
                    $data['thumbnail'] = (string) $article['thumbnail'];
                }
            }

            $this->pdo->beginTransaction();
            $transactionStarted = true;
            $this->articleModel->update($id, $data);
            $this->seoMetaModel->saveMeta('article', $id, $seoData);
            $this->pdo->commit();
            $transactionStarted = false;

            if ($newFile !== '') {
                $oldThumbnail = '';
                if (isset($article['thumbnail'])) {
                    $oldThumbnail = (string) $article['thumbnail'];
                }
                $this->deleteThumbnailFile($oldThumbnail);
            }
            $_SESSION['success'] = 'Article updated successfully.';
            $this->redirect('/dashboard/articles');
        } catch (Exception $e) {
            if ($transactionStarted) {
                $this->pdo->rollBack();
            }
            if ($newFile !== '') {
                $this->deleteThumbnailFile($newFile);
            }
            $seo = $this->seoMetaModel->findByMeta('article', $id);
            $seo = $this->normaliseSeoForForm($seo);
            $this->view('dashboard/articles/edit', [
                'pageTitle' => 'Edit Article',
                'metaDescription' => 'Edit a blog article',
                'currentPage' => 'articles',
                'loadSummernote' => true,
                'article' => $article,
                'error' => $e->getMessage(),
                'seoMeta' => $seo,
                'categories' => $this->categoryModel->findActive(),
                'old' => $this->collectOldInput($this->formDataForArticle($article)),
            ]);
        }
    }

    /**
     * Delete an article and its SEO meta.
     */
    public function delete(string $id): void
    {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/dashboard/articles');
            return;
        }

        CsrfProtection::requireValidToken();

        $id = (int) $id;
        $article = $this->articleModel->findById($id);

        if (!$article) {
            $_SESSION['error'] = 'Article not found.';
            $this->redirect('/dashboard/articles');
            return;
        }

        $oldThumbnail = '';
        if (isset($article['thumbnail'])) {
            $oldThumbnail = (string) $article['thumbnail'];
        }

        try {
            $this->articleModel->delete($id);
        } catch (Exception $e) {
            $_SESSION['error'] = 'Could not delete: ' . $e->getMessage();
            $this->redirect('/dashboard/articles');
            return;
        }

        $_SESSION['success'] = 'Article deleted successfully.';

        try {
            $seo = $this->seoMetaModel->findByMeta('article', $id);
            if ($seo) {
                $this->seoMetaModel->delete((int) $seo['id']);
            }
        } catch (Exception $e) {
            error_log('SEO meta delete failed for article ' . $id . ': ' . $e->getMessage());
            $_SESSION['warning'] = 'Record deleted, but its SEO meta could not be removed.';
        }

        $this->deleteThumbnailFile($oldThumbnail);
        $this->redirect('/dashboard/articles');
    }

    /**
     * Change article status (draft <-> published).
     */
    public function toggleStatus(string $id): void
    {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/dashboard/articles');
            return;
        }

        CsrfProtection::requireValidToken();

        $id = (int) $id;
        $article = $this->articleModel->findById($id);

        if (!$article) {
            $_SESSION['error'] = 'Article not found.';
            $this->redirect('/dashboard/articles');
            return;
        }

        $newStatus = 'draft';
        if ($article['status'] !== 'published') {
            $newStatus = 'published';
        }
        $this->articleModel->update($id, ['status' => $newStatus]);
        $_SESSION['success'] = 'Article status changed to ' . ucfirst($newStatus) . '.';
        $this->redirect('/dashboard/articles');
    }

    /**
     * Validate submitted form fields and return article data.
     */
    private function collectInput(int $ignoreId): array
    {
        $rawTitle = '';
        if (isset($_POST['title'])) {
            $rawTitle = $_POST['title'];
        }
        $title = Validator::sanitize($rawTitle, 255);

        if ($title === '') {
            throw new Exception('Article title is required.');
        }

        $rawSlug = '';
        if (isset($_POST['slug'])) {
            $rawSlug = $_POST['slug'];
        }
        $slug = $this->generateSlug($rawSlug);
        if ($slug === '') {
            $slug = $this->generateSlug($title);
        }
        if ($slug === '') {
            throw new Exception('Article slug is required.');
        }

        if ($this->articleModel->slugExists($slug, $ignoreId)) {
            throw new Exception('Slug is already in use.');
        }
        if (\App\Core\ReservedSlugs::isReserved($slug)) {
            throw new Exception('This slug is reserved. Please choose another.');
        }

        $rawExcerpt = '';
        if (isset($_POST['excerpt'])) {
            $rawExcerpt = $_POST['excerpt'];
        }
        $excerpt = Validator::sanitize($rawExcerpt, 500);

        $rawContent = '';
        if (isset($_POST['content'])) {
            $rawContent = $_POST['content'];
        }
        $content = $rawContent;

        $status = 'draft';
        if (isset($_POST['status']) && $_POST['status'] !== '') {
            $status = Validator::sanitize($_POST['status'], 20);
        }
        if (!Validator::inArray($status, ['draft', 'published'])) {
            throw new Exception('Invalid status.');
        }

        return [
            'title' => $title,
            'slug' => $slug,
            'excerpt' => $excerpt,
            'content' => $content,
            'status' => $status,
        ];
    }

    /**
     * Validate submitted SEO fields and return SEO meta data.
     */
    private function collectSeoInput(string $slug): array
    {
        $isRoot = isset($_SESSION['role']) && $_SESSION['role'] === 'root';

        $seoData = [];

        if (isset($_POST['seo_title'])) {
            $seoData['seo_title'] = Validator::sanitize($_POST['seo_title'], 255);
        }

        if (isset($_POST['seo_description'])) {
            $seoData['seo_description'] = Validator::sanitize($_POST['seo_description'], 5000);
        }

        if (isset($_POST['canonical_url'])) {
            $canonicalUrl = Validator::sanitize($_POST['canonical_url'], 255);
            if ($canonicalUrl !== '') {
                if (!Validator::url($canonicalUrl) || !preg_match('#^https?://#i', $canonicalUrl)) {
                    throw new Exception('Canonical URL is not valid. It must start with http:// or https://. Leave empty to use the page\'s own URL.');
                }
            }
            $seoData['canonical_url'] = $canonicalUrl;
        }

        if (isset($_POST['robots_tag'])) {
            $robotsTag = 'index, follow';
            if ($_POST['robots_tag'] !== '') {
                $robotsTag = Validator::sanitize($_POST['robots_tag'], 50);
            }
            if (!Validator::inArray($robotsTag, ['index, follow', 'noindex, follow', 'index, nofollow', 'noindex, nofollow'])) {
                throw new Exception('Invalid robots tag.');
            }
            $seoData['robots_tag'] = $robotsTag;
        }

        if (isset($_POST['og_title'])) {
            $seoData['og_title'] = Validator::sanitize($_POST['og_title'], 255);
        }

        if (isset($_POST['og_description'])) {
            $seoData['og_description'] = Validator::sanitize($_POST['og_description'], 5000);
        }

        if (isset($_POST['twitter_title'])) {
            $seoData['twitter_title'] = Validator::sanitize($_POST['twitter_title'], 255);
        }

        if (isset($_POST['twitter_description'])) {
            $seoData['twitter_description'] = Validator::sanitize($_POST['twitter_description'], 5000);
        }

        if ($isRoot) {
            if (isset($_POST['schema_markup'])) {
                $seoData['schema_markup'] = $this->cleanSchemaMarkup((string) $_POST['schema_markup']);
            }

            if (isset($_POST['custom_head_tags'])) {
                $seoData['custom_head_tags'] = Validator::sanitize($_POST['custom_head_tags'], 5000, true);
            }

            if (isset($_POST['custom_body'])) {
                $seoData['custom_body'] = Validator::sanitize($_POST['custom_body'], 5000, true);
            }

            if (isset($_POST['custom_footer'])) {
                $seoData['custom_footer'] = Validator::sanitize($_POST['custom_footer'], 5000, true);
            }
        }

        return $seoData;
    }

    /**
     * Strip an optional outer script wrapper and validate the JSON-LD payload.
     */
    private function cleanSchemaMarkup(string $raw): string
    {
        $value = trim($raw);

        if ($value === '') {
            return '';
        }

        if (preg_match('/^<script\b[^>]*>(.*)<\/script>$/is', $value, $matches) === 1) {
            $value = trim($matches[1]);
        }

        if ($value === '') {
            return '';
        }

        $decoded = json_decode($value, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Schema markup must be valid JSON.');
        }
        if (!is_array($decoded)) {
            throw new Exception('Schema markup must be a JSON object or array.');
        }

        return $value;
    }

    /**
     * Turn free text into a lowercase dash-separated slug.
     */
    private function generateSlug(string $value): string
    {
        $slug = strtolower(trim($value));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');

        return $slug;
    }

    /**
     * Return article data for form repopulation.
     */
    private function formDataForArticle(array $article): array
    {
        $title = '';
        if (isset($article['title'])) {
            $title = $article['title'];
        }
        $slug = '';
        if (isset($article['slug'])) {
            $slug = $article['slug'];
        }
        $excerpt = '';
        if (isset($article['excerpt'])) {
            $excerpt = $article['excerpt'];
        }
        $content = '';
        if (isset($article['content'])) {
            $content = $article['content'];
        }
        $thumbnail = '';
        if (isset($article['thumbnail'])) {
            $thumbnail = $article['thumbnail'];
        }
        $status = 'draft';
        if (isset($article['status'])) {
            $status = $article['status'];
        }
        $metaTitle = '';
        if (isset($article['meta_title'])) {
            $metaTitle = $article['meta_title'];
        }
        $metaDescription = '';
        if (isset($article['meta_description'])) {
            $metaDescription = $article['meta_description'];
        }

        return [
            'title' => $title,
            'slug' => $slug,
            'excerpt' => $excerpt,
            'content' => $content,
            'thumbnail' => $thumbnail,
            'status' => $status,
            'meta_title' => $metaTitle,
            'meta_description' => $metaDescription,
        ];
    }

    /**
     * Clear legacy default descriptions so the form leaves them empty.
     */
    private function normaliseSeoForForm(?array $seo): ?array
    {
        if ($seo === null) {
            return null;
        }

        $legacyDefaults = [
        ];

        if (isset($seo['og_description'])) {
            if (in_array((string) $seo['og_description'], $legacyDefaults, true)) {
                $seo['og_description'] = '';
            }
        }
        if (isset($seo['twitter_description'])) {
            if (in_array((string) $seo['twitter_description'], $legacyDefaults, true)) {
                $seo['twitter_description'] = '';
            }
        }

        return $seo;
    }

    /**
     * Return blank form data used by the create form and as the base for old input.
     */
    private function emptyFormData(): array
    {
        return [
            'title' => '',
            'slug' => '',
            'excerpt' => '',
            'content' => '',
            'thumbnail' => '',
            'status' => 'draft',
            'seo_title' => '',
            'seo_description' => '',
            'canonical_url' => '',
            'robots_tag' => 'index, follow',
            'og_title' => '',
            'og_description' => '',
            'twitter_title' => '',
            'twitter_description' => '',
            'schema_markup' => $this->settingModel->getValue('default_schema'),
            'custom_head_tags' => $this->settingModel->getValue('default_custom_head'),
            'custom_body' => $this->settingModel->getValue('default_custom_body'),
            'custom_footer' => $this->settingModel->getValue('default_custom_footer'),
        ];
    }

    /**
     * Copy raw submitted POST values over the base form data for repopulation.
     */
    private function collectOldInput(array $base): array
    {
        $old = $base;

        if (isset($_POST['category_id'])) {
            $old['category_id'] = $_POST['category_id'];
        }
        if (isset($_POST['title'])) {
            $old['title'] = $_POST['title'];
        }
        if (isset($_POST['slug'])) {
            $old['slug'] = $_POST['slug'];
        }
        if (isset($_POST['excerpt'])) {
            $old['excerpt'] = $_POST['excerpt'];
        }
        if (isset($_POST['content'])) {
            $old['content'] = $_POST['content'];
        }
        if (isset($_POST['thumbnail'])) {
            $old['thumbnail'] = $_POST['thumbnail'];
        }
        if (isset($_POST['status'])) {
            $old['status'] = $_POST['status'];
        }
        if (isset($_POST['seo_title'])) {
            $old['seo_title'] = $_POST['seo_title'];
        }
        if (isset($_POST['seo_description'])) {
            $old['seo_description'] = $_POST['seo_description'];
        }
        if (isset($_POST['canonical_url'])) {
            $old['canonical_url'] = $_POST['canonical_url'];
        }
        if (isset($_POST['robots_tag'])) {
            $old['robots_tag'] = $_POST['robots_tag'];
        }
        if (isset($_POST['og_title'])) {
            $old['og_title'] = $_POST['og_title'];
        }
        if (isset($_POST['og_description'])) {
            $old['og_description'] = $_POST['og_description'];
        }
        if (isset($_POST['twitter_title'])) {
            $old['twitter_title'] = $_POST['twitter_title'];
        }
        if (isset($_POST['twitter_description'])) {
            $old['twitter_description'] = $_POST['twitter_description'];
        }
        if (isset($_POST['schema_markup'])) {
            $old['schema_markup'] = $_POST['schema_markup'];
        }
        if (isset($_POST['custom_head_tags'])) {
            $old['custom_head_tags'] = $_POST['custom_head_tags'];
        }
        if (isset($_POST['custom_body'])) {
            $old['custom_body'] = $_POST['custom_body'];
        }
        if (isset($_POST['custom_footer'])) {
            $old['custom_footer'] = $_POST['custom_footer'];
        }

        return $old;
    }

    /**
     * Delete a stored article thumbnail file if it exists.
     */
    private function deleteThumbnailFile(string $thumbnail): void
    {
        if ($thumbnail === '') {
            return;
        }
        if (strpos($thumbnail, '/uploads/articles/') !== 0) {
            return;
        }

        $filename = basename($thumbnail);
        $path = __DIR__ . '/../../public/uploads/articles/' . $filename;
        if (is_file($path)) {
            unlink($path);
        }
    }

    /**
     * Validate and store an uploaded article thumbnail, returning its public path.
     */
    private function handleThumbnailUpload(array $file): string
    {
        return $this->processAndSaveImage($file, 'uploads/articles/', 'article');
    }
}