<?php
$base = $GLOBALS['base'] ?? '';$nonce = $GLOBALS['csp_nonce'] ?? '';$isEdit = !empty($asset);$action = $isEdit ? $base . '/dashboard/theme/' . (int) $asset['id'] . '/update' :$base . '/dashboard/theme/store';
?>
<?php require_once __DIR__ . '/../../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../../layouts/navbar.php'; ?>
<link rel="stylesheet" href="<?= $base ?>/assets/css/dashboard.css" nonce="<?= $nonce ?>">

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../_sidebar.php'; ?>
        <section class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><?= htmlspecialchars($pageTitle ?? 'Custom Asset') ?></h1>
                <a href="<?= $base ?>/dashboard/theme" class="btn btn-outline-secondary btn-sm">Kembali</a>
            </div>

            <form action="<?= $action ?>" method="post" class="card p-3 mb-4">
                <?= \App\Core\CsrfProtection::getHiddenInput() ?>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Nama Snippet</label>
                        <input type="text" name="name" class="form-control form-control-sm" required value="<?= htmlspecialchars($asset['name'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Slug</label>
                        <input type="text" name="slug" class="form-control form-control-sm" required placeholder="custom-hero-style" value="<?= htmlspecialchars($asset['slug'] ?? '') ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Tipe</label>
                        <select name="type" class="form-select form-select-sm">
                            <option value="css" <?= (($asset['type'] ?? 'css') === 'css') ? 'selected' : '' ?>>CSS</option>
                            <option value="js" <?= (($asset['type'] ?? '') === 'js') ? 'selected' : '' ?>>JS</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Scope</label>
                        <select name="scope" class="form-select form-select-sm">
                            <option value="frontend" <?= (($asset['scope'] ?? 'frontend') === 'frontend') ? 'selected' : '' ?>>Frontend only</option>
                            <option value="global" <?= (($asset['scope'] ?? '') === 'global') ? 'selected' : '' ?>>Global</option>
                        </select>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label small fw-semibold">Urutan</label>
                        <input type="number" name="sort_order" class="form-control form-control-sm" value="<?= (int) ($asset['sort_order'] ?? 0) ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kode CSS / JS (tanpa tag &lt;style&gt; atau &lt;script&gt;)</label>
                    <textarea name="content" rows="16" class="form-control form-control-sm font-monospace" required><?= htmlspecialchars($asset['content'] ?? '') ?></textarea>
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="is_active" id="isActive" value="1" <?= (!$isEdit || !empty($asset['is_active'])) ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="isActive">Aktifkan dan ikutkan ke bundle statis (<code>/assets/generated/custom.*</code>)</label>
                </div>

                <div>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan &amp; Rebuild Bundle</button>
                </div>
            </form>
        </section>
    </div>
</div>
<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>



