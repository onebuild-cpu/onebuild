<?php
$base = '';
if (isset($GLOBALS['base'])) {
    $base = $GLOBALS['base'];
}
$nonce = '';
if (isset($GLOBALS['csp_nonce'])) {
    $nonce = $GLOBALS['csp_nonce'];
}
?>
<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../layouts/navbar.php'; ?>

<main style="max-width:960px;margin:0 auto;padding:48px 20px;font-family:system-ui,-apple-system,sans-serif;">
    <h1><?= htmlspecialchars($pageTitle ?? 'Welcome', ENT_QUOTES, 'UTF-8') ?></h1>
    <p><?= htmlspecialchars($metaDescription ?? 'Site is ready. Configure your content and theme from the dashboard.', ENT_QUOTES, 'UTF-8') ?></p>
</main>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
