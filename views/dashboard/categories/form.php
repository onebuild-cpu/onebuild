<?php
$base = $GLOBALS['base'] ?? '';
$nonce = $GLOBALS['csp_nonce'] ?? '';
$isEdit = ($mode ?? 'create') === 'edit';
$actionUrl = $isEdit ? ($base . '/dashboard/categories/' . (int) $category['id'] . '/update') : ($base . '/dashboard/categories/store');
?>
<?php require_once __DIR__ . '/../../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../../layouts/navbar.php'; ?>
<link rel="stylesheet" href="<?= $base ?>/assets/css/dashboard.css" nonce="<?= $nonce ?>">

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../_sidebar.php'; ?>
        <section class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><?= $isEdit ? 'Edit Category' : 'Create Category' ?></h1>
                <a class="btn btn-outline-secondary" href="<?= $base ?>/dashboard/categories"><i class="bi bi-arrow-left"></i> Back</a>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars((string) $error) ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-body">
                    <form method="POST" action="<?= $actionUrl ?>" novalidate>
                        <?= \App\Core\CsrfProtection::getHiddenInput() ?>

                        <ul class="nav nav-tabs" role="tablist">
                            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#cat-general" type="button">General</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#cat-seo" type="button">SEO &amp; GEO</button></li>
                        </ul>

                        <div class="tab-content pt-3">
                            <div class="tab-pane fade show active" id="cat-general">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Brand / Category Name</label>
                                    <input type="text" class="form-control" id="name" name="name" value="<?= htmlspecialchars((string) ($old['name'] ?? '')) ?>" placeholder="OneBuild" required>
                                </div>
                                <div class="mb-3">
                                    <label for="slug" class="form-label">URL Slug</label>
                                    <input type="text" class="form-control" id="slug" name="slug" value="<?= htmlspecialchars((string) ($old['slug'] ?? '')) ?>" placeholder="OneBuild">
                                    <div class="form-text">Will form URLs like <code>/OneBuild/nama-kategori</code>.</div>
                                </div>
                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="4"><?= htmlspecialchars((string) ($old['description'] ?? '')) ?></textarea>
                                </div>
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" <?= ((int) ($old['is_active'] ?? 1) === 1) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="is_active">Active</label>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="cat-seo">
                                <div class="mb-3">
                                    <label for="seo_title" class="form-label">SEO Title</label>
                                    <input type="text" class="form-control" id="seo_title" name="seo_title" value="<?= htmlspecialchars((string) ($seoMeta['seo_title'] ?? '')) ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="seo_description" class="form-label">Meta Description</label>
                                    <textarea class="form-control" id="seo_description" name="seo_description" rows="3"><?= htmlspecialchars((string) ($seoMeta['seo_description'] ?? '')) ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="canonical_url" class="form-label">Canonical URL</label>
                                    <input type="url" class="form-control" id="canonical_url" name="canonical_url" value="<?= htmlspecialchars((string) ($seoMeta['canonical_url'] ?? '')) ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="robots_tag" class="form-label">Robots Tag</label>
                                    <?php $rt = $seoMeta['robots_tag'] ?? 'index, follow'; ?>
                                    <select class="form-select" id="robots_tag" name="robots_tag">
                                        <option value="index, follow" <?= $rt === 'index, follow' ? 'selected' : '' ?>>index, follow</option>
                                        <option value="noindex, follow" <?= $rt === 'noindex, follow' ? 'selected' : '' ?>>noindex, follow</option>
                                        <option value="index, nofollow" <?= $rt === 'index, nofollow' ? 'selected' : '' ?>>index, nofollow</option>
                                        <option value="noindex, nofollow" <?= $rt === 'noindex, nofollow' ? 'selected' : '' ?>>noindex, nofollow</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="og_description" class="form-label">OG Description</label>
                                    <textarea class="form-control" id="og_description" name="og_description" rows="2"><?= htmlspecialchars((string) ($seoMeta['og_description'] ?? '')) ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="twitter_description" class="form-label">Twitter Description</label>
                                    <textarea class="form-control" id="twitter_description" name="twitter_description" rows="2"><?= htmlspecialchars((string) ($seoMeta['twitter_description'] ?? '')) ?></textarea>
                                </div>
                                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'root'): ?>
                                <div class="mb-3">
                                    <label for="schema_markup" class="form-label">Schema Markup (JSON-LD)</label>
                                    <textarea class="form-control font-monospace" id="schema_markup" name="schema_markup" rows="5"><?= htmlspecialchars((string) ($seoMeta['schema_markup'] ?? '')) ?></textarea>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Changes' : 'Create Category' ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </div>
</div>
<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>