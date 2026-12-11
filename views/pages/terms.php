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
    $pageTitle = 'Syarat & Ketentuan';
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
    <h1 class="fw-bold mb-4">Syarat &amp; Ketentuan</h1>

    <hr>

    <h2 class="h4 mt-4">Penerimaan Syarat</h2>
    <p>Dengan mengakses AristaJogja, Anda menyetujui syarat dan ketentuan ini.</p>

    <h2 class="h4 mt-4">Penggunaan Situs</h2>
    <p>Anda setuju untuk menggunakan situs ini hanya untuk tujuan yang sah dan tidak melanggar hukum.</p>

    <h2 class="h4 mt-4">Akurasi Konten</h2>
    <p>Kami berusaha menyajikan informasi yang akurat. Namun, konten dapat berubah sewaktu-waktu tanpa pemberitahuan terlebih dahulu.</p>

    <h2 class="h4 mt-4">Hak Kekayaan Intelektual</h2>
    <p>Seluruh konten, desain, dan antarmuka di AristaJogja adalah milik kami dan dilindungi oleh hukum. Seluruh logo merek yang ditampilkan di situs ini adalah milik masing-masing pemiliknya.</p>

    <h2 class="h4 mt-4">Batasan Tanggung Jawab</h2>
    <p>AristaJogja tidak bertanggung jawab atas kerugian yang timbul dari penggunaan informasi di situs ini.</p>
</div>
</div>
</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
