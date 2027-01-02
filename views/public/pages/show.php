<?php
$base = '';
if (isset($GLOBALS['base'])) {
    $base = $GLOBALS['base'];
}
$nonce = '';
if (isset($GLOBALS['csp_nonce'])) {
    $nonce = $GLOBALS['csp_nonce'];
}

$homeUrl = \App\Core\Seo::absoluteUrl('/');

$siteName = $siteName ?? ($GLOBALS['site_name'] ?? 'OneBuild');

if (empty($pageTitle)) {
    $pageTitle = 'Halaman Utama - ' . $siteName;
}
if (empty($metaDescription)) {
    $metaDescription = 'Halaman Utama ' . $siteName . '.';
}

?>

<?php require_once __DIR__ . '/../../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../../layouts/navbar.php'; ?>

<?php if (!empty($customBody)): ?>
    <?= $customBody ?>
<?php endif; ?>


<?= $renderedHtml ?? '' ?>

<?php if (!empty($customFooter)): ?>
    <?= $customFooter ?>
<?php endif; ?>
<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>