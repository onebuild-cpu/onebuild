<?php
declare(strict_types=1);

// Akses root sudah dicek ke database di EntitySchemaAdminController::index().
$csrfToken = \App\Core\CsrfProtection::getToken();
$schemas = is_array($schemas ?? null) ? $schemas : [];
$tokens  = is_array($tokens ?? null) ? $tokens : [];
$base = $GLOBALS['base'] ?? '';
$baseUrl = rtrim((string) $base, '/');
$nonce = $GLOBALS['csp_nonce'] ?? '';
$pageTitle = 'Dynamic Entities & API Tokens';
$currentPage = 'entities';
?>
<?php require_once __DIR__ . '/../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../layouts/navbar.php'; ?>
<link rel="stylesheet" href="<?= $base ?>/assets/css/dashboard.css" nonce="<?= $nonce ?>">

<div class="container-fluid">
<div class="row">
<?php require_once __DIR__ . '/_sidebar.php'; ?>
<section class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4" data-base-url="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>" data-csrf="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h1 class="h4 mb-1">Dynamic Entities &amp; API Tokens</h1>
      <div class="text-muted small">Kelola tabel <code>ud_*</code> (read-only di QueryCompiler) dan token akses CRUD API.</div>
    </div>
  </div>

  <div id="entityAdminAlert" class="alert d-none" role="alert"></div>

  <div class="row g-4">
    <div class="col-lg-6">
      <div class="card shadow-sm">
        <div class="card-header fw-semibold">Buat Skema Tabel Dinamis (<code>ud_*</code>)</div>
        <div class="card-body">
          <form id="createEntityForm" class="vstack gap-3">
            <div>
              <label class="form-label">Slug (tanpa <code>ud_</code>)</label>
              <input type="text" name="slug" class="form-control" placeholder="produk" pattern="[a-z0-9_]+" required>
            </div>
            <div>
              <label class="form-label">Display Name</label>
              <input type="text" name="display_name" class="form-control" placeholder="Produk" required>
            </div>
            <div>
              <label class="form-label">Fields JSON</label>
              <textarea name="fields_json" rows="4" class="form-control font-monospace small">[{"name":"nama","type":"string","sql_type":"VARCHAR(255)","nullable":false},{"name":"harga","type":"int","sql_type":"INT","nullable":false}]</textarea>
            </div>
            <button type="submit" class="btn btn-primary">Buat Tabel &amp; Skema</button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card shadow-sm">
        <div class="card-header fw-semibold">Terbitkan API Token</div>
        <div class="card-body">
          <form id="issueTokenForm" class="vstack gap-3">
            <div>
              <label class="form-label">Nama Token</label>
              <input type="text" name="name" class="form-control" placeholder="n8n_sync" required>
            </div>
            <div class="row g-2">
              <div class="col-md-6">
                <label class="form-label">Scopes (koma)</label>
                <input type="text" name="scopes" class="form-control" value="read" placeholder="read,write,delete" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Allowed Entities (koma / *)</label>
                <input type="text" name="allowed_entities" class="form-control" placeholder="produk" required>
              </div>
            </div>
            <div class="row g-2">
              <div class="col-md-6">
                <label class="form-label">Rate Limit / Menit</label>
                <input type="number" name="rate_limit_per_min" class="form-control" value="60" min="1" max="600">
              </div>
              <div class="col-md-6">
                <label class="form-label">TTL (Jam)</label>
                <input type="number" name="ttl_hours" class="form-control" value="720" min="1" max="8760">
              </div>
            </div>
            <button type="submit" class="btn btn-success">Generate Token</button>
          </form>
          <div id="issuedTokenBox" class="alert alert-warning mt-3 d-none">
            <div class="small fw-semibold mb-1">Salin token sekarang (hanya tampil sekali):</div>
            <code id="issuedTokenValue" class="user-select-all"></code>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4 mt-1">
    <div class="col-lg-6">
      <div class="card shadow-sm">
        <div class="card-header fw-semibold">Daftar Skema Aktif</div>
        <div class="table-responsive">
          <table class="table table-sm table-striped mb-0">
            <thead><tr><th>Slug</th><th>Tabel</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($schemas as $s): ?>
                <tr>
                  <td><?= htmlspecialchars((string) ($s['slug'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                  <td><code><?= htmlspecialchars((string) ($s['table_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code></td>
                  <td><?= !empty($s['is_active']) ? 'aktif' : 'nonaktif' ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card shadow-sm">
        <div class="card-header fw-semibold">Daftar API Tokens</div>
        <div class="table-responsive">
          <table class="table table-sm table-striped mb-0">
            <thead><tr><th>Nama</th><th>Limit</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
              <?php foreach ($tokens as $t): ?>
                <tr>
                  <td><?= htmlspecialchars((string) ($t['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= (int) ($t['rate_limit_per_min'] ?? 60) ?>/m</td>
                  <td><?= empty($t['revoked_at']) ? 'aktif' : 'revoked' ?></td>
                  <td>
                    <?php if (empty($t['revoked_at'])): ?>
                      <button type="button" class="btn btn-outline-danger btn-sm revoke-token-btn" data-id="<?= (int) $t['id'] ?>">Revoke</button>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</section>
</div>
</div>

<script nonce="<?= $nonce ?>">
(() => {
  const root = document.querySelector('[data-base-url]');
  if (!root) return;
  const baseUrl = root.getAttribute('data-base-url') || '';
  const csrf = root.getAttribute('data-csrf') || document.querySelector('meta[name="csrf-token"]')?.content || '';
  const alertBox = document.getElementById('entityAdminAlert');

  const showAlert = (type, msg) => {
    alertBox.className = `alert alert-${type}`;
    alertBox.textContent = msg;
  };

  const postJson = async (path, payload = {}) => {
    const res = await fetch(`${baseUrl}/${path}`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrf
      },
      body: JSON.stringify(payload)
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.error || `HTTP ${res.status}`);
    return data;
  };

  document.getElementById('createEntityForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.currentTarget);
    try {
      const fields = JSON.parse(String(fd.get('fields_json') || '[]'));
      const out = await postJson('dashboard/entities/create', {
        slug: String(fd.get('slug') || '').trim(),
        display_name: String(fd.get('display_name') || '').trim(),
        fields
      });
      showAlert('success', `Tabel ${out.table} siap (${out.slug}).`);
    } catch (err) {
      showAlert('danger', err.message || 'Gagal membuat skema.');
    }
  });

  document.getElementById('issueTokenForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.currentTarget);
    const splitCsv = (v) => String(v || '').split(',').map((s) => s.trim()).filter(Boolean);
    try {
      const out = await postJson('dashboard/entities/tokens', {
        name: String(fd.get('name') || '').trim(),
        scopes: splitCsv(fd.get('scopes')),
        allowed_entities: splitCsv(fd.get('allowed_entities')),
        rate_limit_per_min: Number(fd.get('rate_limit_per_min') || 60),
        ttl_hours: Number(fd.get('ttl_hours') || 720)
      });
      document.getElementById('issuedTokenValue').textContent = out.token || '';
      document.getElementById('issuedTokenBox').classList.remove('d-none');
      showAlert('success', `Token "${out.name}" diterbitkan.`);
    } catch (err) {
      showAlert('danger', err.message || 'Gagal menerbitkan token.');
    }
  });

  document.querySelectorAll('.revoke-token-btn').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const id = btn.getAttribute('data-id');
      if (!id) return;
      try {
        await postJson(`dashboard/entities/tokens/${id}/revoke`);
        btn.closest('tr')?.querySelector('td:nth-child(3)')?.replaceChildren(document.createTextNode('revoked'));
        btn.remove();
        showAlert('success', `Token #${id} dicabut.`);
      } catch (err) {
        showAlert('danger', err.message || 'Gagal mencabut token.');
      }
    });
  });
})();
</script>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
