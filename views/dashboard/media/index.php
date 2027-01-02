<?php
$base = $GLOBALS['base'] ?? '';
$nonce = $GLOBALS['csp_nonce'] ?? '';
?>
<?php require_once __DIR__ . '/../../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../../layouts/navbar.php'; ?>
<link rel="stylesheet" href="<?= $base ?>/assets/css/dashboard.css" nonce="<?= $nonce ?>">

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../_sidebar.php'; ?>
        <section class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Media Library</h1>
                <form class="d-flex gap-2" method="GET" action="<?= $base ?>/dashboard/media">
                    <input type="search" class="form-control form-control-sm" name="q" value="<?= htmlspecialchars((string) ($search ?? '')) ?>" placeholder="Search image...">
                    <button class="btn btn-sm btn-outline-secondary" type="submit">Search</button>
                </form>
            </div>

            <?php if (!empty($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= htmlspecialchars((string) $_SESSION['success']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>

            <?php if (!empty($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= htmlspecialchars((string) $_SESSION['error']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <div class="card mb-4">
                <div class="card-header fw-semibold">Upload Images (Auto-converted to WebP, max 2MB/file)</div>
                <div class="card-body">
                    <form method="POST" action="<?= $base ?>/dashboard/media/upload" enctype="multipart/form-data">
                        <?= \App\Core\CsrfProtection::getHiddenInput() ?>
                        <div class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label for="images" class="form-label">Select File(s) (JPG, PNG, GIF, WebP)</label>
                                <input type="file" class="form-control" id="images" name="images[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple required>
                            </div>
                            <div class="col-md-3">
                                <label for="title" class="form-label">Label / Model Name (optional)</label>
                                <input type="text" class="form-control" id="title" name="title" placeholder="e.g. OneBuild Seal Cosmos Black">
                            </div>
                            <div class="col-md-3">
                                <label for="alt_text" class="form-label">Alt Text (SEO)</label>
                                <input type="text" class="form-control" id="alt_text" name="alt_text" placeholder="e.g. OneBuild Seal Performance Jakarta Pusat">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-cloud-upload"></i> Upload</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="row g-3 pb-5">
                <?php if (empty($items)): ?>
                    <div class="col-12">
                        <div class="alert alert-light border text-center text-muted py-4">
                            No images uploaded yet. Upload car photos, interior banners, or color swatches above.
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                        <?php $fullUrl = rtrim($base, '/') . $item['file_path']; ?>
                        <?php $relUrl = $item['file_path']; ?>
                        <div class="col-6 col-md-4 col-lg-3">
                            <div class="card h-100 shadow-sm">
                                <div class="ratio ratio-16x9 bg-light border-bottom overflow-hidden">
                                    <img src="<?= htmlspecialchars($fullUrl) ?>" alt="<?= htmlspecialchars($item['alt_text']) ?>" class="object-fit-cover w-100 h-100" loading="lazy">
                                </div>
                                <div class="card-body p-2 d-flex flex-column">
                                    <div class="fw-semibold text-truncate small" title="<?= htmlspecialchars($item['title']) ?>">
                                        <?= htmlspecialchars($item['title']) ?>
                                    </div>
                                    <div class="text-muted" style="font-size: 11px;">
                                        <?= (int) $item['width'] ?>x<?= (int) $item['height'] ?>px &bull; <?= number_format(((int) $item['file_size']) / 1024, 1) ?> KB
                                    </div>
                                    <input type="text" class="form-control form-control-sm font-monospace my-2" value="<?= htmlspecialchars($relUrl) ?>" readonly>
                                    <div class="d-flex gap-1 mt-auto">
                                        <button type="button" class="btn btn-sm btn-outline-primary flex-fill copy-btn" data-copy="<?= htmlspecialchars($relUrl) ?>">Copy URL</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary flex-fill copy-btn" data-copy='<img src="<?= htmlspecialchars($relUrl) ?>" alt="<?= htmlspecialchars($item['alt_text']) ?>" class="img-fluid" loading="lazy">'>Copy &lt;img&gt;</button>
                                        <form method="POST" action="<?= $base ?>/dashboard/media/<?= (int) $item['id'] ?>/delete" onsubmit="return confirm('Delete this image permanently?');">
                                            <?= \App\Core\CsrfProtection::getHiddenInput() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>
<script nonce="<?= $nonce ?>">
document.querySelectorAll('.copy-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var text = btn.getAttribute('data-copy');
        navigator.clipboard.writeText(text).then(function() {
            var orig = btn.textContent;
            btn.textContent = 'Copied!';
            btn.classList.add('btn-success');
            btn.classList.remove('btn-outline-primary', 'btn-outline-secondary');
            setTimeout(function() {
                btn.textContent = orig;
                btn.classList.remove('btn-success');
                btn.classList.add(orig === 'Copy URL' ? 'btn-outline-primary' : 'btn-outline-secondary');
            }, 1400);
        });
    });
});
</script>