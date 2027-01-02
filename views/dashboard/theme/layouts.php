<?php
$base =$GLOBALS['base'] ?? '';
$nonce =$GLOBALS['csp_nonce'] ?? '';
?>
<?php require_once __DIR__ . '/../../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../../layouts/navbar.php'; ?>
<link rel="stylesheet" href="<?= $base ?>/assets/css/dashboard.css" nonce="<?= $nonce ?>">

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../_sidebar.php'; ?>
        <section class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Frontend Layout (Navbar &amp; Footer)</h1>
                <a href="<?= $base ?>/dashboard/theme" class="btn btn-outline-secondary btn-sm">Custom CSS / JS</a>
            </div>

            <?php if (!empty($_GET['success'])): ?>
                <div class="alert alert-success py-2">Layout frontend berhasil disimpan.</div>
            <?php endif; ?>

            <div class="alert alert-info py-2 small">
                Perubahan di sini <strong>hanya berlaku di halaman publik (frontend)</strong>. Dashboard admin tetap memakai layout bawaan agar aman. Mendukung shortcode seperti <code>{{QUERY:slug}}</code>.
            </div>

            <form action="<?= $base ?>/dashboard/theme/layouts/save" method="post">
                <?= \App\Core\CsrfProtection::getHiddenInput() ?>
                <div class="card p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h6 mb-0">Custom Navbar HTML (Frontend)</h2>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" name="navbar_active" id="navActive" value="1" <?= !empty($navbar['is_active']) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="navActive">Aktifkan</label>
                        </div>
                    </div>
                    <textarea name="navbar_html" rows="10" class="form-control form-control-sm font-monospace" placeholder="<nav>...</nav>"><?= htmlspecialchars($navbar['html_content'] ?? '') ?></textarea>
                </div>

                <div class="card p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h6 mb-0">Custom Footer HTML (Frontend)</h2>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" name="footer_active" id="footActive" value="1" <?= !empty($footer['is_active']) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="footActive">Aktifkan</label>
                        </div>
                    </div>
                    <textarea name="footer_html" rows="10" class="form-control form-control-sm font-monospace" placeholder="<footer>...</footer>"><?= htmlspecialchars($footer['html_content'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-sm mb-4">Simpan Layout Frontend</button>
            </form>
        </section>
    </div>
</div>
<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>

