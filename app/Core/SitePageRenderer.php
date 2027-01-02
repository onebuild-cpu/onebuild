<?php
namespace App\Core;

use PDO;
use App\Models\PageModel;
use App\Models\SeoMetaModel;

class SitePageRenderer
{
    public static function injectNonce(string $html): string
    {
        $nonce = $GLOBALS['csp_nonce'] ?? '';
        if ($nonce === '' || $html === '') {
            return $html;
        }
        return (string) preg_replace_callback(
            '/<script\b(?![^>]*\bsrc\s*=)(?![^>]*\bnonce\s*=)([^>]*)>/i',
            static function ($m) use ($nonce) {
                return '<script nonce="' . htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') . '"' . $m[1] . '>';
            },
            $html
        );
    }

    public static function expandShortcodes(PDO $pdo, string $html): string
    {
        $base = rtrim((string) ($GLOBALS['base'] ?? ''), '/');

        if (strpos($html, '{{QUERY:') !== false) {
            $html = (string) preg_replace_callback('/\{\{QUERY:([a-zA-Z0-9\-_]+)\}\}/', static function ($m) use ($pdo) {
                $model = new \App\Models\DynamicQueryModel($pdo);
                $item = $model->findActiveBySlug($m[1]);
                if (!$item) {
                    return '';
                }
                $config = json_decode($item['config_json'] ?? '{}', true);
                if (!is_array($config)) {
                    return '';
                }
                try {
                    $rows = QueryCompiler::execute($pdo, $config);
                } catch (\Throwable $e) {
                    return '';
                }
                $out = '';
                foreach ($rows as $row) {
                    $tpl = (string) $item['template_html'];
                    foreach ($row as $key => $val) {
                        $tpl = str_replace('{{' . $key . '}}', htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8'), $tpl);
                    }
                    foreach ($row as $key => $val) {
                        if (strpos($key, 't0__') === 0) {
                            $shortKey = substr($key, 4);
                            $placeholder = '{{' . $shortKey . '}}';
                            if (strpos($tpl, $placeholder) !== false) {
                                $tpl = str_replace($placeholder, htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8'), $tpl);
                            }
                        }
                    }
                    $out .= $tpl;
                }
                return $out;
            }, $html);
        }

        if (strpos($html, '{{LATEST_ARTICLES') !== false) {
            $html = (string) preg_replace_callback('/\{\{LATEST_ARTICLES(?::(\d+))?\}\}/', static function ($m) use ($pdo, $base) {
                $limit = isset($m[1]) ? max(1, min(12, (int) $m[1])) : 3;
                $stmt = $pdo->prepare("SELECT title, slug, excerpt, thumbnail, created_at FROM articles WHERE status = 'published' ORDER BY created_at DESC LIMIT ?");
                $stmt->bindValue(1, $limit, PDO::PARAM_INT);
                $stmt->execute();
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (empty($rows)) {
                    return '<div class="onebuild-articles-empty text-muted">Belum ada artikel yang dipublikasikan.</div>';
                }

                $out = '<div class="row g-4 onebuild-articles-grid">';
                foreach ($rows as $row) {
                    $title = htmlspecialchars((string) $row['title'], ENT_QUOTES, 'UTF-8');
                    $url = htmlspecialchars($base . '/artikel/' . $row['slug'], ENT_QUOTES, 'UTF-8');
                    $excerpt = htmlspecialchars(Seo::plainText((string) ($row['excerpt'] ?? ''), 120), ENT_QUOTES, 'UTF-8');
                    $thumb = !empty($row['thumbnail']) ? htmlspecialchars($base . $row['thumbnail'], ENT_QUOTES, 'UTF-8') : '';

                    $out .= '<div class="col-md-4"><article class="card h-100 shadow-sm onebuild-article-card">';
                    if ($thumb !== '') {
                        $out .= '<a href="' . $url . '"><img src="' . $thumb . '" alt="' . $title . '" class="card-img-top object-fit-cover" style="height:200px" loading="lazy"></a>';
                    }
                    $out .= '<div class="card-body d-flex flex-column">';
                    $out .= '<h3 class="h5 card-title"><a href="' . $url . '" class="text-decoration-none text-dark">' . $title . '</a></h3>';
                    if ($excerpt !== '') {
                        $out .= '<p class="card-text text-muted small">' . $excerpt . '...</p>';
                    }
                    $out .= '<a href="' . $url . '" class="btn btn-sm btn-outline-primary mt-auto align-self-start">Baca Selengkapnya</a>';
                    $out .= '</div></article></div>';
                }
                $out .= '</div>';
                return $out;
            }, $html);
        }
        return $html;
    }

    public static function resolve(PDO $pdo, string $slug, string $canonicalPath, string $defaultTitle, string $defaultDesc = ''): ?array
    {
        try {
            $pageModel = new PageModel($pdo);
            $page = $pageModel->findPublishedSitePage($slug);
            if (!$page) {
                return null;
            }

            $seoModel = new SeoMetaModel($pdo);
            $seo = $seoModel->findByMeta('page', (int) $page['id']) ?? [];
            $expandedHtml = self::expandShortcodes($pdo, (string) $page['html_content']);
            $renderedHtml = self::injectNonce($expandedHtml);

            $pageTitle = !empty($seo['seo_title']) ? $seo['seo_title'] : $defaultTitle;
            $metaDescription = !empty($seo['seo_description'])
                ? $seo['seo_description']
                : ($defaultDesc !== '' ? $defaultDesc : Seo::plainText($renderedHtml, 160));

            return [
                'pageTitle' => $pageTitle,
                'metaDescription' => $metaDescription,
                'canonicalUrl' => !empty($seo['canonical_url']) ? $seo['canonical_url'] : Seo::absoluteUrl($canonicalPath),
                'robotsTag' => !empty($seo['robots_tag']) ? $seo['robots_tag'] : 'index, follow',
                'ogDescription' => $seo['og_description'] ?? $metaDescription,
                'twitterDescription' => $seo['twitter_description'] ?? $metaDescription,
                'schemaMarkup' => $seo['schema_markup'] ?? '',
                'customHeadTags' => $seo['custom_head_tags'] ?? '',
                'customBody' => $seo['custom_body'] ?? '',
                'customFooter' => $seo['custom_footer'] ?? '',
                'page' => $page,
                'renderedHtml' => $renderedHtml,
            ];
        } catch (\Throwable $e) {
            error_log('SitePageRenderer fallback for ' . $slug . ': ' . $e->getMessage());
            return null;
        }
    }
}

