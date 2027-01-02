<?php
namespace App\Controllers;

use PDO;
use App\Core\Controller;

/**
 * Serves static informational and legal pages for OneBuild.
 */
class PageController extends Controller
{
    /**
     * Show the About page.
     */
    public function about(): void
    {
        $sitePage = \App\Core\SitePageRenderer::resolve($this->pdo, 'about', '/about', 'Tentang OneBuild - OneBuild');
        if ($sitePage !== null) {
            $this->view('public/pages/show', $sitePage);
            return;
        }
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => 'OneBuild',
            'url' => 'https://onebuild.test/about',
            'telephone' => '+62-812-3456-7890',
            'description' => 'OneBuild - Lightweight PHP MVC & Content Management System.',
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => 'Jalan Jakarta Pusat No. 1, Kutu Tegal, Sinduadi, Mlati',
                'addressLocality' => '',
                'addressRegion' => 'Jakarta Pusat',
                'postalCode' => '10110',
                'addressCountry' => 'ID',
            ],
        ];
        $this->view('pages/about', [
            'pageTitle' => 'Tentang OneBuild - OneBuild',
            'metaDescription' => 'About OneBuild - Lightweight PHP MVC & Content Management System.',
            'schema_markup' => json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ]);
    }
/**
     * Show the Contact page.
     */
    public function contact(): void
    {
        $sitePage = \App\Core\SitePageRenderer::resolve($this->pdo, 'contact', '/contact', 'Hubungi Kami - OneBuild (Admin)');
        if ($sitePage !== null) {
            $this->view('public/pages/show', $sitePage);
            return;
        }
        $this->view('pages/contact', [
            'pageTitle' => 'Hubungi Kami - OneBuild (Admin)',
            'metaDescription' => 'Hubungi Admin (081234567890), Tim OneBuild Jalan Jakarta Pusat No. 1 untuk info informasi layanan, dan konsultasi.',
        ]);
    }

    /**
     * Show the Privacy Policy page.
     */
    public function privacy(): void
    {
        $sitePage = \App\Core\SitePageRenderer::resolve($this->pdo, 'privacy', '/privacy', 'Kebijakan Privasi - OneBuild');
        if ($sitePage !== null) {
            $this->view('public/pages/show', $sitePage);
            return;
        }
        $this->view('pages/privacy', [
            'pageTitle' => 'Kebijakan Privasi - OneBuild',
            'metaDescription' => 'Kebijakan privasi pengelolaan data pengunjung dan calon pelanggan di situs resmi OneBuild (onebuild.test).',
        ]);
    }

    /**
     * Show the Terms and Conditions page.
     */
    public function terms(): void
    {
        $sitePage = \App\Core\SitePageRenderer::resolve($this->pdo, 'terms', '/terms', 'Syarat & Ketentuan - OneBuild');
        if ($sitePage !== null) {
            $this->view('public/pages/show', $sitePage);
            return;
        }
        $this->view('pages/terms', [
            'pageTitle' => 'Syarat & Ketentuan - OneBuild',
            'metaDescription' => 'Syarat dan ketentuan penggunaan situs informasi dan layanan penjualan OneBuild (onebuild.test).',
        ]);
    }

    /**
     * Show the Disclosure page.
     */
    public function disclosure(): void
    {
        $sitePage = \App\Core\SitePageRenderer::resolve($this->pdo, 'disclosure', '/disclosure', 'Penafian & Keterbukaan Informasi - OneBuild');
        if ($sitePage !== null) {
            $this->view('public/pages/show', $sitePage);
            return;
        }
        $this->view('pages/disclosure', [
            'pageTitle' => 'Penafian & Keterbukaan Informasi - OneBuild',
            'metaDescription' => 'Keterbukaan informasi dan penafian resmi situs onebuild.test sebagai portal informasi dan pemasaran unit OneBuild.',
        ]);
    }

    /**
     * Show a published custom page by slug, or return 404.
     */
    public function show(string $slug): void
    {
        $cleanSlug = strtolower(trim($slug));
        if ($cleanSlug === '' || preg_match('/^[a-z0-9-]+$/', $cleanSlug) !== 1) {
            http_response_code(404);
            $this->view('errors/404', ['pageTitle' => 'Halaman Tidak Ditemukan']);
            return;
        }

        $sitePage = \App\Core\SitePageRenderer::resolve($this->pdo, $cleanSlug, '/' . $cleanSlug, '');
        if ($sitePage !== null) {
            $this->view('public/pages/show', $sitePage);
            return;
        }

        $stmt = $this->pdo->prepare(
            "SELECT * FROM pages WHERE slug = :slug AND status = 'published' LIMIT 1"
        );
        $stmt->execute([':slug' => $cleanSlug]);
        $page = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$page) {
            http_response_code(404);
            $this->view('errors/404', ['pageTitle' => 'Halaman Tidak Ditemukan']);
            return;
        }

        $viewFile = file_exists(__DIR__ . '/../../views/public/pages/show.php')
            ? 'public/pages/show'
            : 'pages/show';

        $rawHtml = (string) ($page['html_content'] ?? $page['content'] ?? '');
        $renderedHtml = class_exists(\App\Core\RichText::class) && method_exists(\App\Core\RichText::class, 'cleanArticle')
            ? \App\Core\RichText::cleanArticle($rawHtml)
            : $rawHtml;

        $this->view($viewFile, [
            'pageTitle' => (string) ($page['meta_title'] ?? $page['title'] ?? 'Halaman'),
            'metaDescription' => (string) ($page['meta_description'] ?? ''),
            'renderedHtml' => $renderedHtml,
            'page' => $page,
        ]);
    }
}



