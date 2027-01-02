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
                    <h1 class="h2 mb-1">Knowledge Base AI Chat</h1>
                    <p class="text-muted mb-0 small">Pilih file <code>.md</code> di <code>storage/chat_kb/</code> untuk memperbarui informasi asisten AI.</p>
                </div>
                <a href="<?= $base ?>/dashboard" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>Kembali ke Dasbor
                </a>
            </div>

            <div class="card shadow-sm border-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Nama File</th>
                                <th style="width: 120px;">Ukuran</th>
                                <th style="width: 180px;">Terakhir Diubah</th>
                                <th style="width: 120px;" class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($files)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Belum ada file .md di folder <code>storage/chat_kb/</code>.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($files as $f): ?>
                                    <tr>
                                        <td class="fw-medium">
                                            <i class="bi bi-file-earmark-text text-primary me-2"></i><?= htmlspecialchars((string) $f['name'], ENT_QUOTES, 'UTF-8') ?>
                                        </td>
                                        <td class="text-muted small"><?= number_format(((int) $f['size']) / 1024, 1) ?> KB</td>
                                        <td class="text-muted small"><?= htmlspecialchars((string) $f['updated_at'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-end">
                                            <a href="<?= $base ?>/dashboard/chat-kb/edit?file=<?= rawurlencode((string) $f['name']) ?>" class="btn btn-primary btn-sm">
                                                <i class="bi bi-pencil-square me-1"></i>Edit
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</div>
<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>