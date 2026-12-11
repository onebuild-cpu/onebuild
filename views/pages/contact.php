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
    $pageTitle = 'Hubungi Kami - AristaJogja';
}
if (!isset($metaDescription)) {
    $metaDescription = 'Hubungi tim AristaJogja untuk pertanyaan seputar informasi, artikel, kerja sama, atau bantuan akun member.';
}
?>
<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../layouts/navbar.php'; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <h1 class="fw-bold mb-3">Hubungi Kami</h1>
            <p class="lead text-muted mb-4">
                Punya pertanyaan seputar informasi dan artikel di AristaJogja, laporan tautan yang tidak aktif, atau penawaran kerja sama? Tim kami siap membantu.
            </p>

            <div class="row g-4 mb-5">
                <div class="col-md-6">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body p-4">
                            <h2 class="h5 fw-bold mb-2">Email Resmi &amp; Kerja Sama</h2>
                            <p class="text-muted small mb-3">
                                Untuk pertanyaan umum, kerja sama, maupun permintaan penghapusan data akun member.
                            </p>
                            <a href="mailto:halo@aristajogja.com" class="fw-semibold text-decoration-none">
                                halo@aristajogja.com
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body p-4">
                            <h2 class="h5 fw-bold mb-2">Media Sosial Resmi</h2>
                            <p class="text-muted small mb-3">
                                Ikuti pembaruan artikel dan informasi terbaru, serta kirim pesan langsung (DM) melalui akun resmi kami.
                            </p>
                            <a href="https://www.instagram.com/aristajogja" target="_blank" rel="noopener noreferrer" class="fw-semibold text-decoration-none">
                                @aristajogja (Instagram)
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 bg-light">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Panduan Sebelum Menghubungi Kami</h2>
                    <ul class="mb-3">
                        <li class="mb-2">
                            <strong>Informasi Umum:</strong> AristaJogja adalah situs informasi dan artikel. Kami tidak menjual barang atau memproses pembayaran.
                        </li>
                        <li class="mb-2">
                            <strong>Laporan Konten atau Tautan:</strong> Sertakan tautan halaman AristaJogja terkait agar tim kami dapat segera meninjau dan memperbarui konten.
                        </li>
                        <li class="mb-0">
                            <strong>Privasi &amp; Akun Member:</strong> Untuk permintaan penghapusan akun atau data pribadi yang terdaftar melalui Google maupun Facebook Login, kirimkan email dari alamat email akun terkait ke <strong>halo@aristajogja.com</strong> dengan subjek <em>Permintaan Penghapusan Data Akun</em>.
                        </li>
                    </ul>
                    <p class="small text-muted mb-0">
                        Estimasi waktu respons pada hari kerja (Senin–Jumat, 09.00–17.00 WIB): maksimal 1–2 hari kerja.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>