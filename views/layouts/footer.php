</main>
    <?php
    $base = isset($GLOBALS['base']) ? (string) $GLOBALS['base'] : '';
    $nonce = isset($GLOBALS['csp_nonce']) ? (string) $GLOBALS['csp_nonce'] : '';
    $customFooterOutput = isset($GLOBALS['seo_custom_footer_rendered']) ? (string) $GLOBALS['seo_custom_footer_rendered'] : '';

    $waSettings = [];
    if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof \PDO) {
        try {
            $settingModel = new \App\Models\SettingModel($GLOBALS['pdo']);
            foreach (['wa_float_enabled', 'wa_float_number', 'wa_float_label', 'wa_float_message', 'ai_float_enabled', 'ai_float_label'] as $k) {
                $waSettings[$k] = $settingModel->getValue($k);
            }
        } catch (\Throwable $e) {
            $waSettings = [];
        }
    }
    $footerWaNumber = preg_replace('/\D+/', '', (string) ($waSettings['wa_float_number'] ?? ''));
    $footerWaMsg = trim((string) ($waSettings['wa_float_message'] ?? 'Halo Admin, saya ingin konsultasi.'));
    ?>

    <?php
    $isDashFtr = isset($GLOBALS['requestUri']) && strpos((string) $GLOBALS['requestUri'], 'dashboard') === 0;
    $customFooterLayout = null;
    if (!$isDashFtr && isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof \PDO) {
        try {
            $stmtFtr = $GLOBALS['pdo']->query("SELECT html_content FROM theme_layouts WHERE slot = 'footer' AND is_active = 1 LIMIT 1");
            $rowFtr = $stmtFtr ? $stmtFtr->fetch(\PDO::FETCH_ASSOC) : false;
            if ($rowFtr && trim((string) $rowFtr['html_content']) !== '') {
                $customFooterLayout = \App\Core\SitePageRenderer::expandShortcodes($GLOBALS['pdo'], (string) $rowFtr['html_content']);
                $customFooterLayout = \App\Core\SitePageRenderer::injectNonce($customFooterLayout);
            }
        } catch (\Throwable $e) {
            $customFooterLayout = null;
        }
    }
    if ($customFooterLayout !== null):
        echo $customFooterLayout;
    else:
    ?>
    <!-- Fallback footer dibersihkan; dikelola lewat tabel theme_layouts -->
    <?php endif; ?>

    <?php if (!isset($loadSummernote)) { $loadSummernote = false; } ?>
    <script src="<?= $base ?>/assets/js/frontend.js?v=1.0.2" defer></script>
    <script src="<?= $base ?>/assets/js/layout.js?v=1.0.0" defer nonce="<?= $nonce ?>"></script>
    <?php if ($loadSummernote): ?>
    <script src="<?= $base ?>/assets/js/jquery.min.js?v=1.0.2" defer nonce="<?= $nonce ?>"></script>
    <?php endif; ?>
    <script src="<?= $base ?>/assets/js/bootstrap.bundle.min.js?v=1.0.2" defer nonce="<?= $nonce ?>"></script>
    <?php if ($loadSummernote): ?>
    <script src="<?= $base ?>/assets/js/summernote-bs5.min.js?v=1.0.2" defer nonce="<?= $nonce ?>"></script>
    <?php endif; ?>
    <?php if ($customFooterOutput !== ''): ?>
    <?php /* Admin-authored footer snippet from seo_meta, printed raw on purpose. */ ?>
    <?= $customFooterOutput ?>
    <?php endif; ?>
    <?php if (!$isDashFtr && is_file(dirname(__DIR__, 2) . '/public/assets/generated/custom.js')): ?>
    <script src="<?= $base ?>/assets/generated/custom.js?v=<?= filemtime(dirname(__DIR__, 2) . '/public/assets/generated/custom.js') ?>" defer nonce="<?= $nonce ?>"></script>
    <?php endif; ?>
    <?php require __DIR__ . '/../partials/floating-wa.php'; ?>
</body>
</html>




