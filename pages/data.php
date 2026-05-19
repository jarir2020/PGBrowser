<?php
$db     = currentDb();
$schema = currentSchema();
$table  = $_GET['table'] ?? '';

if (!$table) { echo '<div class="p-6 text-red-500">No table specified.</div>'; return; }

$page    = max(1, (int)($_GET['p'] ?? 1));
$sort    = $_GET['sort']   ?? '';
$dir     = strtoupper($_GET['dir'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';
$search  = $_GET['search'] ?? '';
$scol    = $_GET['scol']   ?? '';

try {
    $columns = DB::getColumns($db, $schema, $table);
    $pkCol   = DB::getPrimaryKey($db, $schema, $table);
    $data    = DB::getTableData($db, $schema, $table, $page, ROWS_PER_PAGE, $sort, $dir, $search, $scol);
    $rows    = $data['rows'];
    $total   = $data['total'];
    $pages   = (int)ceil($total / ROWS_PER_PAGE);
    $err     = null;
} catch (Exception $e) {
    $columns = $rows = [];
    $total   = $pages = 0;
    $pkCol   = null;
    $err     = $e->getMessage();
}

$colNames = array_column($columns, 'column_name');

function pgInputType(string $type): string {
    return match(true) {
        in_array($type, ['int2','int4','int8','integer','bigint','smallint','numeric','decimal','float4','float8','real','double precision','money']) => 'number',
        in_array($type, ['bool','boolean']) => 'checkbox',
        in_array($type, ['date']) => 'date',
        in_array($type, ['timestamp','timestamptz','timestamp without time zone','timestamp with time zone']) => 'datetime-local',
        in_array($type, ['json','jsonb','text','xml']) => 'textarea',
        default => 'text',
    };
}

function pgFpickr(string $type): string {
    return match(true) {
        in_array($type, ['date']) => 'date',
        in_array($type, ['timestamp','timestamptz','timestamp without time zone','timestamp with time zone']) => 'datetime',
        default => '',
    };
}

$dataUrl = url('data', ['db' => $db, 'schema' => $schema, 'table' => $table]);
?>
<div class="p-6 max-w-full mx-auto space-y-4">
    <!-- Breadcrumb + header -->
    <nav class="text-xs text-gray-400 flex items-center gap-1.5">
        <a href="<?= url('tables', ['db' => $db, 'schema' => $schema]) ?>" class="hover:text-blue-600"><?= h($db) ?> / <?= h($schema) ?></a>
        <span>/</span>
        <span class="text-gray-700 font-medium"><?= h($table) ?></span>
    </nav>

    <div class="flex flex-wrap items-center gap-3 justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-800"><?= h($table) ?></h1>
            <p class="text-xs text-gray-400 mt-0.5"><?= number_format($total) ?> rows total</p>
        </div>
        <div class="flex gap-2">
            <a href="<?= url('structure', ['db' => $db, 'schema' => $schema, 'table' => $table]) ?>"
               class="text-sm text-gray-600 border border-gray-300 hover:bg-gray-50 px-3 py-1.5 rounded-xl transition-colors">Structure</a>
            <!-- Export dropdown -->
            <div class="relative">
                <button onclick="document.getElementById('exportMenu').classList.toggle('hidden')"
                        id="exportBtn"
                        class="text-sm text-green-700 border border-green-300 hover:bg-green-50 px-3 py-1.5 rounded-xl transition-colors flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    Export
                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/>
                    </svg>
                </button>
                <div id="exportMenu" class="hidden absolute right-0 mt-1.5 w-36 bg-white border border-gray-200 rounded-xl shadow-lg z-30 overflow-hidden">
                    <?php
                    $expBase = 'index.php?export=1&db='.urlencode($db).'&schema='.urlencode($schema).'&table='.urlencode($table);
                    $formats = [
                        ['csv',  'CSV',  'text-green-700',  '📄'],
                        ['xlsx', 'XLSX', 'text-emerald-700','📊'],
                        ['pdf',  'PDF',  'text-red-600',    '📑'],
                        ['sql',  'SQL',  'text-orange-600', '🗄️'],
                        ['json', 'JSON', 'text-blue-600',   '{ }'],
                    ];
                    foreach ($formats as [$fmt, $label, $cls, $icon]):
                    ?>
                    <a href="<?= $expBase ?>&format=<?= $fmt ?>"
                       class="flex items-center gap-2.5 px-4 py-2.5 text-sm <?= $cls ?> hover:bg-gray-50 transition-colors font-medium">
                        <span class="text-base leading-none"><?= $icon ?></span>
                        <?= $label ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if ($pkCol): ?>
            <button onclick="openModal('insertModal')"
                    class="text-sm bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-xl transition-colors">+ Insert Row</button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($flash): ?>
    <div class="px-4 py-3 rounded-xl text-sm <?= $flash['type']==='error' ? 'bg-red-100 border border-red-300 text-red-700' : 'bg-green-100 border border-green-300 text-green-700' ?>">
        <?= h($flash['msg']) ?>
    </div>
    <?php endif; ?>

    <?php if ($err): ?>
    <div class="bg-red-50 border border-red-300 text-red-700 px-4 py-3 rounded-xl text-sm"><?= h($err) ?></div>
    <?php else: ?>

    <!-- Search (HTMX for live search) -->
    <form id="searchForm" method="GET" action="<?= $dataUrl ?>"
          hx-get="<?= $dataUrl ?>" hx-target="#dataTable" hx-select="#dataTable"
          hx-push-url="true" hx-trigger="submit"
          class="flex gap-2 items-center flex-wrap">
        <select id="scolSelect" name="scol"
                class="border border-gray-300 rounded-xl px-3 py-1.5 text-sm focus:outline-none focus:border-blue-500">
            <option value="">— column —</option>
            <?php foreach ($colNames as $cn): ?>
            <option value="<?= h($cn) ?>" <?= $scol===$cn?'selected':'' ?>><?= h($cn) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="search" value="<?= h($search) ?>" placeholder="Search..."
               class="border border-gray-300 rounded-xl px-3 py-1.5 text-sm focus:outline-none focus:border-blue-500 w-48">
        <button type="submit" class="bg-gray-700 hover:bg-gray-800 text-white text-sm px-3 py-1.5 rounded-xl">Search</button>
        <?php if ($search): ?>
        <a href="<?= $dataUrl ?>" class="text-gray-500 hover:text-gray-700 text-sm px-2 py-1.5">Clear</a>
        <?php endif; ?>
    </form>

    <!-- Table + Pagination wrapped for HTMX swap target -->
    <div id="dataTable">
    <!-- Table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-auto">
        <table class="text-xs min-w-full">
            <thead>
                <tr class="bg-gray-50 text-left text-gray-500 uppercase tracking-wide sticky top-0">
                    <?php if ($pkCol): ?><th class="px-3 py-2.5 w-20">Actions</th><?php endif; ?>
                    <?php foreach ($colNames as $cn):
                        $nextDir = ($sort === $cn && $dir === 'ASC') ? 'DESC' : 'ASC';
                        $sortUrl = url('data', ['db'=>$db,'schema'=>$schema,'table'=>$table,'sort'=>$cn,'dir'=>$nextDir] + ($search ? ['scol'=>$scol,'search'=>$search] : []));
                    ?>
                    <th class="px-3 py-2.5 whitespace-nowrap">
                        <a href="<?= $sortUrl ?>" class="flex items-center gap-1 hover:text-gray-700 group">
                            <?= h($cn) ?>
                            <?php if ($sort === $cn): ?>
                            <svg class="w-3 h-3 text-blue-500" fill="currentColor" viewBox="0 0 20 20">
                                <path d="<?= $dir==='ASC' ? 'M5 15l5-5 5 5' : 'M15 5l-5 5-5-5' ?>"/>
                            </svg>
                            <?php endif; ?>
                        </a>
                    </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($rows)): ?>
                <tr><td colspan="<?= count($colNames) + ($pkCol?1:0) ?>" class="px-5 py-8 text-center text-gray-400">No rows found</td></tr>
                <?php else: foreach ($rows as $row): ?>
                <tr class="hover:bg-blue-50/40 transition-colors">
                    <?php if ($pkCol): ?>
                    <td class="px-3 py-2 whitespace-nowrap space-x-1">
                        <button onclick='openEditModal(<?= json_encode($row, JSON_HEX_QUOT | JSON_HEX_TAG) ?>)'
                                class="text-blue-600 hover:text-blue-800 text-xs font-medium">Edit</button>
                        <form method="POST" action="index.php" class="inline"
                              onsubmit="return confirm('Delete this row?')">
                            <input type="hidden" name="action" value="delete_row">
                            <input type="hidden" name="db"     value="<?= h($db) ?>">
                            <input type="hidden" name="schema" value="<?= h($schema) ?>">
                            <input type="hidden" name="table"  value="<?= h($table) ?>">
                            <input type="hidden" name="pk_col" value="<?= h($pkCol) ?>">
                            <input type="hidden" name="pk_val" value="<?= h($row[$pkCol] ?? '') ?>">
                            <button type="submit" class="text-red-500 hover:text-red-700 text-xs font-medium">Del</button>
                        </form>
                    </td>
                    <?php endif; ?>
                    <?php foreach ($colNames as $cn): $v = $row[$cn] ?? null; ?>
                    <td class="px-3 py-2 font-mono max-w-xs">
                        <?php if ($v === null): ?>
                        <span class="text-gray-300 italic">NULL</span>
                        <?php elseif (strlen((string)$v) > 80): ?>
                        <span data-tippy-content="<?= h($v) ?>" data-tippy-theme="pgb" class="cursor-help"><?= h(mb_substr((string)$v, 0, 80)) ?>…</span>
                        <?php else: ?>
                        <?= h((string)$v) ?>
                        <?php endif; ?>
                    </td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($pages > 1): ?>
    <div class="flex items-center justify-between text-sm text-gray-500 mt-3">
        <span>Page <?= $page ?> of <?= $pages ?> (<?= number_format($total) ?> rows)</span>
        <div class="flex gap-1">
            <?php
            $baseUrl = url('data', ['db'=>$db,'schema'=>$schema,'table'=>$table] + ($sort?['sort'=>$sort,'dir'=>$dir]:[]) + ($search?['scol'=>$scol,'search'=>$search]:[])) . '&p=';
            $pageRange = range(max(1,$page-2), min($pages,$page+2));
            ?>
            <?php if ($page > 1): ?>
            <a href="<?= $baseUrl ?>1" class="px-3 py-1 rounded-lg border border-gray-300 hover:bg-gray-50">«</a>
            <a href="<?= $baseUrl ?><?= $page-1 ?>" class="px-3 py-1 rounded-lg border border-gray-300 hover:bg-gray-50">‹</a>
            <?php endif; ?>
            <?php foreach ($pageRange as $pn): ?>
            <a href="<?= $baseUrl ?><?= $pn ?>"
               class="px-3 py-1 rounded-lg border <?= $pn===$page ? 'bg-blue-600 text-white border-blue-600' : 'border-gray-300 hover:bg-gray-50' ?>">
                <?= $pn ?>
            </a>
            <?php endforeach; ?>
            <?php if ($page < $pages): ?>
            <a href="<?= $baseUrl ?><?= $page+1 ?>" class="px-3 py-1 rounded-lg border border-gray-300 hover:bg-gray-50">›</a>
            <a href="<?= $baseUrl ?><?= $pages ?>" class="px-3 py-1 rounded-lg border border-gray-300 hover:bg-gray-50">»</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
    </div><!-- /#dataTable -->

    <?php endif; ?>
</div>

<script>
function openModal(id)  { const m = document.getElementById(id); m.classList.remove('hidden'); m.classList.add('flex'); }
function closeModal(id) { const m = document.getElementById(id); m.classList.add('hidden'); m.classList.remove('flex'); }

// Close export menu on outside click
document.addEventListener('click', function(e) {
    const btn  = document.getElementById('exportBtn');
    const menu = document.getElementById('exportMenu');
    if (menu && btn && !btn.contains(e.target) && !menu.contains(e.target)) {
        menu.classList.add('hidden');
    }
});

function initTippy() {
    if (typeof tippy !== 'undefined') {
        tippy('[data-tippy-content]', { theme: 'pgb', placement: 'top', arrow: true });
    }
}

function initFlatpickr(scope) {
    if (typeof flatpickr === 'undefined') return;
    document.querySelectorAll(scope + ' [data-fpickr]').forEach(el => {
        if (el._flatpickr) return;
        const opts = el.dataset.fpickr === 'datetime'
            ? { enableTime: true, dateFormat: 'Y-m-d H:i:S', allowInput: true }
            : { allowInput: true };
        flatpickr(el, opts);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initTippy();
    // Tom Select on column filter
    const scolEl = document.getElementById('scolSelect');
    if (scolEl && typeof TomSelect !== 'undefined') {
        new TomSelect(scolEl, { maxOptions: 500, create: false });
    }
    // Click-outside for modals
    ['insertModal','editModal'].forEach(id => {
        document.getElementById(id)?.addEventListener('click', function(e) {
            if (e.target === this) closeModal(id);
        });
    });
    // Insert modal flatpickr on open
    document.querySelector('[onclick*="insertModal"]')?.addEventListener('click', () => {
        setTimeout(() => initFlatpickr('#insertModal'), 50);
    });
});

// Re-init Tippy after HTMX swap
document.addEventListener('htmx:afterSwap', initTippy);
</script>

<!-- Insert Modal -->
<?php if ($pkCol && $columns): ?>
<div id="insertModal" class="modal-backdrop hidden fixed inset-0 bg-black/50 items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg max-h-[90vh] flex flex-col">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <h2 class="font-bold text-gray-800">Insert Row — <?= h($table) ?></h2>
            <button onclick="closeModal('insertModal')" class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
        </div>
        <div class="overflow-y-auto flex-1 p-6">
            <form id="insertForm" method="POST" action="index.php" class="space-y-3">
                <input type="hidden" name="action" value="insert_row">
                <input type="hidden" name="db"     value="<?= h($db) ?>">
                <input type="hidden" name="schema" value="<?= h($schema) ?>">
                <input type="hidden" name="table"  value="<?= h($table) ?>">
                <?php foreach ($columns as $col):
                    $isSerial = str_contains((string)($col['column_default']??''), 'nextval');
                    if ($isSerial) continue;
                    $itype  = pgInputType($col['udt_name']);
                    $fpickr = pgFpickr($col['udt_name']);
                ?>
                <div>
                    <label class="block text-xs text-gray-500 mb-0.5">
                        <?= h($col['column_name']) ?>
                        <span class="text-gray-300 ml-1"><?= h($col['udt_name']) ?></span>
                        <?php if ($col['is_nullable']==='NO'): ?>
                        <span class="text-red-400 ml-1">*</span>
                        <?php endif; ?>
                    </label>
                    <input type="hidden" name="columns[]" value="<?= h($col['column_name']) ?>">
                    <?php if ($itype === 'textarea'): ?>
                    <textarea name="values[]" rows="2"
                              class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-sm font-mono focus:outline-none focus:border-blue-500"></textarea>
                    <?php elseif ($itype === 'checkbox'): ?>
                    <select name="values[]" class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:border-blue-500">
                        <option value="">NULL</option>
                        <option value="true">true</option>
                        <option value="false">false</option>
                    </select>
                    <?php else: ?>
                    <input type="<?= $itype === 'date' || $itype === 'datetime-local' ? 'text' : $itype ?>"
                           name="values[]" step="any"
                           <?= $fpickr ? 'data-fpickr="'.$fpickr.'"' : '' ?>
                           class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:border-blue-500">
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                <div class="flex gap-2 justify-end pt-2 border-t border-gray-100">
                    <button type="button" onclick="closeModal('insertModal')"
                            class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-xl">Cancel</button>
                    <button type="submit"
                            class="px-4 py-2 text-sm bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-medium">Insert</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal-backdrop hidden fixed inset-0 bg-black/50 items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg max-h-[90vh] flex flex-col">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <h2 class="font-bold text-gray-800">Edit Row</h2>
            <button onclick="closeModal('editModal')" class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
        </div>
        <div class="overflow-y-auto flex-1 p-6">
            <form id="editForm" method="POST" action="index.php" class="space-y-3">
                <input type="hidden" name="action"  value="update_row">
                <input type="hidden" name="db"      value="<?= h($db) ?>">
                <input type="hidden" name="schema"  value="<?= h($schema) ?>">
                <input type="hidden" name="table"   value="<?= h($table) ?>">
                <input type="hidden" name="pk_col"  value="<?= h($pkCol) ?>">
                <input type="hidden" name="pk_val"  id="editPkVal">
                <?php foreach ($columns as $col):
                    if ($col['column_name'] === $pkCol) continue;
                    $itype  = pgInputType($col['udt_name']);
                    $fpickr = pgFpickr($col['udt_name']);
                ?>
                <div>
                    <label class="block text-xs text-gray-500 mb-0.5">
                        <?= h($col['column_name']) ?>
                        <span class="text-gray-300 ml-1"><?= h($col['udt_name']) ?></span>
                    </label>
                    <input type="hidden" name="columns[]" value="<?= h($col['column_name']) ?>">
                    <?php if ($itype === 'textarea'): ?>
                    <textarea name="values[]" rows="2" id="editField_<?= h($col['column_name']) ?>"
                              class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-sm font-mono focus:outline-none focus:border-blue-500"></textarea>
                    <?php elseif ($itype === 'checkbox'): ?>
                    <select name="values[]" id="editField_<?= h($col['column_name']) ?>"
                            class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:border-blue-500">
                        <option value="">NULL</option>
                        <option value="true">true</option>
                        <option value="false">false</option>
                    </select>
                    <?php else: ?>
                    <input type="<?= $itype === 'date' || $itype === 'datetime-local' ? 'text' : $itype ?>"
                           name="values[]" step="any" id="editField_<?= h($col['column_name']) ?>"
                           <?= $fpickr ? 'data-fpickr="'.$fpickr.'"' : '' ?>
                           class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:border-blue-500">
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                <div class="flex gap-2 justify-end pt-2 border-t border-gray-100">
                    <button type="button" onclick="closeModal('editModal')"
                            class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-xl">Cancel</button>
                    <button type="submit"
                            class="px-4 py-2 text-sm bg-green-600 hover:bg-green-700 text-white rounded-xl font-medium">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const pkCol = <?= json_encode($pkCol) ?>;

function openEditModal(row) {
    document.getElementById('editPkVal').value = row[pkCol] ?? '';
    <?php foreach ($columns as $col):
        if ($col['column_name'] === $pkCol) continue; ?>
    (function() {
        const el = document.getElementById('editField_<?= addslashes($col['column_name']) ?>');
        if (!el) return;
        const v = row[<?= json_encode($col['column_name']) ?>];
        const val = v === null ? '' : String(v);
        if (el._flatpickr) el._flatpickr.setDate(val, true);
        else el.value = val;
    })();
    <?php endforeach; ?>
    openModal('editModal');
    setTimeout(() => initFlatpickr('#editModal'), 50);
}
</script>
<?php endif; ?>
