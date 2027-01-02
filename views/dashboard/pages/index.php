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
                <h1 class="h2">Pages (Digital Brochures)</h1>
                <a class="btn btn-primary" href="<?= $base ?>/dashboard/pages/create">
                    <i class="bi bi-plus-lg"></i> Create Page
                </a>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Title</th>
                                                                <th>Public URL</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pages)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-4">No brochure pages yet. Click "Create Page" to build one.</td></tr>
                            <?php else: ?>
                                <?php foreach ($pages as $p): ?>
                                    <?php $publicUrl = '/' . $p['slug']; ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($p['title']) ?></td>
                                                                                <td><a href="<?= $base . htmlspecialchars($publicUrl) ?>" target="_blank"><?= htmlspecialchars($publicUrl) ?></a></td>
                                        <td>
                                            <?php if ($p['status'] === 'published'): ?>
                                                <span class="badge bg-success">Published</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">Draft</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <a class="btn btn-sm btn-outline-primary" href="<?= $base ?>/dashboard/pages/<?= (int) $p['id'] ?>/edit">Edit</a>
                                            <form method="POST" action="<?= $base ?>/dashboard/pages/<?= (int) $p['id'] ?>/delete" class="d-inline" onsubmit="return confirm('Delete this brochure page?');">
                                                <?= \App\Core\CsrfProtection::getHiddenInput() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</div>
<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>