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
    $pageTitle = 'Edit Search Landing Page';
}
if (!isset($metaDescription)) {
    $metaDescription = 'Edit the SEO title and meta description for a promoted search landing page';
}
if (!isset($cacheId)) {
    $cacheId = 0;
}
if (!isset($queryText)) {
    $queryText = '';
}
if (!isset($landingSlug)) {
    $landingSlug = '';
}
if (!isset($seoTitle)) {
    $seoTitle = '';
}
if (!isset($seoDescription)) {
    $seoDescription = '';
}
if (!isset($schemaMarkup)) {
    $schemaMarkup = '';
}
?>
<?php require_once __DIR__ . '/../../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../../layouts/navbar.php'; ?>
<link rel="stylesheet" href="<?= $base ?>/assets/css/dashboard.css" nonce="<?= $nonce ?>">

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../_sidebar.php'; ?>

        <section class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Edit Search Landing Page SEO</h1>
                <a class="btn btn-outline-secondary" href="<?= $base ?>/dashboard/search-analytics">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
            </div>

            <div class="card">
                <div class="card-body">
                    <form method="POST" action="<?= $base ?>/dashboard/search-analytics/<?= (int) $cacheId ?>/update" novalidate>
                        <?= \App\Core\CsrfProtection::getHiddenInput() ?>

                        <div class="mb-3">
                            <label for="query_text" class="form-label">Search Query</label>
                            <input type="text" class="form-control" id="query_text" value="<?= htmlspecialchars((string) $queryText) ?>" readonly>
                        </div>

                        <div class="mb-3">
                            <label for="landing_slug" class="form-label">Landing Page URL</label>
                            <input type="text" class="form-control" id="landing_slug" value="<?= htmlspecialchars((string) $landingSlug) ?>" readonly>
                            <?php if ($landingSlug !== ''): ?>
                                <div class="form-text">
                                    Public URL: <a href="<?= $base ?>/search/<?= htmlspecialchars((string) $landingSlug) ?>" target="_blank" rel="noopener"><?= $base ?>/search/<?= htmlspecialchars((string) $landingSlug) ?></a>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="seo_title" class="form-label">SEO Title (Browser Title)</label>
                            <input type="text" class="form-control" id="seo_title" name="seo_title" value="<?= htmlspecialchars((string) $seoTitle) ?>" maxlength="255" required>
                        </div>

                        <div class="mb-3">
                            <label for="seo_description" class="form-label">Meta Description (Shown in Google search)</label>
                            <textarea class="form-control" id="seo_description" name="seo_description" rows="4" maxlength="255"><?= htmlspecialchars((string) $seoDescription) ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="schema_markup" class="form-label">Schema Markup (Optional JSON-LD)</label>
                            <textarea class="form-control" id="schema_markup" name="schema_markup" rows="8" placeholder="Paste valid JSON-LD here"><?= htmlspecialchars((string) $schemaMarkup) ?></textarea>
                            <div class="form-text">Leave empty to use the generated CollectionPage and ItemList schema.</div>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                            <a class="btn btn-secondary" href="<?= $base ?>/dashboard/search-analytics">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>
