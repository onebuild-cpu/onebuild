<?php
$reqUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
$isDashboard = (stripos($reqUri, '/dashboard') !== false);
$isChat = (preg_match('#/chat(/|\?|$)#i', $reqUri) === 1) && !$isDashboard;

if ($isDashboard || $isChat) {
    return;
}

$waEnabled = ($waSettings['wa_float_enabled'] ?? '0') === '1';
$waNumber = preg_replace('/\D+/', '', (string) ($waSettings['wa_float_number'] ?? ''));
$aiEnabled = ($waSettings['ai_float_enabled'] ?? '1') === '1';
$aiLabel = trim((string) ($waSettings['ai_float_label'] ?? 'Tanya OneBuild'));
if ($aiLabel === '') {
    $aiLabel = 'Tanya OneBuild';
}

$showWa = $waEnabled && $waNumber !== '';
if (!$showWa && !$aiEnabled) {
    return;
}

$waLabel = trim((string) ($waSettings['wa_float_label'] ?? 'Chat via WhatsApp'));
if ($waLabel === '') {
    $waLabel = 'Chat via WhatsApp';
}
$waMessage = trim((string) ($waSettings['wa_float_message'] ?? 'Halo Admin, saya ingin konsultasi.'));
if ($waMessage === '') {
    $waMessage = 'Halo Admin, saya ingin konsultasi.';
}
$directHref = $showWa ? ('https://wa.me/' . rawurlencode($waNumber) . '?text=' . rawurlencode($waMessage)) : '#';
$waBase = isset($GLOBALS['base']) ? (string) $GLOBALS['base'] : '';
$waNonce = isset($GLOBALS['csp_nonce']) ? htmlspecialchars((string) $GLOBALS['csp_nonce'], ENT_QUOTES, 'UTF-8') : '';
?>
<link rel="stylesheet" href="<?= htmlspecialchars($waBase, ENT_QUOTES, 'UTF-8') ?>/assets/css/floating-wa.css?v=1.1.0" nonce="<?= $waNonce ?>">

<div id="obWaFloat"
     class="ob-wa-wrap"
     data-wa-number="<?= htmlspecialchars($waNumber, ENT_QUOTES, 'UTF-8') ?>"
     data-wa-message="<?= htmlspecialchars($waMessage, ENT_QUOTES, 'UTF-8') ?>">
    <div class="ob-wa-menu" role="dialog" aria-label="<?= htmlspecialchars($waLabel, ENT_QUOTES, 'UTF-8') ?>">
        <div class="ob-wa-header"><?= htmlspecialchars($waLabel, ENT_QUOTES, 'UTF-8') ?></div>

        <?php if ($aiEnabled): ?>
        <a class="ob-wa-ai" href="<?= htmlspecialchars($waBase, ENT_QUOTES, 'UTF-8') ?>/chat">
            <span class="ob-wa-badge ob-wa-badge-ai"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path d="M2.678 11.894a1 1 0 0 1 .287.801 10.97 10.97 0 0 1-.398 2c1.395-.323 2.247-.697 2.634-.893a1 1 0 0 1 .71-.074A8.06 8.06 0 0 0 8 14c3.996 0 7-2.807 7-6 0-3.192-3.004-6-7-6S1 4.808 1 8c0 1.468.617 2.83 1.678 3.894zm-.493 3.905a21.682 21.682 0 0 1-.713.129c-.2.032-.352-.176-.273-.362a9.68 9.68 0 0 0 .244-.637l.003-.01c.248-.72.45-1.548.524-2.319C.743 11.37 0 9.76 0 8c0-3.866 3.582-7 8-7s8 3.134 8 7-3.582 7-8 7a9.06 9.06 0 0 1-2.347-.306c-.52.263-1.639.742-3.468 1.105z"/><path d="M5 8a1 1 0 1 1-2 0 1 1 0 0 1 2 0zm4 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0zm4 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0z"/></svg></span>
            <span>
                <span class="ob-wa-title"><?= htmlspecialchars($aiLabel, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="ob-wa-sub">Asisten chat otomatis 24/7</span>
            </span>
        </a>
        <?php endif; ?>

        <?php if ($showWa): ?>
        <a class="ob-wa-direct" href="<?= htmlspecialchars($directHref, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
            <span class="ob-wa-badge"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"><path d="M13.601 2.326A7.854 7.854 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.933 7.933 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.898 7.898 0 0 0 13.6 2.326zM7.994 14.521a6.573 6.573 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.557 6.557 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592zm3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.729.729 0 0 0-.529.247c-.182.198-.691.677-.691 1.654 0 .977.71 1.916.81 2.049.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232z"/></svg></span>
            <span>
                <span class="ob-wa-title">Chat Langsung WA</span>
                <span class="ob-wa-sub">+<?= htmlspecialchars($waNumber, ENT_QUOTES, 'UTF-8') ?></span>
            </span>
        </a>

        <form id="obWaForm" class="ob-wa-form">
            <input type="text" id="obWaName" placeholder="Nama Anda (opsional)" maxlength="80">
            <textarea id="obWaMsg" placeholder="<?= htmlspecialchars($waMessage, ENT_QUOTES, 'UTF-8') ?>" maxlength="500"></textarea>
            <button type="submit" class="ob-wa-send">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" style="vertical-align:-2px;margin-right:4px" aria-hidden="true"><path d="M13.601 2.326A7.854 7.854 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.933 7.933 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.898 7.898 0 0 0 13.6 2.326zM7.994 14.521a6.573 6.573 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.557 6.557 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592zm3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.729.729 0 0 0-.529.247c-.182.198-.691.677-.691 1.654 0 .977.71 1.916.81 2.049.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232z"/></svg> Kirim ke WhatsApp
            </button>
        </form>
        <?php endif; ?>
    </div>

    <button type="button"
            id="obWaToggle"
            class="ob-wa-btn"
            aria-label="<?= htmlspecialchars($waLabel, ENT_QUOTES, 'UTF-8') ?>"
            aria-expanded="false"
            aria-controls="obWaFloat">
        <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" fill="currentColor" viewBox="0 0 16 16" class="ob-wa-icon-open" aria-hidden="true"><path d="M13.601 2.326A7.854 7.854 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.933 7.933 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.898 7.898 0 0 0 13.6 2.326zM7.994 14.521a6.573 6.573 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.557 6.557 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592zm3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.729.729 0 0 0-.529.247c-.182.198-.691.677-.691 1.654 0 .977.71 1.916.81 2.049.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232z"/></svg>
        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 16 16" class="ob-wa-icon-close" aria-hidden="true"><path d="M2.146 2.854a.5.5 0 1 1 .708-.708L8 7.293l5.146-5.147a.5.5 0 0 1 .708.708L8.707 8l5.147 5.146a.5.5 0 0 1-.708.708L8 8.707l-5.146 5.147a.5.5 0 0 1-.708-.708L7.293 8 2.146 2.854Z"/></svg>
    </button>
</div>

<script src="<?= htmlspecialchars($waBase, ENT_QUOTES, 'UTF-8') ?>/assets/js/floating-wa.js?v=1.1.1" defer nonce="<?= $waNonce ?>"></script>


