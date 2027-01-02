<?php
$base = '';
if (isset($GLOBALS['base'])) {
    $base = $GLOBALS['base'];
}
$nonce = '';
if (isset($GLOBALS['csp_nonce'])) {
    $nonce = $GLOBALS['csp_nonce'];
}
// Set a default page title only if the controller did not provide one
if (!isset($pageTitle)) {
    $pageTitle = 'Edit Article';
}

// Set a default meta description only if the controller did not provide one
if (!isset($metaDescription)) {
    $metaDescription = 'Edit a blog article';
}

if (!isset($error)) {
    $error = '';
}

$titleValue = '';
if (isset($old['title'])) {
    $titleValue = $old['title'];
}

$slugValue = '';
if (isset($old['slug'])) {
    $slugValue = $old['slug'];
}

$excerptValue = '';
if (isset($old['excerpt'])) {
    $excerptValue = $old['excerpt'];
}

$contentValue = '';
if (isset($old['content'])) {
    $contentValue = $old['content'];
}

$statusValue = 'draft';
if (isset($old['status'])) {
    $statusValue = $old['status'];
}

if (!isset($seoMeta)) {
    $seoMeta = [];
}
if (!is_array($seoMeta)) {
    $seoMeta = [];
}

$seoTitleValue = '';
if (isset($old['seo_title'])) {
    $seoTitleValue = (string) $old['seo_title'];
} elseif (isset($seoMeta['seo_title'])) {
    $seoTitleValue = (string) $seoMeta['seo_title'];
}

$seoDescriptionValue = '';
if (isset($old['seo_description'])) {
    $seoDescriptionValue = (string) $old['seo_description'];
} elseif (isset($seoMeta['seo_description'])) {
    $seoDescriptionValue = (string) $seoMeta['seo_description'];
}

$canonicalUrlValue = '';
if (isset($old['canonical_url'])) {
    $canonicalUrlValue = (string) $old['canonical_url'];
} elseif (isset($seoMeta['canonical_url'])) {
    $canonicalUrlValue = (string) $seoMeta['canonical_url'];
}

$robotsTagValue = 'index, follow';
if (isset($old['robots_tag']) && $old['robots_tag'] !== '') {
    $robotsTagValue = (string) $old['robots_tag'];
} elseif (isset($seoMeta['robots_tag']) && $seoMeta['robots_tag'] !== '') {
    $robotsTagValue = (string) $seoMeta['robots_tag'];
}

$ogDescriptionValue = '';
if (isset($old['og_description'])) {
    $ogDescriptionValue = (string) $old['og_description'];
} elseif (isset($seoMeta['og_description'])) {
    $ogDescriptionValue = (string) $seoMeta['og_description'];
}

$twitterDescriptionValue = '';
if (isset($old['twitter_description'])) {
    $twitterDescriptionValue = (string) $old['twitter_description'];
} elseif (isset($seoMeta['twitter_description'])) {
    $twitterDescriptionValue = (string) $seoMeta['twitter_description'];
}

$schemaMarkupValue = '';
if (isset($old['schema_markup'])) {
    $schemaMarkupValue = (string) $old['schema_markup'];
} elseif (isset($seoMeta['schema_markup'])) {
    $schemaMarkupValue = (string) $seoMeta['schema_markup'];
}

$customHeadTagsValue = '';
if (isset($old['custom_head_tags'])) {
    $customHeadTagsValue = (string) $old['custom_head_tags'];
} elseif (isset($seoMeta['custom_head_tags'])) {
    $customHeadTagsValue = (string) $seoMeta['custom_head_tags'];
}

$customBodyValue = '';
if (isset($old['custom_body'])) {
    $customBodyValue = (string) $old['custom_body'];
} elseif (isset($seoMeta['custom_body'])) {
    $customBodyValue = (string) $seoMeta['custom_body'];
}

$customFooterValue = '';
if (isset($old['custom_footer'])) {
    $customFooterValue = (string) $old['custom_footer'];
} elseif (isset($seoMeta['custom_footer'])) {
    $customFooterValue = (string) $seoMeta['custom_footer'];
}

$thumbnailValue = '';
if (isset($article['thumbnail'])) {
    $thumbnailValue = (string) $article['thumbnail'];
}

$thumbnailPreviewAlt = '';
if (isset($article['title'])) {
    $thumbnailPreviewAlt = (string) $article['title'];
}

$statusDraftSelected = '';
$statusPublishedSelected = '';
if ($statusValue === 'published') {
    $statusPublishedSelected = 'selected';
} else {
    $statusDraftSelected = 'selected';
}

$robotsIndexFollowSelected = '';
$robotsNoindexFollowSelected = '';
$robotsIndexNofollowSelected = '';
$robotsNoindexNofollowSelected = '';
if ($robotsTagValue === 'noindex, follow') {
    $robotsNoindexFollowSelected = 'selected';
} elseif ($robotsTagValue === 'index, nofollow') {
    $robotsIndexNofollowSelected = 'selected';
} elseif ($robotsTagValue === 'noindex, nofollow') {
    $robotsNoindexNofollowSelected = 'selected';
} else {
    $robotsIndexFollowSelected = 'selected';
}

$canManageAdvancedSeo = false;
if (isset($_SESSION['role']) && $_SESSION['role'] === 'root') {
    $canManageAdvancedSeo = true;
}
?>
<?php require_once __DIR__ . '/../../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../../layouts/navbar.php'; ?>
<link rel="stylesheet" href="<?= $base ?>/assets/css/dashboard.css" nonce="<?= $nonce ?>">

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php require_once __DIR__ . '/../_sidebar.php'; ?>

        <!-- Main content -->
        <section class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Edit Article</h1>
                <a class="btn btn-outline-secondary" href="<?= $base ?>/dashboard/articles">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-body">
                    <form method="POST" action="<?= $base ?>/dashboard/articles/<?= (int) $article['id'] ?>/update" enctype="multipart/form-data" novalidate>
                        <?= \App\Core\CsrfProtection::getHiddenInput() ?>

                        <ul class="nav nav-tabs" id="articleTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab" aria-controls="general" aria-selected="true">General</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="seo-tab" data-bs-toggle="tab" data-bs-target="#seo" type="button" role="tab" aria-controls="seo" aria-selected="false">SEO &amp; Meta</button>
                            </li>
                        </ul>

                        <div class="tab-content" id="articleTabsContent">
                            <div class="tab-pane fade show active pt-3" id="general" role="tabpanel" aria-labelledby="general-tab">
                                <div class="mb-3">
                                    <label for="title" class="form-label">Title</label>
                                    <input type="text" class="form-control" id="title" name="title" value="<?= htmlspecialchars((string) $titleValue, ENT_QUOTES, 'UTF-8') ?>" maxlength="255" required>
                                    <div class="form-text">Required. Maximum 255 characters.</div>
                                </div>

                                <div class="mb-3">
                                    <label for="category_id" class="form-label">Category</label>
                                    <select class="form-select" id="category_id" name="category_id">
                                        <option value="">-- No Category --</option>
                                        <?php $selectedCategoryId = isset($old['category_id']) ? (string) $old['category_id'] : ''; ?>
                                        <?php foreach (($categories ?? []) as $cat): ?>
                                            <option value="<?= (int) $cat['id'] ?>" <?= $selectedCategoryId === (string) $cat['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars((string) $cat['name'], ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="category_id" class="form-label">Category</label>
                                    <select class="form-select" id="category_id" name="category_id">
                                        <option value="">-- No Category --</option>
                                        <?php $selectedCategoryId = isset($old['category_id']) ? (string) $old['category_id'] : ''; ?>
                                        <?php foreach (($categories ?? []) as $cat): ?>
                                            <option value="<?= (int) $cat['id'] ?>" <?= $selectedCategoryId === (string) $cat['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars((string) $cat['name'], ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="slug" class="form-label">Slug</label>
                                    <input type="text" class="form-control" id="slug" name="slug" value="<?= htmlspecialchars((string) $slugValue, ENT_QUOTES, 'UTF-8') ?>" maxlength="120">
                                    <div class="form-text">Lowercase letters, numbers and dashes.</div>
                                </div>

                                <div class="mb-3">
                                    <label for="excerpt" class="form-label">Excerpt</label>
                                    <textarea class="form-control summernote" id="excerpt" name="excerpt" rows="5"><?= htmlspecialchars((string) $excerptValue, ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="content" class="form-label">Content</label>
                                    <textarea class="form-control summernote" id="content" name="content" rows="10"><?= htmlspecialchars((string) $contentValue, ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="thumbnail" class="form-label">Thumbnail Upload</label>
                                    <?php if ($thumbnailValue !== ''): ?>
                                        <div class="mb-2">
                                            <img src="<?= $base . htmlspecialchars((string) $thumbnailValue, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $thumbnailPreviewAlt, ENT_QUOTES, 'UTF-8') ?>" class="img-thumbnail" width="100" height="100">
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" class="form-control" id="thumbnail" name="thumbnail" accept="image/jpeg,image/png,image/gif,image/webp">
                                    <div class="form-text">Leave empty to keep the current thumbnail.</div>
                                </div>

                                <div class="mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="draft" <?= $statusDraftSelected ?>>Draft</option>
                                        <option value="published" <?= $statusPublishedSelected ?>>Published</option>
                                    </select>
                                </div>
                            </div>

                            <div class="tab-pane fade pt-3" id="seo" role="tabpanel" aria-labelledby="seo-tab">
                                <div class="mb-3">
                                    <label for="seo_title" class="form-label">SEO Title (Browser Title)</label>
                                    <input type="text" class="form-control" id="seo_title" name="seo_title" value="<?= htmlspecialchars((string) $seoTitleValue, ENT_QUOTES, 'UTF-8') ?>" maxlength="255">
                                </div>

                                <div class="mb-3">
                                    <label for="seo_description" class="form-label">Meta Description (Shown in Google search)</label>
                                    <textarea class="form-control" id="seo_description" name="seo_description" rows="4"><?= htmlspecialchars((string) $seoDescriptionValue, ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="canonical_url" class="form-label">Canonical URL</label>
                                    <input type="url" class="form-control" id="canonical_url" name="canonical_url" value="<?= htmlspecialchars((string) $canonicalUrlValue, ENT_QUOTES, 'UTF-8') ?>" maxlength="255" placeholder="Leave empty to use the page's own URL. Only enter a full URL (https://...) to override.">
                                </div>

                                <div class="mb-3">
                                    <label for="robots_tag" class="form-label">Robots Tag</label>
                                    <select class="form-select" id="robots_tag" name="robots_tag">
                                        <option value="index, follow" <?= $robotsIndexFollowSelected ?>>index, follow</option>
                                        <option value="noindex, follow" <?= $robotsNoindexFollowSelected ?>>noindex, follow</option>
                                        <option value="index, nofollow" <?= $robotsIndexNofollowSelected ?>>index, nofollow</option>
                                        <option value="noindex, nofollow" <?= $robotsNoindexNofollowSelected ?>>noindex, nofollow</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="og_description" class="form-label">OG Description</label>
                                    <textarea class="form-control" id="og_description" name="og_description" rows="3"><?= htmlspecialchars((string) $ogDescriptionValue, ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="twitter_description" class="form-label">Twitter Description</label>
                                    <textarea class="form-control" id="twitter_description" name="twitter_description" rows="3"><?= htmlspecialchars((string) $twitterDescriptionValue, ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                                <?php if ($canManageAdvancedSeo): ?>
                                <div class="mb-3">
                                    <label for="schema_markup" class="form-label">Schema Markup</label>
                                    <textarea class="form-control" id="schema_markup" name="schema_markup" rows="6" placeholder="Paste JSON-LD here"><?= htmlspecialchars((string) $schemaMarkupValue, ENT_QUOTES, 'UTF-8') ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="custom_head_tags" class="form-label">Custom Head Tags (Advanced)</label>
                                    <textarea class="form-control" id="custom_head_tags" name="custom_head_tags" rows="4"><?= htmlspecialchars((string) $customHeadTagsValue, ENT_QUOTES, 'UTF-8') ?></textarea>
                                    <div class="form-text">Paste custom tracking codes (GTM, GA, hreflang) here. They will be injected into the &lt;head&gt; of this specific article page.</div>
                                </div>

                                <div class="mb-3">
                                    <label for="custom_body" class="form-label">Custom Body Tags (Advanced)</label>
                                    <textarea class="form-control" id="custom_body" name="custom_body" rows="4"><?= htmlspecialchars((string) $customBodyValue, ENT_QUOTES, 'UTF-8') ?></textarea>
                                    <div class="form-text">Paste custom tags (for example GTM noscript) here. They will be injected at the start of the &lt;body&gt; of this specific article page.</div>
                                </div>

                                <div class="mb-3">
                                    <label for="custom_footer" class="form-label">Custom Footer Tags (Advanced)</label>
                                    <textarea class="form-control" id="custom_footer" name="custom_footer" rows="4"><?= htmlspecialchars((string) $customFooterValue, ENT_QUOTES, 'UTF-8') ?></textarea>
                                    <div class="form-text">Paste custom tags here. They will be injected before the closing &lt;/body&gt; of this specific article page.</div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                            <a class="btn btn-secondary" href="<?= $base ?>/dashboard/articles">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>
<script nonce="<?= $nonce ?>">
window.addEventListener('load', function() {
    if (typeof jQuery !== 'undefined' && typeof jQuery.fn.summernote !== 'undefined') {
        jQuery('#excerpt').summernote({
            height: 250,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'underline', 'clear']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture', 'video']],
                ['view', ['fullscreen', 'codeview', 'help']]
            ]
        });
        jQuery('#content').summernote({
            height: 500,
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'underline', 'clear']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture', 'video']],
                ['view', ['fullscreen', 'codeview', 'help']]
            ]
        });
    }
});
</script>
