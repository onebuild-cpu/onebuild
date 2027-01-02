<?php
$base = isset($GLOBALS['base']) ? (string) $GLOBALS['base'] : '';
$nonce = isset($GLOBALS['csp_nonce']) ? (string) $GLOBALS['csp_nonce'] : '';
?>
<?php require_once __DIR__ . '/../../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../../layouts/navbar.php'; ?>
<link rel="stylesheet" href="<?= $base ?>/assets/css/dashboard.css" nonce="<?= $nonce ?>">

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../_sidebar.php'; ?>

        <section class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2 mb-0">Edit Site Page: <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></h1>
                <a class="btn btn-outline-secondary" href="<?= $base ?>/dashboard/site-pages">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= $base ?>/dashboard/site-pages/<?= urlencode($slug) ?>/update" novalidate>
                <?= \App\Core\CsrfProtection::getHiddenInput() ?>

                <div class="card mb-4">
                    <div class="card-header fw-semibold">Konten Halaman</div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="title" class="form-label">Judul Halaman</label>
                                <input type="text" class="form-control" id="title" name="title" value="<?= htmlspecialchars((string) ($old['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="status" class="form-label">Status</label>
                                <?php $st = (string) ($old['status'] ?? 'draft'); ?>
                                <select class="form-select" id="status" name="status">
                                    <option value="draft" <?= $st === 'draft' ? 'selected' : '' ?>>Draft (Pakai default sistem)</option>
                                    <option value="published" <?= $st === 'published' ? 'selected' : '' ?>>Published (Override halaman)</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-0">
                            <label for="html_content" class="form-label">HTML Content</label>
                            <textarea class="form-control font-monospace" id="html_content" name="html_content" rows="12" placeholder="<section>...</section>"><?= htmlspecialchars((string) ($old['html_content'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                            <div class="form-text">Isi bagian konten utama saja. Header, Navbar, dan Footer otomatis dari layout.</div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header fw-semibold">SEO &amp; GEO Meta</div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="seo_title" class="form-label">SEO Title</label>
                            <input type="text" class="form-control" id="seo_title" name="seo_title" value="<?= htmlspecialchars((string) ($seoMeta['seo_title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="mb-3">
                            <label for="seo_description" class="form-label">Meta Description</label>
                            <textarea class="form-control" id="seo_description" name="seo_description" rows="2"><?= htmlspecialchars((string) ($seoMeta['seo_description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="canonical_url" class="form-label">Canonical URL</label>
                                <input type="text" class="form-control" id="canonical_url" name="canonical_url" value="<?= htmlspecialchars((string) ($seoMeta['canonical_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="robots_tag" class="form-label">Robots Tag</label>
                                <input type="text" class="form-control" id="robots_tag" name="robots_tag" value="<?= htmlspecialchars((string) ($seoMeta['robots_tag'] ?? 'index, follow'), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="og_description" class="form-label">OG Description</label>
                            <textarea class="form-control" id="og_description" name="og_description" rows="2"><?= htmlspecialchars((string) ($seoMeta['og_description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="twitter_description" class="form-label">Twitter Description</label>
                            <textarea class="form-control" id="twitter_description" name="twitter_description" rows="2"><?= htmlspecialchars((string) ($seoMeta['twitter_description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                        <div class="mb-0">
                            <label for="schema_markup" class="form-label">Schema Markup (JSON-LD)</label>
                            <textarea class="form-control font-monospace" id="schema_markup" name="schema_markup" rows="5"><?= htmlspecialchars((string) ($seoMeta['schema_markup'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <button type="submit" class="btn btn-primary">Save Site Page</button>
                    <a class="btn btn-secondary" href="<?= $base ?>/dashboard/site-pages">Cancel</a>
                </div>
            </form>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>