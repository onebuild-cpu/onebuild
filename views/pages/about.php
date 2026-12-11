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
    $pageTitle = 'Tentang Kami';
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
    <!-- Hero & Pengantar Utama -->
    <div class="row mb-5">
        <div class="col-12">
            <h1 class="fw-bold mb-3">Tentang AristaJogja</h1>
            <p class="text-muted lead">
                AristaJogja adalah wadah informasi, artikel, dan layanan digital yang membantu Anda menemukan bacaan dan wawasan yang relevan dengan kebutuhan sehari-hari.
            </p>
        </div>
    </div>

    <!-- Section 'Misi & Cakupan' (2 Kolom / Grid Card) -->
    <div class="row mb-5">
        <div class="col-12">
            <h2 class="fw-bold mb-3">Misi &amp; Cakupan</h2>
        </div>
        <div class="col-md-6 mb-3 mb-md-0">
            <div class="card h-100 border">
                <div class="card-body p-4">
                    <h3 class="h4 fw-bold mb-3">Informasi yang Bermanfaat</h3>
                    <p class="text-muted small mb-0">
                        Kami menyusun artikel dan informasi secara terstruktur agar mudah dipahami dan langsung dapat digunakan oleh pembaca dari berbagai latar belakang.
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100 border">
                <div class="card-body p-4">
                    <h3 class="h4 fw-bold mb-3">Konten yang Terjaga</h3>
                    <p class="text-muted small mb-0">
                        Setiap konten dikelola dan diperbarui dengan hati-hati agar tetap akurat, relevan, dan bermanfaat bagi pembaca.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 'Nilai Kami' (Blok Highlight / Callout) -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="p-4 rounded-3 bg-light">
                <h3 class="h4 fw-bold mb-2">Nilai Kami</h3>
                <p class="text-muted small">
                    AristaJogja mengutamakan kejelasan, keterbukaan, dan kualitas konten. Kami percaya informasi yang baik membantu pembaca mengambil keputusan dengan lebih percaya diri.
                </p>
                <p class="text-muted small mb-0">
                    Layanan ini dapat diakses secara gratis oleh pengunjung.
                </p>
            </div>
        </div>
    </div>

    <!-- Call to Action (CTA) & Navigasi Internal -->
    <div class="row">
        <div class="col-12">
            <div class="d-flex gap-2 flex-wrap justify-content-center">
                <a href="<?= $base ?>/artikel" class="btn btn-outline-primary">Jelajahi Artikel</a>
                <a href="<?= $base ?>/contact" class="btn btn-outline-primary">Hubungi Kami</a>
                <a href="<?= $base ?>/how-it-works" class="btn btn-primary">Pelajari Cara Kerja</a>
            </div>
        </div>
    </div>
</div>
</div>
</div>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
