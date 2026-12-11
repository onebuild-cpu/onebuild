<?php
$base = isset($GLOBALS['base']) ? $GLOBALS['base'] : '';
$nonce = isset($GLOBALS['csp_nonce']) ? $GLOBALS['csp_nonce'] : '';
if (!isset($pageTitle)) {
    $pageTitle = 'AristaJogja';
}
if (!isset($metaDescription)) {
    $metaDescription = 'Masuk ke AristaJogja';
}

$phoneValue = isset($_POST['phone']) ? $_POST['phone'] : '';
?>
<?php $bodyClass = 'bg-light'; ?>
<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../layouts/navbar.php'; ?>

    <div class="container">
        <div class="row justify-content-center mt-5">
            <div class="col-md-6 col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="text-center mb-4">Masuk</h2>
                        <form method="POST" action="<?= $base ?>/login/submit" novalidate>
                            <?= \App\Core\CsrfProtection::getHiddenInput() ?>

                            <div class="mb-3">
                                <label for="phone" class="form-label">Username atau Nomor WhatsApp</label>
                                <input type="text" class="form-control" id="phone" name="phone" 
                                       value="<?= htmlspecialchars($phoneValue) ?>" 
                                       placeholder="Username atau 08123456789" required autocomplete="username">
                                <div class="form-text">Masukkan username atau nomor telepon/WhatsApp (misalnya 08123456789 atau +628123456789).</div>
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">Kata Sandi</label>
                                <input type="password" class="form-control" id="password" name="password" 
                                       required autocomplete="current-password">
                            </div>

                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                <label class="form-check-label" for="remember">Ingat saya</label>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">Masuk</button>
                            </div>
                        </form>
                        <p class="text-center mt-3">
                            Belum punya akun? <a href="<?= $base ?>/register">Daftar</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>