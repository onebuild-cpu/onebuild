<?php
$base = isset($GLOBALS['base']) ? $GLOBALS['base'] : '';
$nonce = isset($GLOBALS['csp_nonce']) ? $GLOBALS['csp_nonce'] : '';
if (!isset($pageTitle)) {
    $pageTitle = 'Daftar';
}
if (!isset($metaDescription)) {
    $metaDescription = 'Buat akun anggota';
}

$usernameValue = isset($_POST['username']) ? $_POST['username'] : '';
$whatsappValue = isset($_POST['whatsapp']) ? $_POST['whatsapp'] : '';
?>
<?php $bodyClass = 'bg-light'; ?>
<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../layouts/navbar.php'; ?>

    <div class="container">
        <div class="row justify-content-center mt-5">
            <div class="col-md-6 col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="text-center mb-4">Daftar</h2>
                        <form method="POST" action="<?= $base ?>/register/submit" novalidate>
                            <?= \App\Core\CsrfProtection::getHiddenInput() ?>

                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username"
                                       value="<?= htmlspecialchars($usernameValue) ?>"
                                       placeholder="contoh: budisantoso" required minlength="3" maxlength="50"
                                       pattern="^[a-zA-Z0-9_]{3,50}$" autocomplete="username">
                                <div class="form-text">3-50 karakter. Hanya huruf, angka, dan garis bawah (_).</div>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Kata Sandi</label>
                                <input type="password" class="form-control" id="password" name="password"
                                       required minlength="8" autocomplete="new-password">
                                <div class="form-text">Minimal 8 karakter.</div>
                            </div>

                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Konfirmasi Kata Sandi</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                       required minlength="8" autocomplete="new-password">
                            </div>

                            <div class="mb-3">
                                <label for="whatsapp" class="form-label">Nomor WhatsApp</label>
                                <input type="tel" class="form-control" id="whatsapp" name="whatsapp"
                                       value="<?= htmlspecialchars($whatsappValue) ?>"
                                       placeholder="08123456789" required pattern="^[+0].*$" autocomplete="tel">
                                <div class="form-text">Diawali 08... atau +62... (otomatis diformat ke +62).</div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Buat Akun</button>
                            </div>
                        </form>
                        <p class="text-center mt-3">
                            Sudah punya akun? <a href="<?= $base ?>/login">Masuk</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>