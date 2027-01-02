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
                <h1 class="h2">Custom CSS / JS</h1>
                <div class="d-flex gap-2">
                    <a class="btn btn-outline-secondary btn-sm" href="<?= $base ?>/dashboard/theme/layouts">
                        <i class="bi bi-layout-wtf"></i> Edit Navbar &amp; Footer
                    </a>
                    <a class="btn btn-primary btn-sm" href="<?= $base ?>/dashboard/theme/create">
                        <i class="bi bi-plus-lg"></i> Tambah CSS / JS
                    </a>
                </div>
            </div>

            <?php if (!empty($_GET['success'])): ?>
                <div class="alert alert-success py-2">Perubahan berhasil disimpan &amp; bundle statis diperbarui.</div>
            <?php elseif (!empty($_GET['error'])): ?>
                <div class="alert alert-danger py-2">Terjadi kesalahan: <?= htmlspecialchars((string) $_GET['error']) ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Slug</th>
                                <th>Tipe</th>
                                <th>Scope</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($assets)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Belum ada custom CSS/JS.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($assets as$a): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($a['name']) ?></td>
                                        <td><code><?= htmlspecialchars($a['slug']) ?></code></td>
                                        <td><span class="badge <?= $a['type'] === 'css' ? 'bg-info text-dark' : 'bg-warning text-dark' ?>"><?= strtoupper($a['type']) ?></span></td>
                                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($a['scope']) ?></span></td>
                                        <td>
                                            <?php if (!empty($a['is_active'])): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <a href="<?= $base ?>/dashboard/theme/<?= (int) $a['id'] ?>/edit" class="btn btn-outline-primary btn-sm">Edit</a>
                                            <form action="<?= $base ?>/dashboard/theme/<?= (int) $a['id'] ?>/delete" method="post" class="d-inline" onsubmit="return confirm('Hapus snippet ini?')">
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

