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
    $pageTitle = 'Pengungkapan Afiliasi';
}
if (!isset($metaDescription)) {
    $metaDescription = '';
}
?>
<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../layouts/navbar.php'; ?>

<div class="container py-5">
    <div class="row justify-content-center">
    <div class="col-lg-9">
    <h1 class="fw-bold mb-4">Pengungkapan</h1>

    <hr>

    <p>AristaJogja adalah situs informasi dan artikel. Kami tidak menjual produk dan tidak memproses pembayaran secara langsung.</p>

    <h2 class="h4 mt-4">Artinya</h2>
    <p>Konten di situs ini disediakan untuk tujuan informasi. Jika terdapat tautan ke situs pihak ketiga, tautan tersebut tidak merupakan penawaran atau jaminan dari AristaJogja.</p>

    <h2 class="h4 mt-4">Integritas</h2>
    <p>Kami berkomitmen menyajikan informasi secara jujur dan objektif. Konten dapat diperbarui sewaktu-waktu tanpa pemberitahuan terlebih dahulu.</p>
</div>
</div>
</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
