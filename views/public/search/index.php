<?php
$base = '';
if (isset($GLOBALS['base'])) {
    $base = $GLOBALS['base'];
}
$nonce = '';
if (isset($GLOBALS['csp_nonce'])) {
    $nonce = $GLOBALS['csp_nonce'];
}

if (!isset($pageTitle)) {
    $pageTitle = 'Cari';
}
if (!isset($metaDescription)) {
    $metaDescription = '';
}
if (!isset($query)) {
    $query = '';
}

$headingValue = '';
if (isset($heading)) {
    $headingValue = (string) $heading;
}
?>
<?php require_once __DIR__ . '/../../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../../layouts/navbar.php'; ?>

<div class="py-5">
<div class="row justify-content-center">
<div class="col-lg-9">
    <div class="container">
        <?php if ($query === ''): ?>
            <h1 class="fw-bold mb-4">Cari</h1>
            <p class="text-muted">Masukkan kata kunci untuk mencari informasi dan artikel.</p>
            <a class="btn btn-primary" href="<?= $base ?>/artikel">Jelajahi Artikel</a>
        <?php else: ?>
            <?php if ($headingValue !== ''): ?>
                <h1 class="fw-bold mb-2"><?= htmlspecialchars($headingValue) ?></h1>
            <?php else: ?>
                <h1 class="fw-bold mb-2">Hasil pencarian untuk: <?= htmlspecialchars((string) $query) ?></h1>
            <?php endif; ?>
            <p class="text-muted mb-4">Pencarian Anda telah kami catat. Gunakan kata kunci yang lebih spesifik untuk hasil yang lebih baik.</p>

            <div class="alert alert-light border mb-4">
                <p class="mb-2">Tidak ada hasil langsung untuk "<?= htmlspecialchars((string) $query) ?>".</p>
                <p class="text-muted mb-3">Coba kata kunci lain, periksa ejaan, atau telusuri artikel kami.</p>
                <a class="btn btn-outline-primary btn-sm" href="<?= $base ?>/artikel">Jelajahi Artikel</a>
            </div>
        <?php endif; ?>
    </div>
</div>
</div>
</div>

<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>
