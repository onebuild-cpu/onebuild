<?php
$base = isset($GLOBALS['base']) ? rtrim(preg_replace('#/public$#i', '', (string) $GLOBALS['base']), '/') : '';
$nonce = isset($GLOBALS['csp_nonce']) ? (string) $GLOBALS['csp_nonce'] : '';
require_once __DIR__ . '/../../layouts/header.php';
require_once __DIR__ . '/../../layouts/navbar.php';
?>
<link rel="stylesheet" href="<?= $base ?>/assets/css/dashboard.css" nonce="<?= htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') ?>">

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../_sidebar.php'; ?>

        <section class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center pb-2 mb-3 border-bottom gap-2">
                <div>
                    <h1 class="h2 mb-1">Edit: <code><?= htmlspecialchars((string) $filename, ENT_QUOTES, 'UTF-8') ?></code></h1>
                    <p class="text-muted mb-0 small">Terakhir diubah: <?= htmlspecialchars((string) $updatedAt, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= $base ?>/chat" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success btn-sm">
                        <i class="bi bi-chat-dots me-1"></i>Tes AI Chat
                    </a>
                    <a href="<?= $base ?>/dashboard/chat-kb" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i>Daftar File
                    </a>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <form method="POST" action="<?= $base ?>/dashboard/chat-kb/save">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) \App\Core\CsrfProtection::getToken(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="filename" value="<?= htmlspecialchars((string) $filename, ENT_QUOTES, 'UTF-8') ?>">

                        <div class="mb-3">
                            <label for="kbContent" class="form-label fw-medium">Konten Markdown</label>
                            <textarea
                                id="kbContent"
                                name="content"
                                class="form-control font-monospace"
                                rows="18"
                                style="line-height: 1.55; font-size: 0.94rem;"
                                required
                            ><?= htmlspecialchars((string) $content, ENT_QUOTES, 'UTF-8') ?></textarea>
                            <div class="form-text">Perubahan yang disimpan langsung digunakan oleh AI Chat pada pertanyaan berikutnya.</div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="<?= $base ?>/dashboard/chat-kb" class="btn btn-light">Batal</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i>Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </div>
</div>
<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>