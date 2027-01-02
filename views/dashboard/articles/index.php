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
    $pageTitle = 'Articles';
}

// Set a default meta description only if the controller did not provide one
if (!isset($metaDescription)) {
    $metaDescription = 'Manage blog articles';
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
                <h1 class="h2">Articles</h1>
                <a class="btn btn-primary" href="<?= $base ?>/dashboard/articles/create">
                    <i class="bi bi-plus-lg"></i> New Article
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Thumbnail</th>
                            <th scope="col">Title</th>
                            <th scope="col">Slug</th>
                            <th scope="col">Status</th>
                            <th scope="col">Created At</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($articles)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">No articles found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($articles as $article): ?>
                            <?php
                            $statusBadge = 'bg-secondary';
                            if ($article['status'] === 'published') {
                                $statusBadge = 'bg-success';
                            } elseif ($article['status'] === 'draft') {
                                $statusBadge = 'bg-warning text-dark';
                            }

                            $thumbnailValue = '';
                            if (isset($article['thumbnail'])) {
                                $thumbnailValue = (string) $article['thumbnail'];
                            }

                            $createdAtValue = '-';
                            if (isset($article['created_at']) && $article['created_at'] !== '') {
                                $createdTimestamp = strtotime((string) $article['created_at']);
                                if ($createdTimestamp !== false) {
                                    $createdAtValue = date('d M Y', $createdTimestamp);
                                }
                            }

                            $articleTitle = (string) $article['title'];
                            ?>
                        <tr>
                            <td><?= (int) $article['id'] ?></td>
                            <td>
                                <?php if ($thumbnailValue !== ''): ?>
                                    <img src="<?= $base . htmlspecialchars($thumbnailValue) ?>" alt="<?= htmlspecialchars($articleTitle) ?>" class="img-thumbnail" width="50" height="50">
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($articleTitle) ?></td>
                            <td><?= htmlspecialchars((string) $article['slug']) ?></td>
                            <td><span class="badge <?= htmlspecialchars($statusBadge) ?>"><?= htmlspecialchars(ucfirst((string) $article['status'])) ?></span></td>
                            <td><?= htmlspecialchars($createdAtValue) ?></td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="<?= $base ?>/dashboard/articles/<?= (int) $article['id'] ?>/edit">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteArticle<?= (int) $article['id'] ?>">
                                    <i class="bi bi-trash"></i> Delete
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php foreach ($articles as $article): ?>
            <div class="modal fade" id="deleteArticle<?= (int) $article['id'] ?>" tabindex="-1" aria-labelledby="deleteArticleLabel<?= (int) $article['id'] ?>" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="POST" action="<?= $base ?>/dashboard/articles/<?= (int) $article['id'] ?>/delete">
                            <?= \App\Core\CsrfProtection::getHiddenInput() ?>
                            <div class="modal-header">
                                <h5 class="modal-title" id="deleteArticleLabel<?= (int) $article['id'] ?>">Delete Article</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                Are you sure you want to delete the article <?= htmlspecialchars((string) $article['title']) ?>?
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-danger">Delete</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>
