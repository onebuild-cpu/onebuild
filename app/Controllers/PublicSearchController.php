<?php
namespace App\Controllers;

use PDO;
use App\Core\Controller;
use App\Core\AiSearchService;
use App\Core\Seo;
use App\Core\Validator;
use App\Models\SearchCacheModel;
use App\Models\SearchLandingPageModel;
use App\Models\SeoMetaModel;

/**
 * Serves the public AI-assisted search page.
 *
 * Existing /search is handled by index(); /search/{slug} serves promoted
 * landing pages and returns 404 for unknown or unpublished slugs.
 */
class PublicSearchController extends Controller
{
    private SearchCacheModel $searchCacheModel;
    private SearchLandingPageModel $searchLandingPageModel;
    private SeoMetaModel $seoMetaModel;
    private ?AiSearchService $aiSearchService;

    /**
     * Inject the database connection and build the search cache models.
     */
    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->searchCacheModel = new SearchCacheModel($pdo);
        $this->searchLandingPageModel = new SearchLandingPageModel($pdo);
        $this->seoMetaModel = new SeoMetaModel($pdo);
        $this->aiSearchService = null;

        $apiKey = class_exists(\App\Core\Dotenv::class)
            ? (string) \App\Core\Dotenv::get('GEMINI_API_KEY', '')
            : (string) ($_ENV['GEMINI_API_KEY'] ?? '');
        try {
            $this->aiSearchService = new AiSearchService($apiKey);
        } catch (\Exception $e) {
            $this->aiSearchService = null;
        }
    }

    /**
     * Parse the query with the configured AI provider and render noindex results.
     */
    public function index(): void
    {
        $query = '';
        if (isset($_GET['q'])) {
            $query = Validator::sanitize($_GET['q'], 255);
        }

        if ($query === '') {
            $this->renderSearchPage('', [], 0, 1, 1, 'newest', '/search', [], '');
            return;
        }

        if ($this->aiSearchService === null) {
            $this->renderFallback($query);
            return;
        }

        $normalized = $this->aiSearchService->normalizeQuery($query);
        if ($normalized === '') {
            $this->renderFallback($query);
            return;
        }

        $landing = $this->searchLandingPageModel->findByQueryText($normalized);
        if ($landing !== null) {
            $isPromoted = false;
            if (isset($landing['is_promoted'])) {
                if ((int) $landing['is_promoted'] === 1) {
                    $isPromoted = true;
                }
            }

            $landingSlug = '';
            if (isset($landing['slug'])) {
                $landingSlug = (string) $landing['slug'];
            }

            if ($isPromoted && $landingSlug !== '') {
                $this->redirect('/search/' . $landingSlug);
                return;
            }
        }

        $cache = $this->searchCacheModel->findByQueryText($normalized);
        if ($cache !== null) {
            $state = $this->buildSearchState($cache, $this->requestedPage());
            $this->renderSearchPage(
                $normalized,
                $state['products'],
                $state['total'],
                $state['page'],
                $state['totalPages'],
                $state['sort'],
                '/search',
                ['q' => $normalized],
                '',
                $state['aiParams']
            );
            return;
        }

        try {
            $limiter = new \App\Core\RateLimiter($this->pdo);
            $limiter->consume('ai_search:' . $this->clientAddress(), 'ai_search');
        } catch (\App\Core\RateLimitException $e) {
            $this->json([
                'error' => 'Too many searches. Please wait '
                    . \App\Core\RateLimiter::formatRetryAfter($e->getRetryAfter())
                    . ' and try again.',
            ], 429);
            return;
        }

        $parsed = $this->aiSearchService->parseQuery($normalized);
        if ($parsed === null) {
            error_log('AI search parse returned no result for query: ' . $normalized);
            $this->renderFallback($normalized);
            return;
        }

        $slug = $this->aiSearchService->generateSlug($normalized);
        if ($slug === '') {
            $this->renderFallback($normalized);
            return;
        }

        $aiJson = json_encode($parsed);
        if (!is_string($aiJson)) {
            $this->renderFallback($normalized);
            return;
        }

        $cacheId = 0;
        try {
            $cacheId = $this->searchCacheModel->insert([
                'query_text' => $normalized,
                'query_slug' => $slug,
                'ai_response_json' => $aiJson,
                'result_count' => 0,
            ]);
        } catch (\Exception $e) {
            error_log('Search cache insert failed for "' . $normalized . '": ' . $e->getMessage());
            $this->renderFallback($normalized);
            return;
        }

        $cache = [
            'id' => $cacheId,
            'query_text' => $normalized,
            'query_slug' => $slug,
            'ai_response_json' => $aiJson,
            'result_count' => 0,
        ];

        $state = $this->buildSearchState($cache, $this->requestedPage());
        $this->renderSearchPage(
            $normalized,
            $state['products'],
            $state['total'],
            $state['page'],
            $state['totalPages'],
            $state['sort'],
            '/search',
            ['q' => $normalized],
            '',
            $state['aiParams']
        );
    }

    /**
     * Return the visitor's IP address for per-visitor rate limits.
     */
    private function clientAddress(): string
    {
        if (isset($_SERVER['REMOTE_ADDR'])) {
            return (string) $_SERVER['REMOTE_ADDR'];
        }
        return 'unknown';
    }

    /**
     * Show a promoted search landing page by slug.
     */
    public function show(string $slug): void
    {
        $slug = Validator::sanitize($slug, 255);

        $landing = $this->searchLandingPageModel->findBySlug($slug);
        if ($landing === null) {
            $this->showNotFound();
            return;
        }

        $isPromoted = false;
        if (isset($landing['is_promoted'])) {
            if ((int) $landing['is_promoted'] === 1) {
                $isPromoted = true;
            }
        }
        if (!$isPromoted) {
            $this->showNotFound();
            return;
        }

        $queryText = '';
        if (isset($landing['query_text'])) {
            $queryText = (string) $landing['query_text'];
        }

        $cache = $this->searchCacheModel->findByQueryText($queryText);
        if ($cache === null) {
            $this->showNotFound();
            return;
        }

        $this->renderLandingPage($landing, $cache, $slug);
    }

    /**
     * Build the search state from a cached AI response.
     */
    private function buildSearchState(array $cache, int $page): array
    {
        $aiParams = [];
        if (isset($cache['ai_response_json'])) {
            $decoded = json_decode((string) $cache['ai_response_json'], true);
            if (is_array($decoded)) {
                $aiParams = $decoded;
            }
        }

        $cacheId = 0;
        if (isset($cache['id'])) {
            $cacheId = (int) $cache['id'];
        }
        if ($cacheId > 0) {
            $this->searchCacheModel->updateResultCount($cacheId, 0);
        }

        $sort = 'popular';
        if (isset($aiParams['sort'])) {
            $sort = (string) $aiParams['sort'];
        }

        return [
            'aiParams' => $aiParams,
            'products' => [],
            'total' => 0,
            'page' => 1,
            'totalPages' => 1,
            'sort' => $sort,
        ];
    }

    /**
     * Read the requested page number from the query string.
     */
    private function requestedPage(): int
    {
        $page = 1;
        if (isset($_GET['page'])) {
            if (Validator::integer($_GET['page'], 1)) {
                $page = (int) $_GET['page'];
            }
        }

        return $page;
    }

    /**
     * Parse a query with the configured AI provider, cache it, and return JSON.
     */
    public function aiSearch(): void
    {
        $query = '';
        if (isset($_GET['q'])) {
            $query = Validator::sanitize($_GET['q'], 255);
        }

        if ($query === '') {
            $this->json([
                'error' => 'Query is required.',
            ]);
            return;
        }

        if ($this->aiSearchService === null) {
            $this->json([
                'cached' => false,
                'query' => $query,
                'error' => 'Unable to parse the search query.',
            ]);
            return;
        }

        $cache = $this->searchCacheModel->findByQueryText($query);
        if ($cache !== null) {
            $cachedResponse = null;
            if (isset($cache['ai_response_json'])) {
                $decoded = json_decode((string) $cache['ai_response_json'], true);
                if (is_array($decoded)) {
                    $cachedResponse = $decoded;
                }
            }

            $resultCount = 0;
            if (isset($cache['result_count'])) {
                $resultCount = (int) $cache['result_count'];
            }

            $cachedSlug = '';
            if (isset($cache['query_slug'])) {
                $cachedSlug = (string) $cache['query_slug'];
            }

            $this->json([
                'cached' => true,
                'query' => $query,
                'query_slug' => $cachedSlug,
                'result_count' => $resultCount,
                'ai_response' => $cachedResponse,
            ]);
            return;
        }

        try {
            $limiter = new \App\Core\RateLimiter($this->pdo);
            $limiter->consume('ai_search:' . $this->clientAddress(), 'ai_search');
        } catch (\App\Core\RateLimitException $e) {
            $this->json([
                'error' => 'Too many searches. Please wait '
                    . \App\Core\RateLimiter::formatRetryAfter($e->getRetryAfter())
                    . ' and try again.',
            ], 429);
            return;
        }

        $aiResponse = $this->aiSearchService->parseQuery($query);
        if ($aiResponse === null) {
            $this->json([
                'cached' => false,
                'query' => $query,
                'error' => 'Unable to parse the search query.',
            ]);
            return;
        }

        $querySlug = $this->aiSearchService->generateSlug($query);

        $aiJson = json_encode($aiResponse);
        if (!is_string($aiJson)) {
            $aiJson = '{}';
        }

        $cacheId = 0;
        try {
            $cacheId = $this->searchCacheModel->insert([
                'query_text' => $query,
                'query_slug' => $querySlug,
                'ai_response_json' => $aiJson,
                'result_count' => 0,
            ]);
        } catch (\Exception $e) {
            $this->json([
                'cached' => false,
                'query' => $query,
                'query_slug' => $querySlug,
                'error' => 'Unable to save the search cache.',
                'ai_response' => $aiResponse,
            ]);
            return;
        }

        $this->json([
            'cached' => false,
            'cache_id' => $cacheId,
            'query' => $query,
            'query_slug' => $querySlug,
            'result_count' => 0,
            'ai_response' => $aiResponse,
        ]);
    }

    /**
     * Render the shared 404 page for missing or unpublished search landing pages.
     */
    private function showNotFound(): void
    {
        http_response_code(404);
        $this->view('errors/404', [
            'pageTitle' => '404 Tidak Ditemukan',
            'metaDescription' => 'Halaman yang diminta tidak ditemukan.',
        ]);
    }

    /**
     * Render the search page when AI parsing is unavailable.
     */
    private function renderFallback(string $query): void
    {
        $this->logSearchQuery($query, 0);

        $this->renderSearchPage($query, [], 0, 1, 1, 'newest', '/search', ['q' => $query], '');
    }

    /**
     * Record a search query in search_cache so it appears in Search Analytics.
     *
     * Used when AI parsing is unavailable or failed. Creates a keyword-only row
     * when none exists, or refreshes the stored result count when one does.
     * Failures go to the error log and never break the search page.
     */
    private function logSearchQuery(string $query, int $total): void
    {
        $normalized = strtolower(trim($query));
        $normalized = preg_replace('/\s+/', ' ', $normalized);
        if (!is_string($normalized)) {
            return;
        }
        $normalized = trim($normalized);

        if (mb_strlen($normalized) < 2) {
            return;
        }
        if ($this->isBotRequest()) {
            return;
        }

        try {
            $existing = $this->searchCacheModel->findByQueryText($normalized);
            if ($existing !== null) {
                $existingId = 0;
                if (isset($existing['id'])) {
                    $existingId = (int) $existing['id'];
                }
                if ($existingId > 0) {
                    $this->searchCacheModel->updateResultCount($existingId, $total);
                }
                return;
            }

            $slug = strtolower($normalized);
            $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
            if (!is_string($slug)) {
                return;
            }
            $slug = trim($slug, '-');
            if ($slug === '') {
                return;
            }

            $keywords = explode(' ', $normalized);
            $keywords = array_slice($keywords, 0, 5);

            $aiJson = json_encode([
                'category_slug' => null,
                'keywords' => $keywords,
                'sort' => 'newest',
                'max_price' => null,
                'min_price' => null,
            ]);
            if (!is_string($aiJson)) {
                return;
            }

            $this->searchCacheModel->insert([
                'query_text' => $normalized,
                'query_slug' => $slug,
                'ai_response_json' => $aiJson,
                'result_count' => $total,
            ]);
        } catch (\Throwable $e) {
            error_log('Search query logging failed for "' . $normalized . '": ' . $e->getMessage());
        }
    }

    /**
     * Detect crawlers and scripted clients so they do not fill Search Analytics.
     */
    private function isBotRequest(): bool
    {
        $agent = '';
        if (isset($_SERVER['HTTP_USER_AGENT'])) {
            $agent = (string) $_SERVER['HTTP_USER_AGENT'];
        }
        if ($agent === '') {
            return true;
        }
        if (preg_match('/bot|crawl|spider|slurp|curl|wget|python-requests|headless/i', $agent) === 1) {
            return true;
        }

        return false;
    }

    /**
     * Render a promoted search landing page with SEO and collection schema.
     */
    private function renderLandingPage(array $landing, array $cache, string $slug): void
    {
        $queryText = '';
        if (isset($landing['query_text'])) {
            $queryText = (string) $landing['query_text'];
        }

        $state = $this->buildSearchState($cache, $this->requestedPage());

        $landingId = 0;
        if (isset($landing['id'])) {
            $landingId = (int) $landing['id'];
        }

        $seo = $this->seoMetaModel->findByMeta('search', $landingId);
        if ($seo === null) {
            $seo = [];
        }

        $pageTitle = '';
        if (isset($seo['seo_title']) && $seo['seo_title'] !== '') {
            $pageTitle = (string) $seo['seo_title'];
        } elseif (isset($landing['title'])) {
            $pageTitle = (string) $landing['title'];
        }
        if ($pageTitle === '') {
            $pageTitle = 'Pencarian ' . ucwords($queryText) . ' - OneBuild';
        }

        $metaDescription = '';
        if (isset($seo['seo_description']) && $seo['seo_description'] !== '') {
            $metaDescription = (string) $seo['seo_description'];
        } elseif (isset($landing['meta_description'])) {
            $metaDescription = (string) $landing['meta_description'];
        }
        if ($metaDescription === '') {
            $metaDescription = 'Temukan informasi seputar ' . $queryText . ' di OneBuild.';
        }

        $heading = 'Pencarian ' . ucwords($queryText);

        $canonicalUrl = Seo::absoluteUrl('/search/' . $slug);

        $collectionData = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $heading,
            'description' => $metaDescription,
            'url' => $canonicalUrl,
        ];

        $jsonLd = [];
        $encoded = json_encode($collectionData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (is_string($encoded)) {
            $jsonLd[] = $encoded;
        }

        $this->view('public/search/index', [
            'pageTitle' => $pageTitle,
            'metaDescription' => $metaDescription,
            'query' => $queryText,
            'heading' => $heading,
            'products' => $state['products'],
            'results' => $state['products'],
            'page' => $state['page'],
            'totalPages' => $state['totalPages'],
            'sort' => $state['sort'],
            'total' => $state['total'],
            'pagePath' => '/search/' . $slug,
            'pageParams' => [],
            'robotsOverride' => 'index, follow',
            'canonicalUrl' => $canonicalUrl,
            'aiParams' => $state['aiParams'],
            'seo' => $seo,
            'jsonLd' => $jsonLd,
            'showSortForm' => false,
        ]);
    }

    /**
     * Render the shared public search view with the given page state.
     */
    private function renderSearchPage(
        string $query,
        array $products,
        int $total,
        int $page,
        int $totalPages,
        string $sort,
        string $pagePath,
        array $pageParams,
        string $canonicalUrl,
        array $aiParams = []
    ): void {
        $pageTitle = 'Cari';
        if ($query !== '') {
            $pageTitle = 'Hasil pencarian: ' . $query . ' | OneBuild';
        }

        $this->view('public/search/index', [
            'pageTitle' => $pageTitle,
            'metaDescription' => 'Cari informasi',
            'query' => $query,
            'products' => $products,
            'results' => $products,
            'page' => $page,
            'totalPages' => $totalPages,
            'sort' => $sort,
            'total' => $total,
            'pagePath' => $pagePath,
            'pageParams' => $pageParams,
            'robotsOverride' => 'noindex, follow',
            'canonicalUrl' => $canonicalUrl,
            'aiParams' => $aiParams,
        ]);
    }
}
