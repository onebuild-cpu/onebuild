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
    $pageTitle = 'OneBuild';
}

// Set a default meta description only if the controller did not provide one
if (!isset($metaDescription)) {
    $metaDescription = 'OneBuild dashboard';
}

$kbCount = 0;
$kbDirPath = dirname(__DIR__, 2) . '/storage/chat_kb';
if (is_dir($kbDirPath)) {
    $kbFiles = glob($kbDirPath . '/*.md') ?: [];
    $kbCount = count($kbFiles);
}

$leadsCount = 0;
try {
    if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
        $leadsCount = (int) $GLOBALS['pdo']->query('SELECT COUNT(*) FROM chat_sessions')->fetchColumn();
    } elseif (isset($this) && isset($this->pdo) && $this->pdo instanceof PDO) {
        $leadsCount = (int) $this->pdo->query('SELECT COUNT(*) FROM chat_sessions')->fetchColumn();
    }
} catch (\Throwable $e) {
    $leadsCount = 0;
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
                            <h5 class="card-title"><?= (int) $kbCount ?></h5>
                            <p class="card-text mb-0"><a class="text-white text-decoration-none stretched-link" href="<?= $base ?>/dashboard/chat-kb">Knowledge Base AI</a></p>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card stat-card bg-info text-white">
                        <div class="card-body">
                            <h5 class="card-title"><?= (int) $leadsCount ?></h5>
                            <p class="card-text mb-0"><a class="text-white text-decoration-none stretched-link" href="<?= $base ?>/dashboard/chat-leads">AI Chat Leads</a></p>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card stat-card bg-dark text-white">
                        <div class="card-body">
                            <h5 class="card-title"><i class="bi bi-search"></i></h5>
                            <p class="card-text mb-0"><a class="text-white text-decoration-none stretched-link" href="<?= $base ?>/dashboard/search-analytics">Search Analytics</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>