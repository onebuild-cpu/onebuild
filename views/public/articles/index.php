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
?>
<?php require_once __DIR__ . '/../../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../../layouts/navbar.php'; ?>
<?php if (!empty($articleHeaderHtml)): ?>
    <section class="article-custom-hero">
        <?= $articleHeaderHtml ?>
    </section>
<?php endif; ?>

<div class="container py-5">
<div class="row justify-content-center">
    <div class="col-lg-9">
    <h1 class="mb-4 fw-bold moved-poppins-heading">Semua Artikel</h1>
    <div class="row g-3 row-cols-1 row-cols-md-3">
        <?php if (empty($articles)): ?>
            <div class="col-12"><p class="text-muted">Artikel tidak ditemukan.</p></div>
        <?php else: ?>
            <?php foreach ($articles as $article): ?>
                <?php
                $articleThumb = '';
                if (isset($article['thumbnail'])) {
                    $articleThumb = (string) $article['thumbnail'];
                }
                $articleTitle = '';
                if (isset($article['title'])) {
                    $articleTitle = (string) $article['title'];
                }
                $articleExcerpt = '';
                if (isset($article['excerpt'])) {
                    $articleExcerpt = (string) $article['excerpt'];
                }
                ?>
                <div class="col">
                    <a href="<?= $base ?>/artikel/<?= htmlspecialchars((string) $article['slug']) ?>" class="category-card h-100 text-decoration-none text-dark d-flex flex-column p-4 border rounded">
                        <?php if ($articleThumb !== ''): ?>
                            <img src="<?= $base . htmlspecialchars($articleThumb) ?>" alt="<?= htmlspecialchars($articleTitle) ?>" class="mb-3 rounded article-card-thumb">
                        <?php else: ?>
                            <div class="mb-3 text-primary text-center moved-icon-lg"><i class="bi bi-file-earmark-text"></i></div>
                        <?php endif; ?>
                        <small class="text-muted mb-1"><?= date('d M Y', strtotime((string) $article['created_at'])) ?></small>
                        <h5 class="category-card-name mb-2"><?= htmlspecialchars($articleTitle) ?></h5>
                        <?php if ($articleExcerpt !== ''): ?>
                            <p class="small text-muted line-clamp-3 mb-0"><?= htmlspecialchars($articleExcerpt) ?></p>
                        <?php endif; ?>
                    </a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
</div>
</div>

<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>