<?php
$db     = currentDb();
$schema = currentSchema();
try {
    $allDbs  = DB::getDatabases();
    $schemas = DB::getSchemas($db);
    $tables  = DB::getTables($db, $schema);
    $err     = null;
} catch (Exception $e) {
    $allDbs = $schemas = $tables = [];
    $err = $e->getMessage();
}
$tableNames = array_column($tables, 'table_name');
$protected  = ['template0', 'template1'];

$fmts = [
    'csv'  => ['CSV',  'green',   'bg-green-600 text-white',   'bg-green-600 hover:bg-green-700',   'Comma-separated values'],
    'xlsx' => ['XLSX', 'emerald', 'bg-emerald-600 text-white', 'bg-emerald-600 hover:bg-emerald-700','Excel workbook'],
    'pdf'  => ['PDF',  'red',     'bg-red-600 text-white',     'bg-red-600 hover:bg-red-700',        'PDF landscape'],
    'sql'  => ['SQL',  'orange',  'bg-orange-600 text-white',  'bg-orange-600 hover:bg-orange-700',  'SQL INSERT statements'],
    'json' => ['JSON', 'blue',    'bg-blue-600 text-white',    'bg-blue-600 hover:bg-blue-700',      'JSON array of objects'],
];
$fmtJson = json_encode(array_map(fn($v) => $v[2], $fmts));
?>
<div class="p-6 max-w-2xl mx-auto space-y-6">
    <h1 class="text-xl font-bold text-gray-800">Export — <span class="text-blue-600"><?= h($db) ?></span></h1>

    <?php if ($flash): ?>
    <div class="px-4 py-3 rounded-xl text-sm <?= $flash['type']==='error' ? 'bg-red-100 border border-red-300 text-red-700' : 'bg-green-100 border border-green-300 text-green-700' ?>">
        <?= h($flash['msg']) ?>
    </div>
    <?php endif; ?>

    <?php if ($err): ?>
    <div class="bg-red-50 border border-red-300 text-red-700 px-4 py-3 rounded-xl text-sm"><?= h($err) ?></div>
    <?php else: ?>

    <!-- Single table export -->
    <div x-data="{ fmt: 'csv' }" class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-200 bg-gray-50 flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-gray-700">Export Data</h2>
                <p class="text-xs text-gray-400 mt-0.5">Database: <strong><?= h($db) ?></strong></p>
            </div>
            <div class="flex rounded-xl border border-gray-200 overflow-hidden text-xs font-medium">
                <?php foreach ($fmts as $key => [$label, $color, $activeCls]): ?>
                <button type="button" @click="fmt = '<?= $key ?>'"
                        :class="fmt === '<?= $key ?>' ? '<?= $activeCls ?>' : 'bg-white text-gray-600 hover:bg-gray-50'"
                        class="px-4 py-2 transition-colors">
                    <?= $label ?>
                </button>
                <?php endforeach; ?>
            </div>
        </div>

        <?php foreach ($fmts as $key => [$label, $color, $activeCls, $btnCls, $desc]):
            $needsTbl = $key !== 'sql';
        ?>
        <div x-show="fmt === '<?= $key ?>'" <?= $key !== 'csv' ? 'x-cloak' : '' ?> class="p-5">
            <form method="GET" action="index.php" class="space-y-4">
                <input type="hidden" name="export" value="1">
                <input type="hidden" name="db"     value="<?= h($db) ?>">
                <input type="hidden" name="format" value="<?= $key ?>">

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm text-gray-600 mb-1.5">Schema</label>
                        <select name="schema"
                                class="ts-schema w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-blue-500">
                            <?php foreach ($schemas as $s): ?>
                            <option value="<?= h($s['schema_name']) ?>" <?= $s['schema_name']===$schema?'selected':'' ?>>
                                <?= h($s['schema_name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1.5">
                            Table<?= !$needsTbl ? ' <span class="text-gray-400 font-normal">(blank = whole schema)</span>' : '' ?>
                        </label>
                        <input type="text" name="table"
                               <?= $needsTbl ? 'required' : '' ?>
                               list="tableList-<?= $key ?>"
                               placeholder="<?= $needsTbl ? 'table_name' : 'all tables' ?>"
                               class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-blue-500">
                        <datalist id="tableList-<?= $key ?>">
                            <?php foreach ($tableNames as $tn): ?>
                            <option value="<?= h($tn) ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                </div>

                <?php if ($key === 'sql' && !empty($tableNames)): ?>
                <div class="border border-gray-100 rounded-xl overflow-hidden">
                    <div class="bg-gray-50 px-3 py-2 text-xs text-gray-400 uppercase tracking-wide">Quick select</div>
                    <div id="sqlQuickList" class="max-h-40 overflow-y-auto divide-y divide-gray-50">
                        <?php foreach ($tableNames as $tn): ?>
                        <button type="button"
                                onclick="document.querySelector('#fmt-sql-form input[name=table]').value='<?= h(addslashes($tn)) ?>'"
                                class="w-full text-left px-3 py-2 text-sm text-gray-700 hover:bg-orange-50 hover:text-orange-700 transition-colors font-mono">
                            <?= h($tn) ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="flex items-center justify-between pt-1">
                    <p class="text-xs text-gray-400"><?= h($desc) ?></p>
                    <button type="submit"
                            class="<?= $btnCls ?> text-white text-sm font-medium px-5 py-2 rounded-xl transition-colors flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                        Download <?= $label ?>
                    </button>
                </div>
            </form>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Multi-DB Export -->
    <div x-data="{ fmt: 'csv' }" class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-200 bg-gray-50 flex items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-gray-700">Export Multiple Databases</h2>
                <p class="text-xs text-gray-400 mt-0.5">Select databases + format → downloads a ZIP</p>
            </div>
            <div class="flex rounded-xl border border-gray-200 overflow-hidden text-xs font-medium shrink-0">
                <?php foreach ($fmts as $key => [$label, $color, $activeCls]): ?>
                <button type="button" @click="fmt = '<?= $key ?>'"
                        :class="fmt === '<?= $key ?>' ? '<?= $activeCls ?>' : 'bg-white text-gray-600 hover:bg-gray-50'"
                        class="px-3 py-2 transition-colors">
                    <?= $label ?>
                </button>
                <?php endforeach; ?>
            </div>
        </div>
        <form method="POST" action="index.php" class="p-5 space-y-4">
            <input type="hidden" name="action" value="multi_export">
            <input type="hidden" name="format" x-bind:value="fmt">

            <div class="flex items-center justify-between mb-1">
                <label class="text-sm font-medium text-gray-700">Databases</label>
                <div class="flex gap-3 text-xs" x-data>
                    <button type="button"
                            @click="document.querySelectorAll('.multi-db-check:not(:disabled)').forEach(c=>c.checked=true)"
                            class="text-blue-600 hover:underline">Select all</button>
                    <button type="button"
                            @click="document.querySelectorAll('.multi-db-check:not(:disabled)').forEach(c=>c.checked=false)"
                            class="text-gray-500 hover:underline">None</button>
                </div>
            </div>

            <div class="border border-gray-200 rounded-xl overflow-hidden divide-y divide-gray-100 max-h-56 overflow-y-auto">
                <?php foreach ($allDbs as $d):
                    $isProtected = in_array($d['datname'], $protected);
                ?>
                <label class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 cursor-pointer <?= $isProtected ? 'opacity-40 pointer-events-none' : '' ?>">
                    <input type="checkbox" name="dbs[]" value="<?= h($d['datname']) ?>"
                           class="multi-db-check rounded border-gray-300 text-blue-600"
                           <?= $d['datname'] === $db ? 'checked' : '' ?>
                           <?= $isProtected ? 'disabled' : '' ?>>
                    <div class="flex items-center gap-1.5 min-w-0">
                        <svg class="w-3.5 h-3.5 text-blue-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 1.5 3 3.5 3s3.5-1 3.5-3V7c0-2-1.5-3-3.5-3S4 5 4 7z"/>
                        </svg>
                        <span class="text-sm font-medium text-gray-700 truncate"><?= h($d['datname']) ?></span>
                    </div>
                    <span class="ml-auto text-xs text-gray-400 shrink-0"><?= h($d['size']) ?></span>
                </label>
                <?php endforeach; ?>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm text-gray-600 mb-1.5">Schema</label>
                    <input type="text" name="schema" value="public" placeholder="public"
                           class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-blue-500">
                </div>
                <div class="flex items-end">
                    <button type="submit"
                            class="w-full flex items-center justify-center gap-2 bg-gray-800 hover:bg-gray-900 text-white text-sm font-medium px-5 py-2 rounded-xl transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
                        </svg>
                        Download ZIP
                    </button>
                </div>
            </div>
        </form>
    </div>

    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof TomSelect === 'undefined') return;
    document.querySelectorAll('.ts-schema').forEach(el => {
        new TomSelect(el, {
            maxOptions: 200,
            onChange(val) { refreshTables({ value: val }); }
        });
    });
});

function refreshTables(sel) {
    const schema = sel.value;
    const db     = <?= json_encode($db) ?>;
    fetch('index.php?_ajax=tables&db=' + encodeURIComponent(db) + '&schema=' + encodeURIComponent(schema))
        .then(r => r.json())
        .then(names => {
            document.querySelectorAll('[id^="tableList-"]').forEach(dl => {
                dl.innerHTML = names.map(n => `<option value="${n}">`).join('');
            });
            const qs = document.getElementById('sqlQuickList');
            if (qs) {
                qs.innerHTML = names.map(n =>
                    `<button type="button"
                             onclick="document.querySelector('#fmt-sql-form input[name=table]').value='${n.replace(/'/g,"\\'")}';"
                             class="w-full text-left px-3 py-2 text-sm text-gray-700 hover:bg-orange-50 hover:text-orange-700 transition-colors font-mono">
                        ${n}
                    </button>`
                ).join('');
            }
        })
        .catch(() => {});
}
</script>
