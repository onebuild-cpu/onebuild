<?php
$base = '';
if (isset($GLOBALS['base'])) {
    $base = $GLOBALS['base'];
}
$nonce = '';
if (isset($GLOBALS['csp_nonce'])) {
    $nonce = $GLOBALS['csp_nonce'];
}
if (!isset($pageTitle)) {
    $pageTitle = 'Artikel';
}
// Article HTML comes from the dashboard editor; clean it before printing.
$articleContentHtml = \App\Core\RichText::cleanArticle((string) $article['content']);
?>
<?php require_once __DIR__ . '/../../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../../layouts/navbar.php'; ?>

<div class="container py-5">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/">Beranda</a></li>
            <li class="breadcrumb-item"><a href="/artikel">Artikel</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($article['title']) ?></li>
        </ol>
    </nav>

    <div class="row justify-content-center">
    <div class="col-lg-9">

    <div class="row">
        <div class="col-md-8">
            <!-- Featured image -->
            <?php if ($article['thumbnail']): ?>
            <img src="<?= htmlspecialchars($base . $article['thumbnail']) ?>" class="img-fluid mb-4 rounded article-featured-image" alt="<?= htmlspecialchars($article['title']) ?>">
            <?php else: ?>
            <div class="mb-4 p-4 rounded article-featured-placeholder">
                Gambar tidak tersedia
            </div>
            <?php endif; ?>

            <article>
                <header>
                    <h1 class="fw-bold mb-3"><?= htmlspecialchars($article['title']) ?></h1>
                    <p class="text-muted small">
                        <?= date('d M Y', strtotime((string) $article['created_at'])) ?> • AristaJogja
                    </p>
                </header>

                <div class="content-detail">
                    <?= $articleContentHtml ?>
                </div>
            </article>
        </div>

        <div class="col-md-4">
            <!-- Sidebar: Meta info -->
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">Detail Artikel</h5>
                    <p class="text-muted small">
                        <?= date('d M Y', strtotime((string) $article['created_at'])) ?>
                        <?php if ($article['status'] === 'published'): ?>
                            Terbit
                        <?php else: ?>
                            Draft
                        <?php endif; ?>
                    </p>
                    <hr>
                    <p class="text-muted small">
                        <?php
                        $seoTitle = '';
                        if (isset($seo['seo_title'])) {
                            $seoTitle = (string) $seo['seo_title'];
                        }
                        $metaDesc = '';
                        if (isset($seo['seo_description'])) {
                            $metaDesc = (string) $seo['seo_description'];
                        }
                        $canonical = '';
                        if (isset($seo['canonical_url'])) {
                            $canonical = (string) $seo['canonical_url'];
                        }
                        $robots = '';
                        if (isset($seo['robots_tag'])) {
                            $robots = (string) $seo['robots_tag'];
                        }
                        ?>
                        <strong>SEO Title:</strong> <?= htmlspecialchars($seoTitle) ?><br>
                        <strong>Meta Description:</strong> <?= htmlspecialchars($metaDesc) ?><br>
                        <strong>Canonical:</strong> <?= htmlspecialchars($canonical) ?><br>
                        <strong>Robots:</strong> <?= htmlspecialchars($robots) ?><br>
                    </p>
                </div>
            </div>

            <div class="card shadow-sm mt-3">
                <div class="card-body small">
                    <h5 class="card-title">Ringkasan</h5>
                    <p class="card-text">
                        <?php
                        $excerptTruncated = substr($article['excerpt'], 0, 200);
                        if (strlen($article['excerpt']) > 200) {
                            $excerptTruncated .= '...';
                        }
                        ?>
                        <?= htmlspecialchars($excerptTruncated) ?>
                    </p>
                    <a href="#" class="btn btn-link text-primary stretched-link">Baca lebih lanjut</a>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
</div>
<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>