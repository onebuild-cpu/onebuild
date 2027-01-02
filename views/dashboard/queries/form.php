<?php
$base = $GLOBALS['base'] ?? '';
$nonce = $GLOBALS['csp_nonce'] ?? '';
$isEdit = !empty($query);
$action = $isEdit ? $base . '/dashboard/queries/' . (int) $query['id'] . '/update' : $base . '/dashboard/queries/store';
$config = $isEdit ? (json_decode($query['config_json'] ?? '{}', true) ?: []) : [
    'table'     => 'articles',
    'joins'     => [],
    'distinct'  => false,
    'select'    => ['title', 'slug', 'excerpt', 'thumbnail', 'created_at'],
    'filters'   => [['column' => 'status', 'operator' => '=', 'value' => 'published']],
    'order_by'  => 'created_at',
    'order_dir' => 'DESC',
    'limit'     => 6,
];
$maxJoins = (int) ($maxJoins ?? 15);
$relationHints = $relationHints ?? [];
$defaultTemplate = $isEdit
    ? (string) $query['template_html']
    : "<div class=\"card h-100 mb-3\">\n  <div class=\"card-body\">\n    <h3 class=\"h6\"><a href=\"/artikel/{{slug}}\">{{title}}</a></h3>\n    <p class=\"small text-muted mb-0\">{{excerpt}}</p>\n  </div>\n</div>";
?>
<?php require_once __DIR__ . '/../../layouts/header.php'; ?>
<?php require_once __DIR__ . '/../../layouts/navbar.php'; ?>
<link rel="stylesheet" href="<?= $base ?>/assets/css/dashboard.css" nonce="<?= $nonce ?>">

<div class="container-fluid">
    <div class="row">
        <?php require_once __DIR__ . '/../_sidebar.php'; ?>
        <section class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><?= htmlspecialchars($pageTitle ?? 'Query Builder') ?></h1>
                <a href="<?= $base ?>/dashboard/queries" class="btn btn-outline-secondary btn-sm">Kembali</a>
            </div>

            <form action="<?= $action ?>" method="post" id="queryBuilderForm">
                <?= \App\Core\CsrfProtection::getHiddenInput() ?>
                <div class="row g-3">
                    <div class="col-lg-7">
                        <div class="card p-3 mb-3">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Nama Query</label>
                                    <input type="text" name="name" class="form-control form-control-sm" required value="<?= htmlspecialchars($query['name'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Slug Shortcode</label>
                                    <input type="text" name="slug" class="form-control form-control-sm" required placeholder="latest_articles" value="<?= htmlspecialchars($query['slug'] ?? '') ?>">
                                </div>
                            </div>

                            <hr class="my-3">

                            <div class="row g-2">
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Tabel Sumber (t0)</label>
                                    <select id="qbTable" class="form-select form-select-sm"></select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Order By</label>
                                    <select id="qbOrderBy" class="form-select form-select-sm"></select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold">Arah</label>
                                    <select id="qbOrderDir" class="form-select form-select-sm">
                                        <option value="DESC">DESC</option>
                                        <option value="ASC">ASC</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Limit</label>
                                    <input type="number" id="qbLimit" class="form-control form-control-sm" min="1" max="50" value="6">
                                </div>
                            </div>

                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="qbDistinct">
                                <label class="form-check-label small" for="qbDistinct">DISTINCT (hindari duplikasi baris pada JOIN 1-to-many)</label>
                            </div>

                            <div class="mt-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label small fw-semibold mb-0">Relasi / JOIN (maks <?= $maxJoins ?> tabel)</label>
                                    <button type="button" class="btn btn-outline-primary btn-sm py-0" id="qbAddJoin">+ JOIN</button>
                                </div>
                                <div id="qbJoins" class="d-flex flex-column gap-2"></div>
                            </div>

                            <div class="mt-3">
                                <label class="form-label small fw-semibold d-block">Kolom SELECT</label>
                                <div id="qbColumns" class="d-flex flex-wrap gap-2"></div>
                            </div>

                            <div class="mt-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label small fw-semibold mb-0">Filter WHERE</label>
                                    <button type="button" class="btn btn-outline-primary btn-sm py-0" id="qbAddFilter">+ Filter</button>
                                </div>
                                <div id="qbFilters" class="d-flex flex-column gap-2"></div>
                            </div>

                            <input type="hidden" name="config_json" id="configJsonInput">
                        </div>

                        <div class="card p-3 mb-4">
                            <label class="form-label small fw-semibold">Template HTML per Item <span class="text-muted fw-normal">(gunakan <code>{{kolom}}</code> atau <code>{{t0__kolom}}</code> / <code>{{j1__kolom}}</code> saat JOIN)</span></label>
                            <textarea name="template_html" rows="6" class="form-control form-control-sm font-monospace" required><?= htmlspecialchars($defaultTemplate) ?></textarea>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="is_active" id="isActive" value="1" <?= (!$isEdit || !empty($query['is_active'])) ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="isActive">Aktifkan shortcode</label>
                            </div>
                            <div class="mt-3 d-flex gap-2">
                                <button type="submit" class="btn btn-primary btn-sm">Simpan Query</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnPreview">Test Preview</button>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="card p-3">
                            <h2 class="h6 mb-2">Live Preview SQL &amp; Data</h2>
                            <pre id="previewSql" class="bg-light p-2 rounded small text-break mb-2">Klik "Test Preview" untuk melihat query.</pre>
                            <div id="previewResult" class="small text-muted">Belum ada preview.</div>
                        </div>
                    </div>
                </div>
            </form>
        </section>
    </div>
</div>

<script nonce="<?= $nonce ?>">
(function () {
    const schema = <?= json_encode($schema, JSON_UNESCAPED_UNICODE) ?>;
    const hints = <?= json_encode($relationHints, JSON_UNESCAPED_UNICODE) ?>;
    const maxJoins = <?= $maxJoins ?>;
    const initial = <?= json_encode($config, JSON_UNESCAPED_UNICODE) ?>;
    const csrfToken = <?= json_encode(\App\Core\CsrfProtection::getToken(), JSON_UNESCAPED_UNICODE) ?>;

    const elTable = document.getElementById('qbTable');
    const elOrderBy = document.getElementById('qbOrderBy');
    const elOrderDir = document.getElementById('qbOrderDir');
    const elLimit = document.getElementById('qbLimit');
    const elDistinct = document.getElementById('qbDistinct');
    const elJoins = document.getElementById('qbJoins');
    const elCols = document.getElementById('qbColumns');
    const elFilters = document.getElementById('qbFilters');
    const elConfigInput = document.getElementById('configJsonInput');

    Object.keys(schema).forEach(tbl => {
        const opt = document.createElement('option');
        opt.value = tbl;
        opt.textContent = tbl;
        elTable.appendChild(opt);
    });

    function getAliasTableMap() {
        const map = { t0: elTable.value };
        Array.from(elJoins.querySelectorAll('.qb-join-row')).forEach(row => {
            const alias = row.querySelector('.qb-j-alias').value.trim().toLowerCase();
            const tbl = row.querySelector('.qb-j-table').value;
            if (alias && tbl) map[alias] = tbl;
        });
        return map;
    }

    function getSelectableFields() {
        const map = getAliasTableMap();
        const hasJoins = Object.keys(map).length > 1;
        const fields = [];
        Object.entries(map).forEach(([alias, tbl]) => {
            const cols = (schema[tbl] && schema[tbl].columns) || [];
            cols.forEach(col => {
                const expr = hasJoins ? `${alias}__${col}` : col;
                const label = hasJoins ? `${alias}.${col} (${tbl})` : col;
                fields.push({ expr, label, alias, col, tbl });
            });
        });
        return fields;
    }

    function refreshSelectors(presetSelect, presetOrder, presetFilters) {
        const fields = getSelectableFields();
        const checkedSet = new Set(Array.isArray(presetSelect) ? presetSelect : fields.map(f => f.expr));

        elCols.innerHTML = '';
        fields.forEach(f => {
            const id = 'col_' + f.expr.replace(/[^a-zA-Z0-9_]/g, '_');
            const isChecked = checkedSet.has(f.expr) || checkedSet.has(f.col);
            const wrap = document.createElement('div');
            wrap.className = 'form-check form-check-inline m-0';
            wrap.innerHTML = `<input class="form-check-input qb-col" type="checkbox" value="${f.expr}" id="${id}" ${isChecked ? 'checked' : ''}><label class="form-check-label small" for="${id}">${f.label}</label>`;
            elCols.appendChild(wrap);
        });

        const prevOrder = presetOrder || elOrderBy.value;
        elOrderBy.innerHTML = '';
        fields.forEach(f => {
            const meta = schema[f.tbl] || { order: [] };
            if (!meta.order.includes(f.col)) return;
            const opt = document.createElement('option');
            opt.value = f.expr;
            opt.textContent = f.label;
            elOrderBy.appendChild(opt);
        });
        if (prevOrder) elOrderBy.value = prevOrder;

        const existingFilters = presetFilters || Array.from(elFilters.querySelectorAll('.qb-filter-row')).map(r => ({
            column: r.querySelector('.qb-f-col').value,
            operator: r.querySelector('.qb-f-op').value,
            value: r.querySelector('.qb-f-val').value
        }));
        elFilters.innerHTML = '';
        existingFilters.forEach(f => addFilterRow(f, fields));
    }

    function addJoinRow(j) {
        const currentCount = elJoins.querySelectorAll('.qb-join-row').length;
        if (currentCount >= maxJoins) return;

        const idx = currentCount + 1;
        const baseTbl = elTable.value;
        const hint = hints.find(h => h.from_table === baseTbl) || null;
        const defaultTable = (j && j.table) || (hint ? hint.to_table : Object.keys(schema)[0]);
        const defaultAlias = (j && j.alias) || ('j' + idx);
        const defaultType = (j && j.type) || 'LEFT';
        const defaultLeftAlias = (j && j.left_alias) || 't0';
        const defaultLeftCol = (j && j.left_col) || (hint ? hint.from_col : 'id');
        const defaultRightCol = (j && j.right_col) || (hint ? hint.to_col : 'id');

        const tables = Object.keys(schema);
        const row = document.createElement('div');
        row.className = 'border rounded p-2 bg-light qb-join-row';
        row.innerHTML = `
            <div class="row g-1 align-items-center">
                <div class="col-auto">
                    <select class="form-select form-select-sm qb-j-type" style="width:85px">
                        <option value="LEFT" ${defaultType === 'LEFT' ? 'selected' : ''}>LEFT</option>
                        <option value="INNER" ${defaultType === 'INNER' ? 'selected' : ''}>INNER</option>
                    </select>
                </div>
                <div class="col-auto">
                    <input type="text" class="form-control form-control-sm qb-j-alias" style="width:72px" value="${defaultAlias}" placeholder="j1">
                </div>
                <div class="col">
                    <select class="form-select form-select-sm qb-j-table">
                        ${tables.map(t => `<option value="${t}" ${t === defaultTable ? 'selected' : ''}>${t}</option>`).join('')}
                    </select>
                </div>
                <div class="col-auto">
                    <input type="text" class="form-control form-control-sm qb-j-left-alias" style="width:65px" value="${defaultLeftAlias}" placeholder="t0">
                </div>
                <div class="col">
                    <input type="text" class="form-control form-control-sm qb-j-left-col" value="${defaultLeftCol}" placeholder="left_col">
                </div>
                <div class="col">
                    <input type="text" class="form-control form-control-sm qb-j-right-col" value="${defaultRightCol}" placeholder="right_col">
                </div>
                <div class="col-auto">
                    <button type="button" class="btn btn-outline-danger btn-sm py-0 qb-j-del">x</button>
                </div>
            </div>
        `;
        row.querySelectorAll('select, input').forEach(inp => {
            inp.addEventListener('change', () => refreshSelectors());
        });
        row.querySelector('.qb-j-del').addEventListener('click', () => {
            row.remove();
            refreshSelectors();
        });
        elJoins.appendChild(row);
        refreshSelectors();
    }

    function addFilterRow(f, fields) {
        const list = fields || getSelectableFields();
        const row = document.createElement('div');
        row.className = 'd-flex gap-1 align-items-center qb-filter-row';
        const colOpts = list.map(item => `<option value="${item.expr}" ${(f && (f.column === item.expr || f.column === item.col)) ? 'selected' : ''}>${item.label}</option>`).join('');
        const ops = ['=', '!=', '<', '<=', '>', '>=', 'LIKE'];
        const opOpts = ops.map(o => `<option value="${o}" ${(f && f.operator === o) ? 'selected' : ''}>${o}</option>`).join('');
        row.innerHTML = `
            <select class="form-select form-select-sm qb-f-col">${colOpts}</select>
            <select class="form-select form-select-sm qb-f-op" style="max-width:95px">${opOpts}</select>
            <input type="text" class="form-control form-control-sm qb-f-val" value="${(f && f.value !== undefined) ? String(f.value).replace(/"/g, '&quot;') : ''}" placeholder="value">
            <button type="button" class="btn btn-outline-danger btn-sm py-0 qb-f-del">x</button>
        `;
        row.querySelector('.qb-f-del').addEventListener('click', () => row.remove());
        elFilters.appendChild(row);
    }

    function buildConfig() {
        const select = Array.from(document.querySelectorAll('.qb-col:checked')).map(i => i.value);
        const joins = Array.from(elJoins.querySelectorAll('.qb-join-row')).map(r => ({
            type: r.querySelector('.qb-j-type').value,
            alias: r.querySelector('.qb-j-alias').value.trim().toLowerCase(),
            table: r.querySelector('.qb-j-table').value,
            left_alias: r.querySelector('.qb-j-left-alias').value.trim().toLowerCase(),
            left_col: r.querySelector('.qb-j-left-col').value.trim(),
            op: '=',
            right_col: r.querySelector('.qb-j-right-col').value.trim()
        }));
        const filters = Array.from(document.querySelectorAll('.qb-filter-row')).map(r => ({
            column: r.querySelector('.qb-f-col').value,
            operator: r.querySelector('.qb-f-op').value,
            value: r.querySelector('.qb-f-val').value
        }));
        return {
            table: elTable.value,
            distinct: elDistinct.checked,
            joins: joins,
            select: select.length ? select : ['*'],
            filters: filters,
            order_by: elOrderBy.value,
            order_dir: elOrderDir.value,
            limit: parseInt(elLimit.value || '6', 10)
        };
    }

    elTable.value = initial.table && schema[initial.table] ? initial.table : Object.keys(schema)[0];
    elDistinct.checked = !!initial.distinct;
    if (initial.order_dir) elOrderDir.value = initial.order_dir;
    if (initial.limit) elLimit.value = initial.limit;

    elJoins.innerHTML = '';
    if (Array.isArray(initial.joins)) {
        initial.joins.forEach(j => addJoinRow(j));
    }
    refreshSelectors(initial.select, initial.order_by, initial.filters);

    elTable.addEventListener('change', () => refreshSelectors(null, null, null));
    document.getElementById('qbAddJoin').addEventListener('click', () => addJoinRow(null));
    document.getElementById('qbAddFilter').addEventListener('click', () => addFilterRow(null));
    document.getElementById('queryBuilderForm').addEventListener('submit', () => {
        elConfigInput.value = JSON.stringify(buildConfig());
    });

    document.getElementById('btnPreview').addEventListener('click', async () => {
        const cfg = buildConfig();
        elConfigInput.value = JSON.stringify(cfg);
        const res = await fetch('<?= $base ?>/dashboard/queries/preview', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
            body: JSON.stringify({ config: cfg })
        });
        const data = await res.json();
        document.getElementById('previewSql').textContent = data.ok ? data.sql : ('ERROR: ' + data.error);
        document.getElementById('previewResult').innerHTML = data.ok
            ? `<div class="mb-1 fw-semibold">${data.count} baris ditemukan</div><pre class="bg-light p-2 rounded small mb-0" style="max-height:320px;overflow:auto;">${JSON.stringify(data.rows, null, 2)}</pre>`
            : `<span class="text-danger">${data.error}</span>`;
    });
})();
</script>
<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>
