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
                <h1 class="h2">Categories</h1>
                <a class="btn btn-primary" href="<?= $base ?>/dashboard/categories/create">
                    <i class="bi bi-plus-lg"></i> Add Category
                </a>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Name</th>
                                <th>Slug</th>
                                <th>Articles</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($categories)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">No categories yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($categories as $cat): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($cat['name']) ?></td>
                                        <td><code><?= htmlspecialchars($cat['slug']) ?></code></td>
                                        <td><span class="badge bg-secondary"><?= (int) $cat['article_count'] ?></span></td>
                                        <td>
                                            <?php if ((int) $cat['is_active'] === 1): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <a class="btn btn-sm btn-outline-primary" href="<?= $base ?>/dashboard/categories/<?= (int) $cat['id'] ?>/edit">Edit</a>
                                            <form method="POST" action="<?= $base ?>/dashboard/categories/<?= (int) $cat['id'] ?>/delete" class="d-inline" onsubmit="return confirm('Delete this category?');">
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