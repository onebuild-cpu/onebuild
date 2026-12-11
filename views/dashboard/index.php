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
    $pageTitle = 'AristaJogja';
}

// Set a default meta description only if the controller did not provide one
if (!isset($metaDescription)) {
     $metaDescription = 'AristaJogja dashboard';
}
if (!isset($articleCount)) {
    $articleCount = 0;
}
if (!isset($memberCount)) {
    $memberCount = 0;
}
?>
<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../layouts/navbar.php'; ?>
<link rel="stylesheet" href="<?= $base ?>/assets/css/dashboard.css" nonce="<?= $nonce ?>">

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php require_once __DIR__ . '/_sidebar.php'; ?>

        <!-- Main content -->
        <section class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Dashboard</h1>
            </div>

            <div class="row g-4">
                <div class="col-12 col-md-4">
                    <div class="card stat-card bg-primary text-white">
                        <div class="card-body">
                            <h5 class="card-title"><?= (int) $articleCount ?></h5>
                            <p class="card-text">Articles</p>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card stat-card bg-info text-white">
                        <div class="card-body">
                            <h5 class="card-title"><?= (int) $memberCount ?></h5>
                            <p class="card-text">Active Members</p>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card stat-card bg-dark text-white">
                        <div class="card-body">
                            <h5 class="card-title"><i class="bi bi-search"></i></h5>
                            <p class="card-text mb-0">Search Analytics</p>
                            <a class="text-white small" href="<?= $base ?>/dashboard/search-analytics">Open &rarr;</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
