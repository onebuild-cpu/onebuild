<?php
$base = isset($GLOBALS['base']) ? (string) $GLOBALS['base'] : '';
$nonce = isset($GLOBALS['csp_nonce']) ? (string) $GLOBALS['csp_nonce'] : '';

if (!isset($pageTitle)) {
    $pageTitle = 'SEO Defaults & Settings';
}
if (!isset($metaDescription)) {
    $metaDescription = 'Manage SEO Defaults and WhatsApp Widget';
}
if (!isset($settings)) {
    $settings = [];
}

$schemaValue = (string) ($settings['default_schema'] ?? '');
$customHeadValue = (string) ($settings['default_custom_head'] ?? '');
$customBodyValue = (string) ($settings['default_custom_body'] ?? '');
$customFooterValue = (string) ($settings['default_custom_footer'] ?? '');
$ogDescValue = (string) ($settings['default_og_desc'] ?? '');
$twitterDescValue = (string) ($settings['default_twitter_desc'] ?? '');

$waEnabled = ($settings['wa_float_enabled'] ?? '0') === '1';
$waNumber = (string) ($settings['wa_float_number'] ?? '');
$waLabel = (string) ($settings['wa_float_label'] ?? 'Chat via WhatsApp');
$waMessage = (string) ($settings['wa_float_message'] ?? 'Halo Admin, saya ingin konsultasi.');
$aiEnabled = ($settings['ai_float_enabled'] ?? '1') === '1';
$aiLabel = (string) ($settings['ai_float_label'] ?? 'Tanya OneBuild');
?>
<?php require_once __DIR__ . '/../../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../../layouts/navbar.php'; ?>
<link rel="stylesheet" href="<?= $base ?>/assets/css/dashboard.css" nonce="<?= $nonce ?>">

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../_sidebar.php'; ?>

        <section class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">SEO Defaults &amp; Settings</h1>
                <a class="btn btn-outline-secondary" href="<?= $base ?>/dashboard">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
            </div>

            <form method="POST" action="<?= $base ?>/dashboard/settings/update" novalidate>
                <?= \App\Core\CsrfProtection::getHiddenInput() ?>

                <div class="card mb-4">
                    <div class="card-header fw-semibold">
                        <i class="bi bi-whatsapp text-success me-1"></i> WhatsApp Floating Button
                    </div>
                    <div class="card-body">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="wa_float_enabled" name="wa_float_enabled" value="1" <?= $waEnabled ? 'checked' : '' ?>>
                            <label class="form-check-label" for="wa_float_enabled">Tampilkan tombol WhatsApp di frontend</label>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="wa_float_number" class="form-label">Nomor WhatsApp</label>
                                <input type="text" class="form-control" id="wa_float_number" name="wa_float_number" value="<?= htmlspecialchars($waNumber, ENT_QUOTES, 'UTF-8') ?>" placeholder="6281234567890 atau 081234567890">
                                <div class="form-text">Otomatis diformat ke kode negara <code>62</code> tanpa tanda <code>+</code> atau spasi.</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="wa_float_label" class="form-label">Judul / Label Tombol</label>
                                <input type="text" class="form-control" id="wa_float_label" name="wa_float_label" value="<?= htmlspecialchars($waLabel, ENT_QUOTES, 'UTF-8') ?>" placeholder="Chat via WhatsApp">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="wa_float_message" class="form-label">Pesan Default</label>
                            <textarea class="form-control" id="wa_float_message" name="wa_float_message" rows="2" placeholder="Halo Admin, saya ingin konsultasi."><?= htmlspecialchars($waMessage, ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <hr class="my-3">

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="ai_float_enabled" name="ai_float_enabled" value="1" <?= $aiEnabled ? 'checked' : '' ?>>
                            <label class="form-check-label" for="ai_float_enabled">Tampilkan tombol AI Chat (/chat) di floating menu</label>
                        </div>

                        <div class="mb-0">
                            <label for="ai_float_label" class="form-label">Nama Tombol AI Chat</label>
                            <input type="text" class="form-control" id="ai_float_label" name="ai_float_label" value="<?= htmlspecialchars($aiLabel, ENT_QUOTES, 'UTF-8') ?>" placeholder="Tanya OneBuild">
                            <div class="form-text">Contoh: <code>Tanya OneBuild</code>, <code>Asisten Virtual</code>, dll.</div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header fw-semibold">SEO Defaults</div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="default_schema" class="form-label">Schema Markup</label>
                            <textarea class="form-control" id="default_schema" name="default_schema" rows="6" placeholder="Paste default JSON-LD here"><?= htmlspecialchars($schemaValue) ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="default_custom_head" class="form-label">Custom Head Tags</label>
                            <textarea class="form-control" id="default_custom_head" name="default_custom_head" rows="4" placeholder="Paste default tracking codes (GA, GTM, hreflang) here"><?= htmlspecialchars($customHeadValue) ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="default_custom_body" class="form-label">Custom Body (After &lt;body&gt;)</label>
                            <textarea class="form-control" id="default_custom_body" name="default_custom_body" rows="4" placeholder="Paste default tags to inject after the opening body tag"><?= htmlspecialchars($customBodyValue) ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="default_custom_footer" class="form-label">Custom Footer (Before &lt;/body&gt;)</label>
                            <textarea class="form-control" id="default_custom_footer" name="default_custom_footer" rows="4" placeholder="Paste default tags to inject before the closing body tag"><?= htmlspecialchars($customFooterValue) ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="default_og_desc" class="form-label">OG Description</label>
                            <textarea class="form-control" id="default_og_desc" name="default_og_desc" rows="3"><?= htmlspecialchars($ogDescValue) ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="default_twitter_desc" class="form-label">Twitter Description</label>
                            <textarea class="form-control" id="default_twitter_desc" name="default_twitter_desc" rows="3"><?= htmlspecialchars($twitterDescValue) ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="mb-4">
                    <button type="submit" class="btn btn-primary">Save Settings</button>
                    <a class="btn btn-secondary" href="<?= $base ?>/dashboard">Cancel</a>
                </div>
            </form>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>