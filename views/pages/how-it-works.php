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
    $pageTitle = 'Cara Kerja';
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
    <div class="row g-5 align-items-start">

        <!-- Kolom Kiri: Judul, Langkah-langkah -->
        <div class="col-lg-7 flex-fill">

            <h1 class="fw-bold mb-3">Cara Kerja AristaJogja</h1>
            <p class="text-muted mb-4 lead">
                AristaJogja membantu Anda menemukan informasi dan artikel yang relevan dengan cepat dan mudah.
            </p>

            <!-- Daftar 3 Langkah -->
            <ul class="list-unstyled mb-3">
                <li class="d-flex align-items-start mb-3">
                    <span class="badge rounded-pill bg-primary me-3 badge-step">
                        <i class="bi bi-journal-text"></i>
                    </span>
                    <div class="flex-grow-1">
                        <h6 class="fw-normal mb-1">Telusuri Artikel</h6>
                        <p class="small text-muted mb-0">Jelajahi daftar artikel yang tersedia di halaman Artikel.</p>
                    </div>
                </li>
                <li class="d-flex align-items-start mb-3">
                    <span class="badge rounded-pill bg-primary me-3 badge-step">
                        <i class="bi bi-search"></i>
                    </span>
                    <div class="flex-grow-1">
                        <h6 class="fw-normal mb-1">Gunakan Pencarian</h6>
                        <p class="small text-muted mb-0">Masukkan kata kunci pada kolom pencarian untuk menemukan topik yang Anda butuhkan.</p>
                    </div>
                </li>
                <li class="d-flex align-items-start mb-3">
                    <span class="badge rounded-pill bg-primary me-3 badge-step">
                        <i class="bi bi-book"></i>
                    </span>
                    <div class="flex-grow-1">
                        <h6 class="fw-normal mb-1">Baca &amp; Manfaatkan</h6>
                        <p class="small text-muted mb-0">Baca artikel yang relevan dan gunakan informasinya sesuai kebutuhan Anda.</p>
                    </div>
                </li>
            </ul>

            <!-- Blok Transparansi -->
            <div class="border-top pt-4 mt-4">
                <h2 class="fw-bold mb-3">Konten yang Terjaga</h2>
                <p class="text-muted small">
                    AristaJogja bukanlah toko online dan tidak menjual barang. Seluruh konten disediakan untuk tujuan informasi dan dapat diperbarui sewaktu-waktu.
                </p>
                <p class="text-muted small">
                    Layanan ini dapat diakses secara gratis oleh pengunjung.
                </p>
            </div>

        </div>

        <!-- Kolom Kanan: Kartu Ringkasan -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Sekilas</h2>
                    <ul class="list-unstyled small mb-0">
                        <li class="d-flex align-items-center mb-2"><i class="bi bi-check-circle text-primary me-2"></i> Artikel yang mudah ditelusuri</li>
                        <li class="d-flex align-items-center mb-2"><i class="bi bi-check-circle text-primary me-2"></i> Pencarian sederhana</li>
                        <li class="d-flex align-items-center"><i class="bi bi-check-circle text-primary me-2"></i> Gratis untuk pengunjung</li>
                    </ul>
                    <a class="btn btn-primary mt-4 w-100" href="<?= $base ?>/artikel">Lihat Artikel</a>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Section FAQ Section -->
<div class="container px-3 px-md-4 mt-5 mb-5">
    <h2 class="fw-bold mb-4">Pertanyaan Umum (FAQ)</h2>
    <div class="accordion" id="faqAccordion">
        <div class="accordion-item">
            <h2 class="accordion-header" id="faqOne">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqAnswerOne" aria-expanded="false" aria-controls="faqAnswerOne">
                    Apakah AristaJogja menjual barang secara langsung?
                </button>
            </h2>
            <div id="faqAnswerOne" class="accordion-collapse collapse" aria-labelledby="faqOne" data-bs-parent="#faqAccordion">
                <div class="accordion-body small">
                    Tidak. AristaJogja adalah situs informasi dan artikel, bukan toko online.
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <h2 class="accordion-header" id="faqTwo">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqAnswerTwo" aria-expanded="false" aria-controls="faqAnswerTwo">
                    Apakah konten AristaJogja selalu diperbarui?
                </button>
            </h2>
            <div id="faqAnswerTwo" class="accordion-collapse collapse" aria-labelledby="faqTwo" data-bs-parent="#faqAccordion">
                <div class="accordion-body small">
                    Kami berupaya menjaga konten tetap relevan dan memperbaruinya secara berkala sesuai kebutuhan.
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <h2 class="accordion-header" id="faqThree">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqAnswerThree" aria-expanded="false" aria-controls="faqAnswerThree">
                    Bagaimana cara menghubungi AristaJogja?
                </button>
            </h2>
            <div id="faqAnswerThree" class="accordion-collapse collapse" aria-labelledby="faqThree" data-bs-parent="#faqAccordion">
                <div class="accordion-body small">
                    Silakan kunjungi halaman Hubungi Kami untuk informasi kontak.
                </div>
            </div>
        </div>
    </div>
</div>
</div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
