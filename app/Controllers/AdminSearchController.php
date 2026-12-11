<?php
namespace App\Controllers;

use PDO;
use App\Core\Controller;
use App\Core\CsrfProtection;
use App\Core\Seo;
use App\Core\Validator;
use App\Core\RateLimiter;
use App\Core\RateLimitException;
use App\Models\SearchCacheModel;
use App\Models\SearchLandingPageModel;
use App\Models\SeoMetaModel;
use Exception;

/**
 * Provides search analytics, sitemap controls, and curated landing pages.
 */
class AdminSearchController extends Controller
{
    private const ANALYTICS_PATH = '/dashboard/search-analytics';

    private SearchCacheModel $searchCacheModel;
    private SearchLandingPageModel $searchLandingPageModel;
    private SeoMetaModel $seoMetaModel;

    /**
     * Inject the database connection and build the search-related models.
     */
    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->searchCacheModel = new SearchCacheModel($pdo);
        $this->searchLandingPageModel = new SearchLandingPageModel($pdo);
        $this->seoMetaModel = new SeoMetaModel($pdo);
    }

    /**
     * List visitor search queries with pagination and text filtering.
     */
    public function index(): void
    {
        $this->requireAdmin();

        $search = '';
        if (isset($_GET['search'])) {
            $search = Validator::sanitize($_GET['search'], 255);
        }

        $page = 1;
        if (isset($_GET['page'])) {
            if (Validator::integer($_GET['page'], 1)) {
                $page = (int) $_GET['page'];
            }
        }

        $perPage = 20;
        $total = $this->searchCacheModel->countAll($search);
        $totalPages = (int) ceil($total / $perPage);
        if ($totalPages < 1) {
            $totalPages = 1;
        }
        if ($page > $totalPages && $page > 1) {
            $page = $totalPages;
        }

        $offset = ($page - 1) * $perPage;
        $queries = $this->searchCacheModel->getAllPaginated($offset, $perPage, $search);

        foreach ($queries as $index => $queryRow) {
            $queryText = '';
            if (isset($queryRow['query_text'])) {
                $queryText = (string) $queryRow['query_text'];
            }

            $matchingProducts = 0;

            $landingId = 0;
            $landingSlug = '';
            $isPromoted = false;
            if ($queryText !== '') {
                $landing = $this->searchLandingPageModel->findByQueryText($queryText);
                if ($landing !== null) {
                    if (isset($landing['id'])) {
                        $landingId = (int) $landing['id'];
                    }
                    if (isset($landing['slug'])) {
                        $landingSlug = (string) $landing['slug'];
                    }
                    if (isset($landing['is_promoted'])) {
                        if ((int) $landing['is_promoted'] === 1) {
                            $isPromoted = true;
                        }
                    }
                }
            }

            $queries[$index]['matching_products'] = $matchingProducts;
            $queries[$index]['landing_id'] = $landingId;
            $queries[$index]['landing_slug'] = $landingSlug;
            $queries[$index]['is_promoted'] = $isPromoted;
        }

        $this->view('dashboard/search/index', [
            'pageTitle' => 'Search Analytics',
            'metaDescription' => 'Review visitor search queries, promote landing pages, and control sitemap visibility',
            'currentPage' => 'search',
            'queries' => $queries,
            'search' => $search,
            'page' => $page,
            'totalPages' => $totalPages,
            'perPage' => $perPage,
            'total' => $total,
        ]);
    }

    /**
     * Toggle whether a cached query is included in the sitemap.
     */
    public function toggleSitemap(string $id): void
    {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        CsrfProtection::requireValidToken();

        if (!$this->checkWriteRateLimit()) {
            return;
        }

        $id = (int) $id;

        $statusRaw = '';
        if (isset($_POST['status'])) {
            $statusRaw = (string) $_POST['status'];
        }

        $status = -1;
        if ($statusRaw === '1') {
            $status = 1;
        } elseif ($statusRaw === '0') {
            $status = 0;
        }

        if ($id < 1 || $status < 0) {
            $_SESSION['error'] = 'Invalid search cache selection.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        $cache = $this->searchCacheModel->findById($id);
        if ($cache === null) {
            $_SESSION['error'] = 'Search query not found.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        try {
            $this->searchCacheModel->toggleIndexed($id, $status);
        } catch (Exception $e) {
            $_SESSION['error'] = 'Unable to update the sitemap status.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        if ($status === 1) {
            $_SESSION['success'] = 'Search query is now included in the sitemap.';
        } else {
            $_SESSION['success'] = 'Search query is now hidden from the sitemap.';
        }

        $this->redirect(self::ANALYTICS_PATH);
    }

    /**
     * Promote a search cache row into a curated landing page.
     */
    public function promote(string $id): void
    {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        CsrfProtection::requireValidToken();

        if (!$this->checkWriteRateLimit()) {
            return;
        }

        $id = (int) $id;
        if ($id < 1) {
            $_SESSION['error'] = 'Invalid search cache selection.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        $cache = $this->searchCacheModel->findById($id);
        if ($cache === null) {
            $_SESSION['error'] = 'Search query not found.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        $queryText = '';
        if (isset($cache['query_text'])) {
            $queryText = (string) $cache['query_text'];
        }
        if ($queryText === '') {
            $_SESSION['error'] = 'Search query text is empty.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        $now = date('Y-m-d H:i:s');
        $landing = $this->searchLandingPageModel->findByQueryText($queryText);

        if ($landing === null) {
            $defaults = $this->buildLandingDefaults($queryText);
            $slug = $this->buildUniqueSlug($queryText, 0);
            if ($slug === '') {
                $_SESSION['error'] = 'Unable to build a landing page slug.';
                $this->redirect(self::ANALYTICS_PATH);
                return;
            }

            try {
                $landingId = $this->searchLandingPageModel->insert([
                    'slug' => $slug,
                    'query_text' => $queryText,
                    'title' => $defaults['title'],
                    'meta_description' => $defaults['meta_description'],
                    'is_promoted' => 1,
                    'promoted_at' => $now,
                ]);
            } catch (Exception $e) {
                $_SESSION['error'] = 'Unable to create the landing page.';
                $this->redirect(self::ANALYTICS_PATH);
                return;
            }

            if ($landingId < 1) {
                $_SESSION['error'] = 'Unable to create the landing page.';
                $this->redirect(self::ANALYTICS_PATH);
                return;
            }

            $this->seoMetaModel->saveMeta('search', $landingId, [
                'seo_title' => $defaults['title'],
                'seo_description' => $defaults['meta_description'],
                'robots_tag' => 'index, follow',
            ]);

            $_SESSION['success'] = 'Search query promoted to a landing page.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        $landingId = 0;
        if (isset($landing['id'])) {
            $landingId = (int) $landing['id'];
        }
        if ($landingId < 1) {
            $_SESSION['error'] = 'Landing page not found.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        $alreadyPromoted = false;
        if (isset($landing['is_promoted'])) {
            if ((int) $landing['is_promoted'] === 1) {
                $alreadyPromoted = true;
            }
        }

        try {
            $this->searchLandingPageModel->update($landingId, [
                'is_promoted' => 1,
                'promoted_at' => $now,
            ]);
        } catch (Exception $e) {
            $_SESSION['error'] = 'Unable to promote the landing page.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        $seo = $this->seoMetaModel->findByMeta('search', $landingId);
        if ($seo === null) {
            $title = '';
            if (isset($landing['title'])) {
                $title = (string) $landing['title'];
            }
            $metaDescription = '';
            if (isset($landing['meta_description'])) {
                $metaDescription = (string) $landing['meta_description'];
            }
            if ($title === '' || $metaDescription === '') {
                $defaults = $this->buildLandingDefaults($queryText);
                if ($title === '') {
                    $title = $defaults['title'];
                }
                if ($metaDescription === '') {
                    $metaDescription = $defaults['meta_description'];
                }
            }

            $this->seoMetaModel->saveMeta('search', $landingId, [
                'seo_title' => $title,
                'seo_description' => $metaDescription,
                'robots_tag' => 'index, follow',
            ]);
        }

        if ($alreadyPromoted) {
            $_SESSION['success'] = 'Search query is already promoted.';
        } else {
            $_SESSION['success'] = 'Search query promoted to a landing page.';
        }

        $this->redirect(self::ANALYTICS_PATH);
    }

    /**
     * Remove a search query from the curated landing pages.
     */
    public function unpromote(string $id): void
    {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        CsrfProtection::requireValidToken();

        if (!$this->checkWriteRateLimit()) {
            return;
        }

        $id = (int) $id;
        if ($id < 1) {
            $_SESSION['error'] = 'Invalid search cache selection.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        $cache = $this->searchCacheModel->findById($id);
        if ($cache === null) {
            $_SESSION['error'] = 'Search query not found.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        $queryText = '';
        if (isset($cache['query_text'])) {
            $queryText = (string) $cache['query_text'];
        }

        $landing = $this->searchLandingPageModel->findByQueryText($queryText);
        if ($landing === null) {
            $_SESSION['error'] = 'Landing page not found.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        $landingId = 0;
        if (isset($landing['id'])) {
            $landingId = (int) $landing['id'];
        }
        if ($landingId < 1) {
            $_SESSION['error'] = 'Landing page not found.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        try {
            $this->searchLandingPageModel->update($landingId, [
                'is_promoted' => 0,
                'promoted_at' => null,
            ]);
        } catch (Exception $e) {
            $_SESSION['error'] = 'Unable to unpromote the landing page.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        $_SESSION['success'] = 'Search query removed from the landing pages.';
        $this->redirect(self::ANALYTICS_PATH);
    }

    /**
     * Show the SEO form for a promoted search landing page.
     */
    public function editSeo(string $id): void
    {
        $this->requireAdmin();

        $id = (int) $id;
        if ($id < 1) {
            $_SESSION['error'] = 'Invalid search cache selection.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        $cache = $this->searchCacheModel->findById($id);
        if ($cache === null) {
            $_SESSION['error'] = 'Search query not found.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        $queryText = '';
        if (isset($cache['query_text'])) {
            $queryText = (string) $cache['query_text'];
        }

        $landing = $this->searchLandingPageModel->findByQueryText($queryText);
        if ($landing === null) {
            $_SESSION['error'] = 'Promote this search query before editing its SEO.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        $isPromoted = false;
        if (isset($landing['is_promoted'])) {
            if ((int) $landing['is_promoted'] === 1) {
                $isPromoted = true;
            }
        }
        if (!$isPromoted) {
            $_SESSION['error'] = 'Promote this search query before editing its SEO.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        $landingId = 0;
        if (isset($landing['id'])) {
            $landingId = (int) $landing['id'];
        }

        $landingSlug = '';
        if (isset($landing['slug'])) {
            $landingSlug = (string) $landing['slug'];
        }

        $seo = $this->seoMetaModel->findByMeta('search', $landingId);
        if ($seo === null) {
            $seo = [];
        }

        $seoTitle = '';
        if (isset($seo['seo_title']) && $seo['seo_title'] !== '') {
            $seoTitle = (string) $seo['seo_title'];
        } elseif (isset($landing['title'])) {
            $seoTitle = (string) $landing['title'];
        }

        $seoDescription = '';
        if (isset($seo['seo_description']) && $seo['seo_description'] !== '') {
            $seoDescription = (string) $seo['seo_description'];
        } elseif (isset($landing['meta_description'])) {
            $seoDescription = (string) $landing['meta_description'];
        }

        $schemaMarkup = '';
        if (isset($seo['schema_markup'])) {
            $schemaMarkup = (string) $seo['schema_markup'];
        }

        $this->view('dashboard/search/edit', [
            'pageTitle' => 'Edit Search Landing Page',
            'metaDescription' => 'Edit the SEO title, meta description, and schema for a promoted search landing page',
            'currentPage' => 'search',
            'cacheId' => $id,
            'queryText' => $queryText,
            'landingSlug' => $landingSlug,
            'seoTitle' => $seoTitle,
            'seoDescription' => $seoDescription,
            'schemaMarkup' => $schemaMarkup,
        ]);
    }

    /**
     * Save the SEO title and meta description for a promoted landing page.
     */
    public function updateSeo(string $id): void
    {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        CsrfProtection::requireValidToken();

        if (!$this->checkWriteRateLimit()) {
            return;
        }

        $id = (int) $id;
        if ($id < 1) {
            $_SESSION['error'] = 'Invalid search cache selection.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        $cache = $this->searchCacheModel->findById($id);
        if ($cache === null) {
            $_SESSION['error'] = 'Search query not found.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        $queryText = '';
        if (isset($cache['query_text'])) {
            $queryText = (string) $cache['query_text'];
        }

        $landing = $this->searchLandingPageModel->findByQueryText($queryText);
        if ($landing === null) {
            $_SESSION['error'] = 'Landing page not found.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        $landingId = 0;
        if (isset($landing['id'])) {
            $landingId = (int) $landing['id'];
        }
        if ($landingId < 1) {
            $_SESSION['error'] = 'Landing page not found.';
            $this->redirect(self::ANALYTICS_PATH);
            return;
        }

        $titleRaw = '';
        if (isset($_POST['seo_title'])) {
            $titleRaw = (string) $_POST['seo_title'];
        }
        $descriptionRaw = '';
        if (isset($_POST['seo_description'])) {
            $descriptionRaw = (string) $_POST['seo_description'];
        }
        $schemaRaw = '';
        if (isset($_POST['schema_markup'])) {
            $schemaRaw = trim((string) $_POST['schema_markup']);
        }

        $title = Validator::sanitize($titleRaw, 255);
        $description = Validator::sanitize($descriptionRaw, 255);

        if ($title === '') {
            $_SESSION['error'] = 'SEO title is required.';
            $this->redirect(self::ANALYTICS_PATH . '/' . $id . '/edit');
            return;
        }

        $schemaMarkup = '';
        if ($schemaRaw !== '') {
            $matches = [];
            if (preg_match('/^<script\b[^>]*>(.*)<\/script>$/is', $schemaRaw, $matches) === 1) {
                $schemaRaw = trim($matches[1]);
            }
            $schemaMarkup = Seo::cleanJsonLd($schemaRaw);
            if ($schemaMarkup === '') {
                $_SESSION['error'] = 'Schema markup must be valid JSON-LD.';
                $this->redirect(self::ANALYTICS_PATH . '/' . $id . '/edit');
                return;
            }
        }

        $landingMetaDescription = $description;
        if ($landingMetaDescription === '') {
            if (isset($landing['meta_description'])) {
                $landingMetaDescription = (string) $landing['meta_description'];
            }
        }

        try {
            $this->searchLandingPageModel->update($landingId, [
                'title' => $title,
                'meta_description' => $landingMetaDescription,
            ]);
            $this->seoMetaModel->saveMeta('search', $landingId, [
                'seo_title' => $title,
                'seo_description' => $description,
                'robots_tag' => 'index, follow',
                'schema_markup' => $schemaMarkup,
            ]);
        } catch (Exception $e) {
            $_SESSION['error'] = 'Unable to update the landing page SEO.';
            $this->redirect(self::ANALYTICS_PATH . '/' . $id . '/edit');
            return;
        }

        $_SESSION['success'] = 'Landing page SEO updated.';
        $this->redirect(self::ANALYTICS_PATH);
    }

    /**
     * Decode and normalize the cached AI search parameters.
     */
    private function decodeAiParams(array $cache): array
    {
        $params = [];
        if (isset($cache['ai_response_json'])) {
            $decoded = json_decode((string) $cache['ai_response_json'], true);
            if (is_array($decoded)) {
                $params = $decoded;
            }
        }

        return $params;
    }

    /**
     * Build the default title and meta description for a landing page.
     */
    private function buildLandingDefaults(string $queryText): array
    {
        $displayQuery = ucwords($queryText);
        $title = Validator::sanitize($displayQuery . ' - Informasi & Artikel AristaJogja', 255);
        $description = Validator::sanitize(
            'Temukan informasi dan artikel seputar ' . $queryText . ' di AristaJogja.',
            255
        );

        return [
            'title' => $title,
            'meta_description' => $description,
        ];
    }

    /**
     * Build a unique slug for a new landing page.
     */
    private function buildUniqueSlug(string $queryText, int $ignoreId): string
    {
        $baseSlug = $this->slugify($queryText);
        if ($baseSlug === '') {
            return '';
        }

        $slug = $baseSlug;
        $suffix = 2;
        while ($this->searchLandingPageModel->slugExists($slug, $ignoreId)) {
            $slug = $baseSlug . '-' . $suffix;
            $suffix++;
            if ($suffix > 1000) {
                return '';
            }
        }

        return $slug;
    }

    /**
     * Turn free text into a lowercase dash-separated slug.
     */
    private function slugify(string $text): string
    {
        $slug = strtolower(trim($text));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        if (!is_string($slug)) {
            return '';
        }

        return trim($slug, '-');
    }

    /**
     * Guard admin write actions with the shared rate limiter.
     */
    private function checkWriteRateLimit(): bool
    {
        try {
            $limiter = new RateLimiter($this->pdo);
            $limiter->consume('admin_write:' . (int) $_SESSION['user_id'], 'admin_write');
        } catch (RateLimitException $e) {
            $_SESSION['error'] = 'Too many changes. Please wait ' . RateLimiter::formatRetryAfter($e->getRetryAfter()) . '.';
            $this->redirect(self::ANALYTICS_PATH);
            return false;
        }

        return true;
    }
}
