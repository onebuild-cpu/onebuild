<?php
$base = $GLOBALS['base'] ?? '';
$nonce = $GLOBALS['csp_nonce'] ?? '';
$pageTitle = 'Entity Relations';
$metaDescription = 'Kelola relasi / JOIN antar entitas dinamis (ud_*)';
$currentPage = 'entity-relations';
// $schemas, $relations, $csrf dipassing dari controller relations()
if (!isset($schemas)) { $schemas = []; }
if (!isset($relations)) { $relations = []; }
if (!isset($csrf)) { $csrf = \App\Core\CsrfProtection::getToken(); }
?>
<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../layouts/navbar.php'; ?>
<link rel="stylesheet" href="<?= $base ?>/assets/css/dashboard.css" nonce="<?= $nonce ?>">

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/_sidebar.php'; ?>
        <section class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Manajemen Relasi Entitas</h1>
                <a href="<?= $base ?>/dashboard/entities" class="btn btn-outline-secondary btn-sm">Kembali ke Entities</a>
            </div>

            <div id="erAlert"></div>

            <div class="card p-3 mb-4">
                <h2 class="h6 mb-3">Tambah Relasi Baru</h2>
                <form id="erForm">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Tabel Parent (Sumber)</label>
                            <select name="parent_slug" class="form-select form-select-sm" required>
                                <option value="">-- Pilih Parent --</option>
                                <?php foreach ($schemas as $s): ?>
                                    <option value="<?= htmlspecialchars($s['slug'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($s['display_name'] ?? $s['slug'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Kolom Parent</label>
                            <input type="text" name="parent_column" class="form-control form-control-sm" placeholder="misal: kategori_id" required pattern="[a-z][a-z0-9_]{0,62}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Tabel Child (Target)</label>
                            <select name="child_slug" class="form-select form-select-sm" required>
                                <option value="">-- Pilih Child --</option>
                                <?php foreach ($schemas as $s): ?>
                                    <option value="<?= htmlspecialchars($s['slug'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($s['display_name'] ?? $s['slug'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Kolom Child</label>
                            <input type="text" name="child_column" class="form-control form-control-sm" value="id" required pattern="[a-z][a-z0-9_]{0,62}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tipe Relasi</label>
                            <select name="type" class="form-select form-select-sm">
                                <option value="one_to_many">One to Many</option>
                                <option value="many_to_one">Many to One</option>
                                <option value="many_to_many">Many to Many</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Aturan ON DELETE</label>
                            <select name="on_delete" class="form-select form-select-sm">
                                <option value="RESTRICT">RESTRICT (cegah hapus jika ada anak)</option>
                                <option value="CASCADE">CASCADE (hapus anak otomatis)</option>
                                <option value="SET_NULL">SET NULL (jadikan NULL)</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary btn-sm">Simpan Relasi</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card p-3">
                <h2 class="h6 mb-3">Daftar Relasi Aktif</h2>
                <?php if (empty($relations)): ?>
                    <p class="text-muted small mb-0">Belum ada relasi yang didefinisikan.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover table-sm">
                            <thead>
                                <tr>
                                    <th>Parent Table</th><th>Parent Col</th>
                                    <th>Child Table</th><th>Child Col</th>
                                    <th>Type</th><th>On Delete</th><th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($relations as $rel): ?>
                                <tr>
                                    <td><code><?= htmlspecialchars($rel['parent_table'], ENT_QUOTES, 'UTF-8') ?></code></td>
                                    <td><code><?= htmlspecialchars($rel['parent_column'], ENT_QUOTES, 'UTF-8') ?></code></td>
                                    <td><code><?= htmlspecialchars($rel['child_table'], ENT_QUOTES, 'UTF-8') ?></code></td>
                                    <td><code><?= htmlspecialchars($rel['child_column'], ENT_QUOTES, 'UTF-8') ?></code></td>
                                    <td><span class="badge bg-info"><?= htmlspecialchars($rel['relation_type'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><span class="badge bg-<?= $rel['on_delete_rule'] === 'CASCADE' ? 'danger' : 'warning' ?>"><?= htmlspecialchars($rel['on_delete_rule'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-er-del="<?= (int) $rel['id'] ?>">Hapus</button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
<script nonce="<?= $nonce ?>">
(function () {
    var ER_BASE = '<?= $base ?>';
    var ER_CSRF = <?= json_encode($csrf, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) ?>;
    var alertBox = document.getElementById('erAlert');
    function show(msg, ok) {
        alertBox.innerHTML = '<div class="alert alert-' + (ok ? 'success' : 'danger') + ' py-2 small">' + msg + '</div>';
        if (ok) { setTimeout(function () { location.reload(); }, 700); }
    }
    var form = document.getElementById('erForm');
    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var fd = new FormData(form);
            var payload = {
                parent_slug: fd.get('parent_slug'),
                parent_column: fd.get('parent_column'),
                child_slug: fd.get('child_slug'),
                child_column: fd.get('child_column'),
                type: fd.get('type'),
                on_delete: fd.get('on_delete')
            };
            fetch(ER_BASE + '/dashboard/entities/relations', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': ER_CSRF },
                body: JSON.stringify(payload)
            }).then(function (r) { return r.json().then(function (j) { return { s: r.status, j: j }; }); })
              .then(function (res) {
                  if (res.s >= 200 && res.s < 300) { show('Relasi tersimpan.', true); }
                  else { show('Gagal: ' + (res.j.error || res.s), false); }
              })
              .catch(function () { show('Kesalahan jaringan.', false); });
        });
    }
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-er-del]');
        if (!btn) { return; }
        if (!confirm('Hapus relasi ini?')) { return; }
        var id = btn.getAttribute('data-er-del');
        fetch(ER_BASE + '/dashboard/entities/relations/' + id + '/delete', {
            method: 'POST',
            headers: { 'X-CSRF-Token': ER_CSRF }
        }).then(function (r) { return r.json().then(function (j) { return { s: r.status, j: j }; }); })
          .then(function (res) {
              if (res.s >= 200 && res.s < 300) { show('Relasi dihapus.', true); }
              else { show('Gagal: ' + (res.j.error || res.s), false); }
          })
          .catch(function () { show('Kesalahan jaringan.', false); });
    });
})();
</script>