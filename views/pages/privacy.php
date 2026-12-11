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
    $pageTitle = 'Kebijakan Privasi';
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
    <h1 class="fw-bold mb-4">Kebijakan Privasi</h1>

    <hr>

    <h2 class="h4 mt-4">Pendahuluan</h2>
    <p>AristaJogja menghormati privasi Anda. Kebijakan ini menjelaskan bagaimana kami mengumpulkan, menggunakan, dan melindungi informasi Anda saat Anda menggunakan situs kami.</p>

    <h2 class="h4 mt-4">Informasi yang Kami Kumpulkan</h2>
    <p>Kami dapat mengumpulkan informasi non-pribadi seperti jenis browser, halaman yang dikunjungi, dan waktu kunjungan. Jika Anda mendaftar akun, kami mengumpulkan alamat email, nomor WhatsApp, dan nama pengguna Anda.</p>

    <h2 class="h4 mt-4">Penggunaan Cookie</h2>
    <p>Kami menggunakan cookie untuk memahami preferensi Anda dan menampilkan iklan yang relevan (melalui pihak ketiga seperti Google AdSense/Analytics).</p>

    <h2 class="h4 mt-4">Personalisasi Iklan dan Remarketing (Google Ads dan Meta Ads)</h2>
    <p>Dengan bergabung di AristaJogja atau mengaktifkan opsi di halaman Profil Saya, Anda mengizinkan kami mengubah alamat email dan nomor telepon/WhatsApp Anda menjadi kode hash SHA-256 (terenkripsi), lalu mengunggahnya ke Google Ads (Customer Match) dan Meta Ads (Custom Audiences) untuk menampilkan promo dan rekomendasi AristaJogja yang lebih relevan kepada Anda.</p>
    <p>Kami tidak mengirim email atau nomor telepon Anda dalam bentuk asli. Namun, kode hash tetap dapat dicocokkan oleh Google dan Meta dengan akun pengguna mereka, sehingga data ini tetap dianggap sebagai data pribadi. Pemrosesan oleh Google dan Meta tunduk pada kebijakan privasi masing-masing platform.</p>
    <p>Pengaturan ini bersifat opsional dan tidak memengaruhi akses Anda ke situs. Anda dapat menonaktifkan atau mencabutnya kapan saja melalui halaman Profil Saya. Setelah dinonaktifkan, data Anda tidak lagi disertakan dalam unggahan berikutnya. Untuk meminta penghapusan dari daftar audiens yang sudah diunggah, hubungi kami melalui kontak di bawah. Pemrosesan ini kami lakukan sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.</p>

    <h2 class="h4 mt-4">Tautan Pihak Ketiga</h2>
    <p>Situs kami dapat mengandung tautan ke situs pihak ketiga. Jika Anda mengklik tautan tersebut, pihak ketiga mungkin akan melacak kunjungan Anda sesuai dengan kebijakan privasi mereka sendiri.</p>

    <h2 class="h4 mt-4">Keamanan Data</h2>
    <p>Kami menggunakan langkah-langkah keamanan standar industri untuk melindungi data Anda, namun tidak ada metode transmisi internet yang 100% aman.</p>

    <h2 class="h4 mt-4">Hubungi Kami</h2>
    <p>Jika ada pertanyaan, hubungi kami di halo@aristajogja.com.</p>
</div>
</div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
