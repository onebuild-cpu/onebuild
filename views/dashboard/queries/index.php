<?php
$base = $GLOBALS['base'] ?? '';
$nonce = $GLOBALS['csp_nonce'] ?? '';
?>
<?php require_once __DIR__ . '/../../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../../layouts/navbar.php'; ?>
<link rel="stylesheet" href="<?= $base ?>/assets/css/dashboard.css" nonce="<?= $nonce ?>">

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../_sidebar.php'; ?>
        <section class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Dynamic Queries</h1>
                <a class="btn btn-primary" href="<?= $base ?>/dashboard/queries/create">
                    <i class="bi bi-plus-lg"></i> Buat Query Baru
                </a>
            </div>

            <?php if (!empty($_GET['success'])): ?>
                <div class="alert alert-success py-2">Perubahan berhasil disimpan.</div>
            <?php elseif (!empty($_GET['error'])): ?>
                <div class="alert alert-danger py-2">Terjadi kesalahan: <?= htmlspecialchars((string) $_GET['error']) ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Shortcode</th>
                                <th>Tabel</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($queries)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Belum ada dynamic query.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($queries as $q): ?>
                                    <?php $cfg = json_decode($q['config_json'] ?? '{}', true) ?: []; ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($q['name']) ?></td>
                                        <td><code>{{QUERY:<?= htmlspecialchars($q['slug']) ?>}}</code></td>
                                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($cfg['table'] ?? '-') ?></span><?php $jc = is_array($cfg['joins'] ?? null) ? count($cfg['joins']) : 0; if ($jc > 0): ?> <span class="badge bg-info text-dark">+<?= $jc ?> JOIN</span><?php endif; ?></td>
                                        <td>
                                            <?php if (!empty($q['is_active'])): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <a href="<?= $base ?>/dashboard/queries/<?= (int) $q['id'] ?>/edit" class="btn btn-outline-primary btn-sm">Edit</a>
                                            <form action="<?= $base ?>/dashboard/queries/<?= (int) $q['id'] ?>/delete" method="post" class="d-inline" onsubmit="return confirm('Hapus query ini?')">
                                                <?= \App\Core\CsrfProtection::getHiddenInput() ?><button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                            </form>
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


