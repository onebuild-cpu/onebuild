<?php
$base = isset($GLOBALS['base']) ? (string) $GLOBALS['base'] : '';
$nonce = isset($GLOBALS['csp_nonce']) ? (string) $GLOBALS['csp_nonce'] : '';
?>
<?php require_once __DIR__ . '/../../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../../layouts/navbar.php'; ?>
<link rel="stylesheet" href="<?= $base ?>/assets/css/dashboard.css" nonce="<?= $nonce ?>">

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../_sidebar.php'; ?>

        <section class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <div>
                    <h1 class="h2 mb-0">Site Pages</h1>
                    <p class="text-muted small mb-0">Kelola konten &amp; SEO Meta untuk halaman inti website (header, navbar, dan footer tetap otomatis).</p>
                </div>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Halaman</th>
                                <th>URL</th>
                                <th>Status</th>
                                <th>SEO Meta</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                            <?php $url = $item['slug'] === 'home' ? '/' : '/' . $item['slug']; ?>
                            <tr>
                                <td class="fw-semibold"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><a href="<?= $base . $url ?>" target="_blank" rel="noopener noreferrer"><code><?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?></code></a></td>
                                <td>
                                    <?php if ($item['status'] === 'published'): ?>
                                        <span class="badge bg-success">Published (Override)</span>
                                    <?php elseif ($item['status'] === 'draft'): ?>
                                        <span class="badge bg-warning text-dark">Draft</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Default Sistem</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($item['has_seo']): ?>
                                        <span class="badge bg-info text-dark">Tersedia</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border">Belum diisi</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="<?= $base ?>/dashboard/site-pages/<?= urlencode($item['slug']) ?>/edit" class="btn btn-sm btn-primary">
                                        <i class="bi bi-pencil-square me-1"></i> Edit &amp; SEO
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>