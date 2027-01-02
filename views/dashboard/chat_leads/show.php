<?php
$base = isset($GLOBALS['base']) ? rtrim(preg_replace('#/public$#i', '', (string) $GLOBALS['base']), '/') : '';
$nonce = isset($GLOBALS['csp_nonce']) ? (string) $GLOBALS['csp_nonce'] : '';
require_once __DIR__ . '/../../layouts/header.php';
require_once __DIR__ . '/../../layouts/navbar.php';

$name = trim((string) ($lead['customer_name'] ?? ''));
$phone = trim((string) ($lead['customer_phone'] ?? ''));
$currentStatus = (string) ($lead['status'] ?? 'new');
?>
<link rel="stylesheet" href="<?= $base ?>/assets/css/dashboard.css" nonce="<?= htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') ?>">

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../_sidebar.php'; ?>

        <section class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center pb-2 mb-3 border-bottom gap-2">
                <div>
                    <h1 class="h2 mb-1">Transkrip Chat #<?= (int) $lead['id'] ?></h1>
                    <p class="text-muted mb-0 small">
                        Nama: <strong><?= $name !== '' ? htmlspecialchars($name, ENT_QUOTES, 'UTF-8') : 'Belum disebut' ?></strong> ·
                        WhatsApp: <strong><?= $phone !== '' ? htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') : '-' ?></strong>
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <?php if (!empty($waUrl)): ?>
                        <a href="<?= htmlspecialchars((string) $waUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-success btn-sm">
                            <i class="bi bi-whatsapp me-1"></i>Follow-up WhatsApp
                        </a>
                    <?php endif; ?>
                    <a href="<?= $base ?>/dashboard/chat-leads" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar
                    </a>
                </div>
            </div>

            <div class="card shadow-sm border-0 mb-3">
                <div class="card-body py-2">
                    <form method="POST" action="<?= $base ?>/dashboard/chat-leads/status" class="d-flex flex-wrap align-items-center gap-2">
                        <?= \App\Core\CsrfProtection::getHiddenInput() ?>
                        <input type="hidden" name="id" value="<?= (int) $lead['id'] ?>">
                        <input type="hidden" name="redirect_to" value="show">
                        <label for="leadStatus" class="form-label mb-0 small fw-semibold">Status Follow-up:</label>
                        <select id="leadStatus" name="status" class="form-select form-select-sm" style="width: auto;">
                            <option value="new" <?= $currentStatus === 'new' ? 'selected' : '' ?>>Baru</option>
                            <option value="followed_up" <?= $currentStatus === 'followed_up' ? 'selected' : '' ?>>Difollow-up</option>
                            <option value="closed" <?= $currentStatus === 'closed' ? 'selected' : '' ?>>Selesai</option>
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm">Simpan Status</button>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-body" style="max-height: 62vh; overflow-y: auto;">
                    <?php if (empty($messages)): ?>
                        <p class="text-muted text-center my-4">Tidak ada pesan pada sesi ini.</p>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($messages as $m): ?>
                                <?php $isUser = (($m['sender'] ?? '') === 'user'); ?>
                                <div class="d-flex <?= $isUser ? 'justify-content-end' : 'justify-content-start' ?>">
                                    <div class="p-3 rounded-3 <?= $isUser ? 'bg-light border' : 'bg-primary bg-opacity-10' ?>" style="max-width: 80%; white-space: pre-line;">
                                        <div class="small fw-semibold mb-1 <?= $isUser ? 'text-secondary' : 'text-primary' ?>">
                                            <?= $isUser ? ($name !== '' ? htmlspecialchars($name, ENT_QUOTES, 'UTF-8') : 'Pengunjung') : 'Asisten AI' ?>
                                            <span class="fw-normal text-muted ms-2"><?= htmlspecialchars((string) ($m['created_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                        <div><?= htmlspecialchars((string) ($m['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </div>
</div>
<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>