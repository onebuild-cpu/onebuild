<?php
$base = $GLOBALS['base'] ?? '';
$nonce = $GLOBALS['csp_nonce'] ?? '';
$isEdit = ($mode ?? 'create') === 'edit';
$actionUrl = $isEdit ? ($base . '/dashboard/pages/' . (int) $page['id'] . '/update') : ($base . '/dashboard/pages/store');
?>
<?php require_once __DIR__ . '/../../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../../layouts/navbar.php'; ?>
<link rel="stylesheet" href="<?= $base ?>/assets/css/dashboard.css" nonce="<?= $nonce ?>">

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../_sidebar.php'; ?>
        <section class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><?= $isEdit ? 'Edit Page' : 'Create Page' ?></h1>
                <a class="btn btn-outline-secondary" href="<?= $base ?>/dashboard/pages"><i class="bi bi-arrow-left"></i> Back</a>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars((string) $error) ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-body">
                    <form method="POST" action="<?= $actionUrl ?>" novalidate>
                        <?= \App\Core\CsrfProtection::getHiddenInput() ?>

                        <ul class="nav nav-tabs" role="tablist">
                            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#page-general" type="button">Page Content</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#page-seo" type="button">SEO &amp; GEO</button></li>
                        </ul>

                        <div class="tab-content pt-3">
                            <div class="tab-pane fade show active" id="page-general">
                                <div class="row">
                                    
                                    <div class="col-md-5 mb-3">
                                        <label for="title" class="form-label">Page Title</label>
                                        <input type="text" class="form-control" id="title" name="title" value="<?= htmlspecialchars((string) ($old['title'] ?? '')) ?>" placeholder="Nama Halaman" required>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label for="status" class="form-label">Status</label>
                                        <?php $st = $old['status'] ?? 'published'; ?>
                                        <select class="form-select" id="status" name="status">
                                            <option value="published" <?= $st === 'published' ? 'selected' : '' ?>>Published</option>
                                            <option value="draft" <?= $st === 'draft' ? 'selected' : '' ?>>Draft</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="slug" class="form-label">Slug (URL)</label>
                                    <input type="text" class="form-control" id="slug" name="slug" value="<?= htmlspecialchars((string) ($old['slug'] ?? '')) ?>" placeholder="leave empty to generate from title (e.g. seal)">
                                </div>

                                <div class="mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label for="html_content" class="form-label mb-0">HTML Content (with Inline &lt;style&gt; &amp; &lt;script&gt;)</label>
                                        <button type="button" class="btn btn-sm btn-outline-primary" id="openMediaPickerBtn">
                                            <i class="bi bi-images"></i> Upload / Insert Image
                                        </button>
                                    </div>
                                    <textarea class="form-control font-monospace" id="html_content" name="html_content" rows="18" placeholder="<style>...</style>&#10;<section>...</section>&#10;<script>...</script>" required><?= htmlspecialchars((string) ($old['html_content'] ?? '')) ?></textarea>
                                    <div class="form-text">Header &amp; Footer are inherited automatically. Inline <code>&lt;script&gt;</code> tags automatically receive the CSP nonce.</div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="page-seo">
                                <div class="mb-3">
                                    <label for="seo_title" class="form-label">SEO Title (Browser Title)</label>
                                    <input type="text" class="form-control" id="seo_title" name="seo_title" value="<?= htmlspecialchars((string) ($seoMeta['seo_title'] ?? '')) ?>" maxlength="255">
                                </div>
                                <div class="mb-3">
                                    <label for="seo_description" class="form-label">Meta Description (Shown in Google Search)</label>
                                    <textarea class="form-control" id="seo_description" name="seo_description" rows="4"><?= htmlspecialchars((string) ($seoMeta['seo_description'] ?? '')) ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="canonical_url" class="form-label">Canonical URL</label>
                                    <input type="url" class="form-control" id="canonical_url" name="canonical_url" value="<?= htmlspecialchars((string) ($seoMeta['canonical_url'] ?? '')) ?>" placeholder="Leave empty to use /slug">
                                </div>
                                <div class="mb-3">
                                    <label for="robots_tag" class="form-label">Robots Tag</label>
                                    <?php $rt = $seoMeta['robots_tag'] ?? 'index, follow'; ?>
                                    <select class="form-select" id="robots_tag" name="robots_tag">
                                        <option value="index, follow" <?= $rt === 'index, follow' ? 'selected' : '' ?>>index, follow</option>
                                        <option value="noindex, follow" <?= $rt === 'noindex, follow' ? 'selected' : '' ?>>noindex, follow</option>
                                        <option value="index, nofollow" <?= $rt === 'index, nofollow' ? 'selected' : '' ?>>index, nofollow</option>
                                        <option value="noindex, nofollow" <?= $rt === 'noindex, nofollow' ? 'selected' : '' ?>>noindex, nofollow</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="og_description" class="form-label">OG Description</label>
                                    <textarea class="form-control" id="og_description" name="og_description" rows="3"><?= htmlspecialchars((string) ($seoMeta['og_description'] ?? '')) ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="twitter_description" class="form-label">Twitter Description</label>
                                    <textarea class="form-control" id="twitter_description" name="twitter_description" rows="3"><?= htmlspecialchars((string) ($seoMeta['twitter_description'] ?? '')) ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="schema_markup" class="form-label">Schema Markup (JSON-LD)</label>
                                    <textarea class="form-control font-monospace" id="schema_markup" name="schema_markup" rows="6" placeholder='{"@context":"https://schema.org","@type":"Car",...}'><?= htmlspecialchars((string) ($seoMeta['schema_markup'] ?? '')) ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="custom_head_tags" class="form-label">Custom Head Tags</label>
                                    <textarea class="form-control font-monospace" id="custom_head_tags" name="custom_head_tags" rows="3"><?= htmlspecialchars((string) ($seoMeta['custom_head_tags'] ?? '')) ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="custom_body" class="form-label">Custom Body Tags</label>
                                    <textarea class="form-control font-monospace" id="custom_body" name="custom_body" rows="3"><?= htmlspecialchars((string) ($seoMeta['custom_body'] ?? '')) ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="custom_footer" class="form-label">Custom Footer Tags</label>
                                    <textarea class="form-control font-monospace" id="custom_footer" name="custom_footer" rows="3"><?= htmlspecialchars((string) ($seoMeta['custom_footer'] ?? '')) ?></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Changes' : 'Create Page' ?></button>
                            <a class="btn btn-secondary" href="<?= $base ?>/dashboard/pages">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </div>
</div>

<!-- Media Picker Modal -->
<div class="modal fade" id="mediaPickerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Media Library &mdash; Upload or Insert into Brochure</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="border rounded p-3 mb-3 bg-light">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Upload New Image(s)</label>
                            <input type="file" class="form-control form-control-sm" id="modalMediaFiles" accept="image/jpeg,image/png,image/gif,image/webp" multiple>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold mb-1">Title (optional)</label>
                            <input type="text" class="form-control form-control-sm" id="modalMediaTitle" placeholder="Nama Halaman Hero">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold mb-1">Alt Text</label>
                            <input type="text" class="form-control form-control-sm" id="modalMediaAlt" placeholder="Nama Halaman Exterior">
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-sm btn-primary w-100" id="modalMediaUploadBtn">Upload</button>
                        </div>
                    </div>
                    <div id="modalMediaFeedback" class="small mt-2"></div>
                </div>
                <div class="row g-3" id="modalMediaGrid">
                    <div class="col-12 text-center text-muted py-4">Loading images...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>
<script nonce="<?= $nonce ?>">
(function() {
    var base = <?= json_encode($base) ?>;
    var csrf = <?= json_encode(\App\Core\CsrfProtection::getToken()) ?>;
    var modalEl = document.getElementById('mediaPickerModal');
    var grid = document.getElementById('modalMediaGrid');
    var textarea = document.getElementById('html_content');
    var feedback = document.getElementById('modalMediaFeedback');
    var bsModal = null;

    // Emmet-lite tag expansion (block & inline semantic HTML5 tags) & auto-indent
    var voidTags = {img:1, br:1, hr:1, input:1, meta:1, link:1, source:1, track:1, wbr:1};
    var inlineTags = {span:1, a:1, strong:1, em:1, b:1, i:1, u:1, s:1, small:1, sub:1, sup:1, cite:1, q:1, abbr:1, code:1, kbd:1, mark:1, time:1, var:1, samp:1, dfn:1, data:1, label:1, button:1, dt:1, dd:1, li:1, th:1, td:1, figcaption:1, summary:1, option:1};
    var htmlTags = /^(section|div|header|footer|main|article|aside|nav|h[1-6]|p|span|a|ul|ol|li|dl|dt|dd|table|thead|tbody|tfoot|tr|th|td|caption|colgroup|col|button|form|fieldset|legend|input|label|select|optgroup|option|textarea|output|progress|meter|img|figure|figcaption|picture|video|audio|source|track|iframe|canvas|svg|blockquote|pre|code|cite|q|abbr|address|details|summary|dialog|time|mark|kbd|samp|var|dfn|data|sub|sup|b|i|u|s|style|script|strong|em|small|br|hr|wbr)$/i;

    function emmetExpand(token) {
        var m = token.match(/^([a-zA-Z][a-zA-Z0-9]*)?(#[a-zA-Z0-9_-]+)?((?:\.[a-zA-Z0-9_-]+)*)$/);
        if (!m || (!m[1] && !m[2] && !m[3])) return null;
        var tag = m[1] ? m[1].toLowerCase() : 'div';
        if (!htmlTags.test(tag)) return null;
        var attrs = '';
        if (m[2]) attrs += ' id="' + m[2].slice(1) + '"';
        if (m[3]) attrs += ' class="' + m[3].slice(1).split('.').join(' ') + '"';
        if (tag === 'img') return { text: '<img src="" alt=""' + attrs + ' class="img-fluid" loading="lazy">', offset: 10 };
        if (tag === 'a') return { text: '<a href=""' + attrs + '></a>', offset: 9 };
        if (tag === 'time') return { text: '<time datetime=""' + attrs + '></time>', offset: 16 };
        if (tag === 'abbr') return { text: '<abbr title=""' + attrs + '></abbr>', offset: 13 };
        if (voidTags[tag]) return { text: '<' + tag + attrs + '>', offset: tag.length + attrs.length + 2 };
        if (inlineTags[tag]) {
            var inlineOpen = '<' + tag + attrs + '>';
            return { text: inlineOpen + '</' + tag + '>', offset: inlineOpen.length };
        }
        var open = '<' + tag + attrs + '>\n    ';
        var close = '\n</' + tag + '>';
        return { text: open + close, offset: open.length };
    }

    textarea.addEventListener('keydown', function(e) {
        var start = textarea.selectionStart;
        var end = textarea.selectionEnd;
        var val = textarea.value;

        if (e.key === 'Tab' && start === end) {
            e.preventDefault();
            var before = val.substring(0, start);
            var lineStart = before.lastIndexOf('\n') + 1;
            var lineBefore = before.substring(lineStart);
            var wordMatch = lineBefore.match(/(^|\s|>)((?:[a-zA-Z][a-zA-Z0-9]*)?(?:#[a-zA-Z0-9_-]+|\.[a-zA-Z0-9_-]+)+|[a-zA-Z][a-zA-Z0-9]*)$/);
            var indent = (lineBefore.match(/^\s*/) || [''])[0];

            if (wordMatch) {
                var token = wordMatch[2];
                var expanded = emmetExpand(token);
                if (expanded) {
                    var replaceFrom = start - token.length;
                    var indentedText = expanded.text.replace(/\n/g, '\n' + indent);
                    textarea.value = val.substring(0, replaceFrom) + indentedText + val.substring(end);
                    var cursor = replaceFrom + expanded.offset;
                    textarea.selectionStart = textarea.selectionEnd = cursor;
                    return;
                }
            }
            textarea.value = before + '    ' + val.substring(end);
            textarea.selectionStart = textarea.selectionEnd = start + 4;
        } else if (e.key === 'Enter' && start === end) {
            var prevChar = val.charAt(start - 1);
            var nextChar = val.charAt(start);
            if (prevChar === '>' && nextChar === '<') {
                e.preventDefault();
                var lineStartEnter = val.lastIndexOf('\n', start - 1) + 1;
                var curIndent = (val.substring(lineStartEnter, start).match(/^\s*/) || [''])[0];
                var insert = '\n' + curIndent + '    \n' + curIndent;
                textarea.value = val.substring(0, start) + insert + val.substring(end);
                textarea.selectionStart = textarea.selectionEnd = start + curIndent.length + 5;
            }
        }
    });

    function insertAtCursor(snippet) {
        var start = textarea.selectionStart || 0;
        var end = textarea.selectionEnd || 0;
        var val = textarea.value;
        textarea.value = val.substring(0, start) + snippet + val.substring(end);
        textarea.focus();
        textarea.selectionStart = textarea.selectionEnd = start + snippet.length;
        if (bsModal) bsModal.hide();
    }

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function(m) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m];
        });
    }

    function renderGrid(items) {
        if (!items || !items.length) {
            grid.innerHTML = '<div class="col-12 text-center text-muted py-4">No images yet. Upload your first brochure image above.</div>';
            return;
        }
        grid.innerHTML = items.map(function(item) {
            var imgTag = '<img src="' + escapeHtml(item.file_path) + '" alt="' + escapeHtml(item.alt_text) + '" class="img-fluid" loading="lazy">';
            return '<div class="col-6 col-md-3">' +
                '<div class="card h-100">' +
                    '<div class="ratio ratio-16x9 bg-light border-bottom overflow-hidden">' +
                        '<img src="' + escapeHtml(item.url) + '" class="object-fit-cover w-100 h-100">' +
                    '</div>' +
                    '<div class="card-body p-2 d-flex flex-column">' +
                        '<div class="small fw-semibold text-truncate mb-2">' + escapeHtml(item.title) + '</div>' +
                        '<div class="d-grid gap-1 mt-auto">' +
                            '<button type="button" class="btn btn-sm btn-primary insert-tag-btn" data-snippet="' + escapeHtml(imgTag) + '">Insert &lt;img&gt;</button>' +
                            '<button type="button" class="btn btn-sm btn-outline-secondary insert-url-btn" data-url="' + escapeHtml(item.file_path) + '">Insert URL</button>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>';
        }).join('');

        grid.querySelectorAll('.insert-tag-btn').forEach(function(b) {
            b.addEventListener('click', function() { insertAtCursor(b.getAttribute('data-snippet')); });
        });
        grid.querySelectorAll('.insert-url-btn').forEach(function(b) {
            b.addEventListener('click', function() { insertAtCursor(b.getAttribute('data-url')); });
        });
    }

    function loadMedia() {
        fetch(base + '/dashboard/media/list', { headers: { 'Accept': 'application/json' } })
            .then(function(r) { return r.json(); })
            .then(function(res) { if (res.ok) renderGrid(res.items); });
    }

    document.getElementById('openMediaPickerBtn').addEventListener('click', function() {
        if (!bsModal && typeof bootstrap !== 'undefined') {
            bsModal = new bootstrap.Modal(modalEl);
        }
        if (bsModal) bsModal.show();
        loadMedia();
    });

    document.getElementById('modalMediaUploadBtn').addEventListener('click', function() {
        var fileInput = document.getElementById('modalMediaFiles');
        if (!fileInput.files || !fileInput.files.length) {
            feedback.innerHTML = '<span class="text-danger">Please select at least one image.</span>';
            return;
        }
        var fd = new FormData();
        fd.append('csrf', csrf);
        fd.append('ajax', '1');
        fd.append('title', document.getElementById('modalMediaTitle').value);
        fd.append('alt_text', document.getElementById('modalMediaAlt').value);
        for (var i = 0; i < fileInput.files.length; i++) {
            fd.append('images[]', fileInput.files[i]);
        }
        feedback.innerHTML = '<span class="text-muted">Uploading &amp; converting to WebP...</span>';
        fetch(base + '/dashboard/media/upload', {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body: fd
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.ok) {
                feedback.innerHTML = '<span class="text-success">Uploaded! Click Insert below.</span>';
                fileInput.value = '';
                document.getElementById('modalMediaTitle').value = '';
                document.getElementById('modalMediaAlt').value = '';
                loadMedia();
            } else {
                feedback.innerHTML = '<span class="text-danger">' + escapeHtml(res.error || 'Upload failed') + '</span>';
            }
        })
        .catch(function() {
            feedback.innerHTML = '<span class="text-danger">Network error during upload.</span>';
        });
    });
})();
</script>