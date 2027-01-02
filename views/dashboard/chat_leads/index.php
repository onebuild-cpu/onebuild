<?php
$base = isset($GLOBALS['base']) ? rtrim(preg_replace('#/public$#i', '', (string) $GLOBALS['base']), '/') : '';
$nonce = isset($GLOBALS['csp_nonce']) ? (string) $GLOBALS['csp_nonce'] : '';
require_once __DIR__ . '/../../layouts/header.php';
require_once __DIR__ . '/../../layouts/navbar.php';

$badgeMap = [
    'new' => ['label' => 'Baru', 'class' => 'bg-primary'],
    'followed_up' => ['label' => 'Difollow-up', 'class' => 'bg-success'],
    'closed' => ['label' => 'Selesai', 'class' => 'bg-secondary'],
];
?>
<link rel="stylesheet" href="<?= $base ?>/assets/css/dashboard.css" nonce="<?= htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') ?>">

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../_sidebar.php'; ?>

        <section class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center pb-2 mb-3 border-bottom gap-2">
                <div>
                    <h1 class="h2 mb-1">Lead &amp; Transkrip AI Chat</h1>
                    <p class="text-muted mb-0 small">Daftar pengunjung dari <code>/chat</code> beserta nama, nomor WhatsApp, dan riwayat percakapan.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= $base ?>/dashboard/chat-kb" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-journal-text me-1"></i>Knowledge Base (.md)
                    </a>
                    <a href="<?= $base ?>/dashboard" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i>Dasbor
                    </a>
                </div>
            </div>

            <div class="mb-3 d-flex flex-wrap gap-2">
                <?php
                $filters = [
                    'all' => 'Semua',
                    'new' => 'Baru',
                    'followed_up' => 'Difollow-up',
                    'closed' => 'Selesai',
                ];
                foreach ($filters as $key => $label):
                    $activeClass = ($statusFilter === $key) ? 'btn-dark' : 'btn-outline-secondary';
                ?>
                    <a href="<?= $base ?>/dashboard/chat-leads?status=<?= rawurlencode($key) ?>" class="btn btn-sm <?= $activeClass ?>">
                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="card shadow-sm border-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 70px;">ID</th>
                                <th>Pelanggan</th>
                                <th>WhatsApp</th>
                                <th>Pesan Terakhir</th>
                                <th style="width: 120px;">Status</th>
                                <th style="width: 155px;">Update</th>
                                <th style="width: 220px;" class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($leads)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Belum ada percakapan AI Chat untuk filter ini.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($leads as $row): ?>
                                    <?php
                                    $st = (string) ($row['status'] ?? 'new');
                                    $badge = $badgeMap[$st] ?? ['label' => $st, 'class' => 'bg-secondary'];
                                    $name = trim((string) ($row['customer_name'] ?? ''));
                                    $phone = trim((string) ($row['customer_phone'] ?? ''));
                                    $lastMsg = trim((string) ($row['last_message'] ?? ''));
                                    if (mb_strlen($lastMsg) > 75) {
                                        $lastMsg = mb_substr($lastMsg, 0, 75) . '...';
                                    }
                                    ?>
                                    <tr>
                                        <td class="text-muted small">#<?= (int) $row['id'] ?></td>
                                        <td>
                                            <div class="fw-semibold"><?= $name !== '' ? htmlspecialchars($name, ENT_QUOTES, 'UTF-8') : '<span class="text-muted fst-italic">Belum disebut</span>' ?></div>
                                            <div class="text-muted small"><?= (int) ($row['message_count'] ?? 0) ?> pesan</div>
                                        </td>
                                        <td>
                                            <?php if ($phone !== ''): ?>
                                                <span class="font-monospace small"><?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small text-secondary"><?= $lastMsg !== '' ? htmlspecialchars($lastMsg, ENT_QUOTES, 'UTF-8') : '<span class="text-muted">-</span>' ?></td>
                                        <td><span class="badge <?= $badge['class'] ?>"><?= htmlspecialchars($badge['label'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td class="text-muted small"><?= htmlspecialchars((string) ($row['updated_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-end">
                                            <div class="d-inline-flex gap-1">
                                                <a href="<?= $base ?>/dashboard/chat-leads/view?id=<?= (int) $row['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                    Transkrip
                                                </a>
                                                <?php if (!empty($row['wa_url'])): ?>
                                                    <a href="<?= htmlspecialchars((string) $row['wa_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success">
                                                        WA
                                                    </a>
                                                <?php endif; ?>
                                            </div>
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