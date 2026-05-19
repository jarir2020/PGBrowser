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

$fmtMeta = [
    'sql'  => ['SQL',  'orange',  'bg-orange-600 text-white',  'bg-white text-gray-600'],
    'csv'  => ['CSV',  'green',   'bg-green-600 text-white',   'bg-white text-gray-600'],
    'xlsx' => ['XLSX', 'emerald', 'bg-emerald-600 text-white', 'bg-white text-gray-600'],
    'json' => ['JSON', 'blue',    'bg-blue-600 text-white',    'bg-white text-gray-600'],
];
?>
<div class="p-6 max-w-2xl mx-auto space-y-6">
    <h1 class="text-xl font-bold text-gray-800">Import — <span class="text-blue-600"><?= h($db) ?></span></h1>

    <?php if ($flash): ?>
    <div class="px-4 py-3 rounded-xl text-sm <?= $flash['type']==='error' ? 'bg-red-100 border border-red-300 text-red-700' : 'bg-green-100 border border-green-300 text-green-700' ?>">
        <?= h($flash['msg']) ?>
    </div>
    <?php endif; ?>

    <?php if ($err): ?>
    <div class="bg-red-50 border border-red-300 text-red-700 px-4 py-3 rounded-xl text-sm"><?= h($err) ?></div>
    <?php else: ?>

    <div x-data="{ fmt: 'sql' }" class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-200 bg-gray-50 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <h2 class="font-semibold text-gray-700 whitespace-nowrap">Import Data</h2>
                <div class="flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-blue-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 1.5 3 3.5 3s3.5-1 3.5-3V7c0-2-1.5-3-3.5-3S4 5 4 7z"/>
                    </svg>
                    <select @change="window.location=APP_BASE+'/import/'+encodeURIComponent($event.target.value)"
                            class="border border-gray-300 rounded-lg px-2 py-1 text-sm text-gray-700 focus:outline-none focus:border-blue-500 bg-white">
                        <?php foreach ($allDbs as $d): ?>
                        <option value="<?= h($d['datname']) ?>" <?= $d['datname']===$db?'selected':'' ?>>
                            <?= h($d['datname']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <!-- Format picker -->
            <div class="flex rounded-xl border border-gray-200 overflow-hidden text-xs font-medium">
                <?php foreach ($fmtMeta as $key => [$label, $color, $activeCls, $inactiveCls]): ?>
                <button type="button" @click="fmt = '<?= $key ?>'"
                        :class="fmt === '<?= $key ?>' ? '<?= $activeCls ?>' : '<?= $inactiveCls ?> hover:bg-gray-50'"
                        class="px-4 py-2 transition-colors">
                    <?= $label ?>
                </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- SQL -->
        <div x-show="fmt === 'sql'" class="p-5 space-y-4">
            <form method="POST" action="index.php" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="action" value="import_sql">
                <input type="hidden" name="db"     value="<?= h($db) ?>">
                <div>
                    <label class="block text-sm text-gray-600 mb-1.5">SQL File <span class="text-gray-400">(.sql)</span></label>
                    <input type="file" name="sqlfile" accept=".sql" required
                           class="block w-full text-sm text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-medium file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100 cursor-pointer">
                </div>
                <div class="bg-yellow-50 border border-yellow-200 text-yellow-700 text-xs px-3 py-2 rounded-lg">
                    Executes immediately against <strong><?= h($db) ?></strong>. Backup first.
                </div>
                <button type="submit" class="bg-orange-600 hover:bg-orange-700 text-white text-sm font-medium px-5 py-2 rounded-xl transition-colors">
                    Import SQL
                </button>
            </form>
        </div>

        <!-- CSV -->
        <div x-show="fmt === 'csv'" x-cloak class="p-5 space-y-4">
            <form method="POST" action="index.php" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="action" value="import_csv">
                <input type="hidden" name="db"     value="<?= h($db) ?>">
                <?= schemaTableFields($schemas, $tableNames, $schema) ?>
                <div>
                    <label class="block text-sm text-gray-600 mb-1.5">CSV File <span class="text-gray-400">(.csv — first row = headers)</span></label>
                    <input type="file" name="csvfile" accept=".csv" required
                           class="block w-full text-sm text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-medium file:bg-green-50 file:text-green-700 hover:file:bg-green-100 cursor-pointer">
                </div>
                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white text-sm font-medium px-5 py-2 rounded-xl transition-colors">
                    Import CSV
                </button>
            </form>
        </div>

        <!-- XLSX -->
        <div x-show="fmt === 'xlsx'" x-cloak class="p-5 space-y-4">
            <form method="POST" action="index.php" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="action" value="import_xlsx">
                <input type="hidden" name="db"     value="<?= h($db) ?>">
                <?= schemaTableFields($schemas, $tableNames, $schema) ?>
                <div>
                    <label class="block text-sm text-gray-600 mb-1.5">Excel File <span class="text-gray-400">(.xlsx, .xls — first row = headers)</span></label>
                    <input type="file" name="xlsxfile" accept=".xlsx,.xls" required
                           class="block w-full text-sm text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-medium file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer">
                </div>
                <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium px-5 py-2 rounded-xl transition-colors">
                    Import XLSX
                </button>
            </form>
        </div>

        <!-- JSON -->
        <div x-show="fmt === 'json'" x-cloak class="p-5 space-y-4">
            <form method="POST" action="index.php" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="action" value="import_json">
                <input type="hidden" name="db"     value="<?= h($db) ?>">
                <?= schemaTableFields($schemas, $tableNames, $schema) ?>
                <div>
                    <label class="block text-sm text-gray-600 mb-1.5">JSON File <span class="text-gray-400">(.json)</span></label>
                    <input type="file" name="jsonfile" accept=".json" required
                           class="block w-full text-sm text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                </div>
                <div class="bg-blue-50 border border-blue-200 text-blue-700 text-xs px-3 py-2 rounded-lg font-mono">
                    [{"col1": "val", "col2": 123}, ...]
                </div>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-5 py-2 rounded-xl transition-colors">
                    Import JSON
                </button>
            </form>
        </div>
    </div>

    <?php endif; ?>
</div>

<?php
function schemaTableFields(array $schemas, array $tableNames, string $currentSchema): string {
    ob_start(); ?>
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="block text-sm text-gray-600 mb-1.5">Schema</label>
            <select name="schema" class="ts-schema w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-blue-500">
                <?php foreach ($schemas as $s): ?>
                <option value="<?= h($s['schema_name']) ?>" <?= $s['schema_name']===$currentSchema?'selected':'' ?>>
                    <?= h($s['schema_name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-sm text-gray-600 mb-1.5">Target Table</label>
            <input type="text" name="table" required list="tableList" placeholder="table_name"
                   class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-blue-500">
            <datalist id="tableList">
                <?php foreach ($tableNames as $tn): ?>
                <option value="<?= h($tn) ?>">
                <?php endforeach; ?>
            </datalist>
        </div>
    </div>
    <?php return ob_get_clean();
}
?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof TomSelect === 'undefined') return;
    document.querySelectorAll('.ts-schema').forEach(el => {
        new TomSelect(el, { maxOptions: 200 });
    });
});
</script>
