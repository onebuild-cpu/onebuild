<?php
namespace App\Controllers;

use PDO;
use App\Core\Controller;
use App\Core\Seo;
use App\Core\Validator;
use App\Models\ArticleModel;
use App\Models\SeoMetaModel;

/**
 * Serves public article pages.
 */
class PublicArticleController extends Controller
{
    private ArticleModel $articleModel;
    private SeoMetaModel $seoMetaModel;

    /**
     * Inject the database connection and build the article and SEO models.
     */
    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->articleModel = new ArticleModel($pdo);
        $this->seoMetaModel = new SeoMetaModel($pdo);
    }

    /**
     * List published articles for the blog page.
     */
    public function index(): void
    {
        $articleHeaderPage = \App\Core\SitePageRenderer::resolve($this->pdo, 'artikel', '/artikel', 'Artikel & Berita - OneBuild');
        $articles = $this->articleModel->findAllPublished('created_at DESC');

        $this->view('public/articles/index', [
            'pageTitle' => 'Articles',
            'metaDescription' => 'Articles and news from OneBuild',
            'currentPage' => 'articles',
            'articles' => $articles,
            'seo' => null,
            'canonicalUrl' => Seo::absoluteUrl('/artikel'),
            'ogImage' => '',
        ]);
    }

    /**
     * Show a single article by slug.
     */
    public function show(string $slug): void
    {
        $article = $this->articleModel->findBySlug($slug);

        if (!$article) {
            $this->showNotFound();
            return;
        }

        if ($article['status'] !== 'published') {
            $this->showNotFound();
            return;
        }

        $seo = $this->seoMetaModel->findByMeta('article', (int) $article['id']);

        $basePath = '';
        if (isset($GLOBALS['base'])) {
            $basePath = (string) $GLOBALS['base'];
        }

        $articleTitle = '';
        if (isset($article['title'])) {
            $articleTitle = (string) $article['title'];
        }

        // Determine page title: custom SEO > article title > default
        $pageTitle = '';
        if (isset($seo['seo_title']) && $seo['seo_title'] !== '') {
            $pageTitle = (string) $seo['seo_title'];
        } elseif ($articleTitle !== '') {
            $pageTitle = $articleTitle . ' - OneBuild';
        } else {
            $pageTitle = 'Articles - OneBuild';
        }

        // Determine meta description: custom SEO > article fields > excerpt fallback > default
        $metaDescription = '';
        if (isset($seo['seo_description']) && $seo['seo_description'] !== '') {
            $metaDescription = (string) $seo['seo_description'];
        } elseif (isset($article['meta_description']) && $article['meta_description'] !== '') {
            $metaDescription = (string) $article['meta_description'];
        } elseif (!empty($article['excerpt'])) {
            $metaDescription = \App\Core\Seo::plainText((string) $article['excerpt'], 160);
        } else {
            $metaDescription = 'Articles and news from OneBuild';
        }

        // Determine og_description: custom SEO > meta_description > excerpt fallback
        $ogDescription = '';
        if (isset($seo['og_description']) && $seo['og_description'] !== '') {
            $ogDescription = (string) $seo['og_description'];
        } elseif (!empty($metaDescription)) {
            $ogDescription = $metaDescription;
        } elseif (!empty($article['excerpt'])) {
            $ogDescription = htmlspecialchars(substr($article['excerpt'], 0, 160));
        }

        // Determine twitter_description: custom SEO > meta_description > excerpt fallback
        $twitterDescription = '';
        if (isset($seo['twitter_description']) && $seo['twitter_description'] !== '') {
            $twitterDescription = (string) $seo['twitter_description'];
        } elseif (!empty($metaDescription)) {
            $twitterDescription = $metaDescription;
        } elseif (!empty($article['excerpt'])) {
            $twitterDescription = htmlspecialchars(substr($article['excerpt'], 0, 160));
        }

        // Determine canonical URL: custom SEO > article slug URL
        $canonicalUrl = Seo::absoluteUrl('/artikel/' . $article['slug']);
        if (isset($seo['canonical_url']) && $seo['canonical_url'] !== '') {
            if (strpos((string) $seo['canonical_url'], 'http') === 0) {
                $canonicalUrl = (string) $seo['canonical_url'];
            }
        }

        // Determine robots tag: custom SEO > default
        $robotsTag = 'index, follow';
        if (isset($seo['robots_tag']) && $seo['robots_tag'] !== '') {
            $robotsTag = (string) $seo['robots_tag'];
        }

        // Determine og_image
        $ogImage = '';
        if (isset($article['thumbnail']) && $article['thumbnail'] !== '') {
            $ogImage = Seo::absoluteUrl($basePath . $article['thumbnail']);
        }

        // Breadcrumbs
        $breadcrumbs = [
            ['label' => 'Home', 'url' => $basePath . '/'],
            ['label' => 'Articles', 'url' => $basePath . '/artikel'],
            ['label' => $articleTitle, 'url' => ''],
        ];

        $crumbs = [
            ['label' => 'Home', 'path' => '/'],
            ['label' => 'Articles', 'path' => '/artikel'],
            ['label' => $articleTitle, 'path' => '/artikel/' . $article['slug']],
        ];

        // JSON-LD Schema
        $jsonLd = [];
        $breadcrumbJsonLd = Seo::breadcrumbJsonLd($crumbs);
        if ($breadcrumbJsonLd !== '') {
            $jsonLd[] = $breadcrumbJsonLd;
        }

        $articleSchema = [];
        if (isset($seo['schema_markup']) && $seo['schema_markup'] !== '') {
            $articleSchema = json_decode($seo['schema_markup'], true);
            if (!is_array($articleSchema)) {
                $articleSchema = [];
            }
        }
        if (empty($articleSchema)) {
            $articleSchema = [
                '@context' => 'https://schema.org',
                '@type' => 'Article',
                'headline' => $articleTitle,
                'image' => $ogImage,
                'author' => ['@type' => 'Organization', 'name' => 'OneBuild'],
                'publisher' => ['@type' => 'Organization', 'name' => 'OneBuild', 'logo' => ['@type' => 'ImageObject', 'url' => $basePath . '/assets/img/logo.png']],
                'datePublished' => $article['created_at'],
                'dateModified' => $article['updated_at'],
                'description' => htmlspecialchars((string) $article['excerpt']),
                'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonicalUrl],
            ];
        }
        $jsonLd[] = json_encode($articleSchema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $this->view('public/articles/show', [
            'pageTitle' => $pageTitle,
            'metaDescription' => $metaDescription,
            'currentPage' => 'articles',
            'article' => $article,
            'seo' => $seo,
            'canonicalUrl' => $canonicalUrl,
            'robotsTag' => $robotsTag,
            'ogDescription' => $ogDescription,
            'twitterDescription' => $twitterDescription,
            'ogImage' => $ogImage,
            'breadcrumbs' => $breadcrumbs,
            'jsonLd' => $jsonLd,
            'crumbs' => $crumbs,
            'page' => '/artikel/' . $article['slug'],
        ]);
    }

    /**
     * Render the 404 page.
     */
    private function showNotFound(): void
    {
        http_response_code(404);
        $this->view('errors/404', [
            'pageTitle' => '404 Tidak Ditemukan',
            'metaDescription' => 'Halaman yang diminta tidak ditemukan.',
        ]);
    }
}