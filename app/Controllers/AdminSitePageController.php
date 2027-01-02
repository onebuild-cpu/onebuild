<?php
namespace App\Controllers;

use PDO;
use App\Core\Controller;
use App\Core\CsrfProtection;
use App\Core\Validator;
use App\Models\PageModel;
use App\Models\SeoMetaModel;
use App\Models\SettingModel;
use Exception;

class AdminSitePageController extends Controller
{
    private const CORE_PAGES = [
        'home' => 'Home (Beranda)',
        'about' => 'About (Tentang Kami)',
        'contact' => 'Contact (Hubungi Kami)',
        'privacy' => 'Privacy Policy (Kebijakan Privasi)',
        'terms' => 'Terms & Conditions (Syarat & Ketentuan)',
        'disclosure' => 'Disclosure (Penafian)',
    ];

    private PageModel $pageModel;
    private SeoMetaModel $seoMetaModel;
    private SettingModel $settingModel;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->pageModel = new PageModel($pdo);
        $this->seoMetaModel = new SeoMetaModel($pdo);
        $this->settingModel = new SettingModel($pdo);
    }

    public function index(): void
    {
        $this->requireAdmin();

        $items = [];
        foreach (self::CORE_PAGES as $slug => $label) {
            $page = $this->pageModel->findBySlugAny($slug);
            $seo = $page ? ($this->seoMetaModel->findByMeta('page', (int) $page['id']) ?? []) : [];
            $hasSeo = !empty($seo['seo_title']) || !empty($seo['seo_description']);

            $items[] = [
                'slug' => $slug,
                'label' => $label,
                'exists' => $page !== null,
                'status' => $page['status'] ?? 'default',
                'has_seo' => $hasSeo,
                'seo_title' => $seo['seo_title'] ?? '',
                'updated_at' => $page['updated_at'] ?? null,
            ];
        }

        $this->view('dashboard/site-pages/index', [
            'pageTitle' => 'Site Pages',
            'currentPage' => 'site-pages',
            'items' => $items,
        ]);
    }

    public function edit(string $slug): void
    {
        $this->requireAdmin();
        $slug = strtolower(trim($slug));
        if (!array_key_exists($slug, self::CORE_PAGES)) {
            $_SESSION['error'] = 'Invalid site page.';
            $this->redirect('/dashboard/site-pages');
            return;
        }

        $page = $this->pageModel->findBySlugAny($slug);
        $seo = $page ? ($this->seoMetaModel->findByMeta('page', (int) $page['id']) ?? []) : [
            'robots_tag' => 'index, follow',
            'schema_markup' => $this->settingModel->getValue('default_schema'),
            'custom_head_tags' => $this->settingModel->getValue('default_custom_head'),
            'custom_body' => $this->settingModel->getValue('default_custom_body'),
            'custom_footer' => $this->settingModel->getValue('default_custom_footer'),
        ];

        $this->view('dashboard/site-pages/form', [
            'pageTitle' => 'Edit Site Page: ' . self::CORE_PAGES[$slug],
            'currentPage' => 'site-pages',
            'slug' => $slug,
            'label' => self::CORE_PAGES[$slug],
            'error' => '',
            'old' => [
                'title' => $page['title'] ?? self::CORE_PAGES[$slug],
                'html_content' => $page['html_content'] ?? '',
                'status' => $page['status'] ?? 'draft',
            ],
            'seoMeta' => $seo,
        ]);
    }

    public function update(string $slug): void
    {
        $this->requireRoot();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/dashboard/site-pages');
            return;
        }
        CsrfProtection::requireValidToken();

        $slug = strtolower(trim($slug));
        if (!array_key_exists($slug, self::CORE_PAGES)) {
            $_SESSION['error'] = 'Invalid site page.';
            $this->redirect('/dashboard/site-pages');
            return;
        }

        try {
            $title = Validator::sanitize($_POST['title'] ?? '', 255);
            if ($title === '') {
                $title = self::CORE_PAGES[$slug];
            }
            $htmlContent = (string) ($_POST['html_content'] ?? '');
            $status = Validator::sanitize($_POST['status'] ?? 'draft', 20);
            if (!in_array($status, ['draft', 'published'], true)) {
                $status = 'draft';
            }

            $seoData = [
                'seo_title' => Validator::sanitize($_POST['seo_title'] ?? '', 255),
                'seo_description' => Validator::sanitize($_POST['seo_description'] ?? '', 5000),
                'canonical_url' => Validator::sanitize($_POST['canonical_url'] ?? '', 255),
                'robots_tag' => Validator::sanitize($_POST['robots_tag'] ?? 'index, follow', 50),
                'og_description' => Validator::sanitize($_POST['og_description'] ?? '', 5000),
                'twitter_description' => Validator::sanitize($_POST['twitter_description'] ?? '', 5000),
                'custom_head_tags' => Validator::sanitize($_POST['custom_head_tags'] ?? '', 5000, true),
                'custom_body' => Validator::sanitize($_POST['custom_body'] ?? '', 5000, true),
                'custom_footer' => Validator::sanitize($_POST['custom_footer'] ?? '', 5000, true),
            ];

            $rawSchema = trim((string) ($_POST['schema_markup'] ?? ''));
            if ($rawSchema !== '') {
                $rawSchema = preg_replace('/^<script\b[^>]*>(.*)<\/script>$/is', '$1', $rawSchema);
                json_decode($rawSchema, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new Exception('Schema markup must be valid JSON.');
                }
            }
            $seoData['schema_markup'] = $rawSchema;

            $existing = $this->pageModel->findBySlugAny($slug);
            $data = [
                'title' => $title,
                'slug' => $slug,
                'is_site_page' => 1,
                'html_content' => $htmlContent,
                'status' => $status,
            ];

            if ($existing) {
                $pageId = (int) $existing['id'];
                $this->pageModel->update($pageId, $data);
            } else {
                $pageId = $this->pageModel->insert($data);
            }

            $this->seoMetaModel->saveMeta('page', $pageId, $seoData);
            $_SESSION['success'] = 'Site page updated successfully.';
            $this->redirect('/dashboard/site-pages');
        } catch (Exception $e) {
            $this->view('dashboard/site-pages/form', [
                'pageTitle' => 'Edit Site Page: ' . self::CORE_PAGES[$slug],
                'currentPage' => 'site-pages',
                'slug' => $slug,
                'label' => self::CORE_PAGES[$slug],
                'error' => $e->getMessage(),
                'old' => $_POST,
                'seoMeta' => $_POST,
            ]);
        }
    }
}
