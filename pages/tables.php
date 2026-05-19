<?php
$db     = currentDb();
$schema = currentSchema();
try {
    $schemas   = DB::getSchemas($db);
    $tables    = DB::getTables($db, $schema);
    $sequences = DB::getSequences($db, $schema);
    $functions = DB::getFunctions($db, $schema);
    $err = null;
} catch (Exception $e) {
    $schemas = $tables = $sequences = $functions = [];
    $err = $e->getMessage();
}
$tab          = $_GET['tab'] ?? 'tables';
$tableRows    = array_filter($tables, fn($t) => $t['table_type'] !== 'VIEW');
$selectableTbls = array_values(array_column($tableRows, 'table_name'));
$pgTypes      = ['serial','bigserial','integer','bigint','smallint','numeric','decimal','real','double precision','varchar(255)','varchar(100)','text','boolean','date','timestamp','timestamptz','uuid','json','jsonb'];
?>
<script>
function tablesPage() {
    return {
        selected: [],
        allTbls: <?= json_encode($selectableTbls) ?>,
        createOpen: false,
        cols: [{name:'id',type:'serial',def:'',notnull:true,pk:true}],
        pgTypes: <?= json_encode($pgTypes) ?>,
        _sortable: null,
        get allChecked() { return this.allTbls.length > 0 && this.selected.length === this.allTbls.length; },
        get indeterminate() { return this.selected.length > 0 && this.selected.length < this.allTbls.length; },
        toggleAll(checked) { this.selected = checked ? [...this.allTbls] : []; },
        bulkDrop() {
            if (!this.selected.length) return;
            if (!confirm('Drop ' + this.selected.length + ' table(s)? Cannot be undone.\n\n' + this.selected.join('\n'))) return;
            this.$refs.bulkForm.submit();
        },
        addCol() {
            this.cols.push({name:'',type:'text',def:'',notnull:false,pk:false});
            this.$nextTick(() => this.initSortable());
        },
        init() {
            this.$watch('createOpen', (val) => {
                if (val) this.$nextTick(() => this.initSortable());
            });
        },
        initSortable() {
            const el = document.getElementById('colsContainer');
            if (!el || typeof Sortable === 'undefined') return;
            if (this._sortable) { this._sortable.destroy(); this._sortable = null; }
            this._sortable = Sortable.create(el, {
                handle: '.drag-handle',
                animation: 150,
                ghostClass: 'sortable-ghost',
                onEnd: (evt) => {
                    if (evt.oldIndex === evt.newIndex) return;
                    const moved = this.cols.splice(evt.oldIndex, 1)[0];
                    this.cols.splice(evt.newIndex, 0, moved);
                    this.$nextTick(() => this.initSortable());
                }
            });
        }
    };
}
</script>
<div x-data="tablesPage()" class="p-6 max-w-7xl mx-auto space-y-5">

    <!-- Header -->
    <div class="flex flex-wrap items-center gap-3 justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-800"><?= h($db) ?></h1>
            <p class="text-xs text-gray-400 mt-0.5">Schema: <strong class="text-gray-600"><?= h($schema) ?></strong></p>
        </div>
        <div class="flex items-center gap-2">
            <select @change="window.location=APP_BASE+'/tables/<?= rawurlencode($db) ?>?schema='+encodeURIComponent($event.target.value)"
                    class="border border-gray-300 rounded-xl px-3 py-1.5 text-sm text-gray-700 focus:outline-none focus:border-blue-500">
                <?php foreach ($schemas as $s): ?>
                <option value="<?= h($s['schema_name']) ?>" <?= $s['schema_name']===$schema?'selected':'' ?>>
                    <?= h($s['schema_name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <button @click="createOpen = true"
                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-3 py-1.5 rounded-xl transition-colors flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                New Table
            </button>
            <a href="<?= url('query', ['db' => $db]) ?>"
               class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm px-3 py-1.5 rounded-xl transition-colors">Query</a>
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

    <!-- Tabs -->
    <div class="border-b border-gray-200 flex gap-4 text-sm">
        <?php
        $tabs = [
            'tables'    => 'Tables & Views ('.count($tables).')',
            'sequences' => 'Sequences ('.count($sequences).')',
            'functions' => 'Functions ('.count($functions).')',
        ];
        foreach ($tabs as $tKey => $tLabel):
        ?>
        <a href="<?= url('tables', ['db' => $db, 'schema' => $schema, 'tab' => $tKey]) ?>"
           class="pb-2 px-1 font-medium transition-colors <?= $tab===$tKey ? 'tab-active' : 'text-gray-500 hover:text-gray-700' ?>">
            <?= $tLabel ?>
        </a>
        <?php endforeach; ?>
    </div>

    <?php if ($tab === 'tables'): ?>

    <!-- Hidden bulk form -->
    <form x-ref="bulkForm" method="POST" action="index.php" class="hidden">
        <input type="hidden" name="action" value="bulk_drop_table">
        <input type="hidden" name="db"     value="<?= h($db) ?>">
        <input type="hidden" name="schema" value="<?= h($schema) ?>">
        <template x-for="name in selected" :key="name">
            <input type="hidden" name="names[]" :value="name">
        </template>
    </form>

    <!-- Tables & Views -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50 text-left text-xs text-gray-500 uppercase tracking-wide">
                    <th class="px-4 py-3 w-10">
                        <input type="checkbox"
                               :checked="allChecked"
                               :indeterminate.prop="indeterminate"
                               @change="toggleAll($event.target.checked)"
                               class="rounded border-gray-300 text-blue-600 cursor-pointer">
                    </th>
                    <th class="px-5 py-3">Name</th>
                    <th class="px-5 py-3">Type</th>
                    <th class="px-5 py-3">Est. Rows</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($tables)): ?>
                <tr><td colspan="5" class="px-5 py-8 text-center text-gray-400 text-sm">No tables found in schema <strong><?= h($schema) ?></strong></td></tr>
                <?php else: foreach ($tables as $t):
                    $isView = $t['table_type'] === 'VIEW';
                ?>
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-4 py-2.5">
                        <?php if (!$isView): ?>
                        <input type="checkbox" x-model="selected" value="<?= h($t['table_name']) ?>"
                               class="rounded border-gray-300 text-blue-600 cursor-pointer">
                        <?php else: ?>
                        <span class="inline-block w-4"></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-2.5">
                        <a href="<?= url('data', ['db' => $db, 'schema' => $schema, 'table' => $t['table_name']]) ?>"
                           class="text-blue-600 font-medium hover:underline flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                            </svg>
                            <?= h($t['table_name']) ?>
                        </a>
                    </td>
                    <td class="px-5 py-2.5">
                        <span class="px-2 py-0.5 rounded-full text-xs <?= $isView ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700' ?>">
                            <?= h($t['table_type']) ?>
                        </span>
                    </td>
                    <td class="px-5 py-2.5 text-gray-500 font-mono text-xs">
                        <?= $t['est_rows'] < 0 ? '—' : number_format($t['est_rows']) ?>
                    </td>
                    <td class="px-5 py-2.5 text-right space-x-2">
                        <a href="<?= url('data', ['db' => $db, 'schema' => $schema, 'table' => $t['table_name']]) ?>"
                           class="text-blue-600 text-xs hover:underline">Browse</a>
                        <a href="<?= url('structure', ['db' => $db, 'schema' => $schema, 'table' => $t['table_name']]) ?>"
                           class="text-gray-600 text-xs hover:underline">Structure</a>
                        <a href="index.php?export=1&format=csv&db=<?= urlencode($db) ?>&schema=<?= urlencode($schema) ?>&table=<?= urlencode($t['table_name']) ?>"
                           class="text-green-600 text-xs hover:underline">CSV</a>
                        <a href="index.php?export=1&format=sql&db=<?= urlencode($db) ?>&schema=<?= urlencode($schema) ?>&table=<?= urlencode($t['table_name']) ?>"
                           class="text-orange-600 text-xs hover:underline">SQL</a>
                        <?php if (!$isView): ?>
                        <form method="POST" action="index.php" class="inline"
                              onsubmit="return confirm('Truncate table \'<?= addslashes($t['table_name']) ?>\'? All rows will be deleted.')">
                            <input type="hidden" name="action" value="truncate_table">
                            <input type="hidden" name="db"     value="<?= h($db) ?>">
                            <input type="hidden" name="schema" value="<?= h($schema) ?>">
                            <input type="hidden" name="table"  value="<?= h($t['table_name']) ?>">
                            <button type="submit" class="text-yellow-600 text-xs hover:underline">Truncate</button>
                        </form>
                        <form method="POST" action="index.php" class="inline"
                              onsubmit="return confirm('Drop table \'<?= addslashes($t['table_name']) ?>\'? This cannot be undone.')">
                            <input type="hidden" name="action" value="drop_table">
                            <input type="hidden" name="db"     value="<?= h($db) ?>">
                            <input type="hidden" name="schema" value="<?= h($schema) ?>">
                            <input type="hidden" name="table"  value="<?= h($t['table_name']) ?>">
                            <button type="submit" class="text-red-500 text-xs hover:underline">Drop</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <?php elseif ($tab === 'sequences'): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <table class="w-full text-sm">
            <thead><tr class="bg-gray-50 text-left text-xs text-gray-500 uppercase tracking-wide">
                <th class="px-5 py-3">Name</th><th class="px-5 py-3">Type</th>
                <th class="px-5 py-3">Start</th><th class="px-5 py-3">Min</th>
                <th class="px-5 py-3">Max</th><th class="px-5 py-3">Increment</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($sequences)): ?>
                <tr><td colspan="6" class="px-5 py-8 text-center text-gray-400">No sequences found</td></tr>
                <?php else: foreach ($sequences as $s): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-2.5 font-medium text-gray-700"><?= h($s['sequence_name']) ?></td>
                    <td class="px-5 py-2.5 text-gray-500"><?= h($s['data_type']) ?></td>
                    <td class="px-5 py-2.5 font-mono text-xs text-gray-500"><?= h($s['start_value']) ?></td>
                    <td class="px-5 py-2.5 font-mono text-xs text-gray-500"><?= h($s['minimum_value']) ?></td>
                    <td class="px-5 py-2.5 font-mono text-xs text-gray-500"><?= h($s['maximum_value']) ?></td>
                    <td class="px-5 py-2.5 font-mono text-xs text-gray-500"><?= h($s['increment']) ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <?php elseif ($tab === 'functions'): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <table class="w-full text-sm">
            <thead><tr class="bg-gray-50 text-left text-xs text-gray-500 uppercase tracking-wide">
                <th class="px-5 py-3">Name</th><th class="px-5 py-3">Type</th><th class="px-5 py-3">Returns</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($functions)): ?>
                <tr><td colspan="3" class="px-5 py-8 text-center text-gray-400">No functions found</td></tr>
                <?php else: foreach ($functions as $f): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-2.5 font-medium text-gray-700"><?= h($f['routine_name']) ?></td>
                    <td class="px-5 py-2.5"><span class="px-2 py-0.5 rounded-full text-xs bg-green-100 text-green-700"><?= h($f['routine_type']) ?></span></td>
                    <td class="px-5 py-2.5 text-gray-500 text-xs"><?= h($f['data_type'] ?? '') ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <!-- Bulk action bar -->
    <div x-show="selected.length > 0" x-cloak
         class="fixed bottom-6 left-1/2 -translate-x-1/2 bg-gray-900 text-white rounded-2xl shadow-2xl px-5 py-3 flex items-center gap-4 z-50">
        <span class="text-sm font-medium"><span x-text="selected.length"></span> selected</span>
        <div class="w-px h-4 bg-gray-600"></div>
        <button @click="bulkDrop()"
                class="flex items-center gap-1.5 bg-red-500 hover:bg-red-600 text-white text-sm px-4 py-1.5 rounded-xl transition-colors font-medium">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
            </svg>
            Drop Selected
        </button>
        <button @click="selected = []" class="text-gray-400 hover:text-white text-sm transition-colors">Cancel</button>
    </div>

    <!-- Create Table Modal -->
    <div x-show="createOpen" x-cloak @click.self="createOpen = false"
         class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] flex flex-col">
            <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                <h2 class="font-bold text-gray-800">Create Table — <span class="text-blue-600"><?= h($db) ?> / <?= h($schema) ?></span></h2>
                <button @click="createOpen = false" class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
            </div>
            <div class="overflow-y-auto flex-1 p-6">
                <form method="POST" action="index.php">
                    <input type="hidden" name="action" value="create_table">
                    <input type="hidden" name="db"     value="<?= h($db) ?>">
                    <input type="hidden" name="schema" value="<?= h($schema) ?>">

                    <div class="mb-4">
                        <label class="block text-sm text-gray-600 mb-1">Table Name <span class="text-red-400">*</span></label>
                        <input type="text" name="tablename" required placeholder="my_table"
                               pattern="[a-zA-Z_][a-zA-Z0-9_]*"
                               class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-blue-500">
                    </div>

                    <div class="mb-3 flex items-center justify-between">
                        <label class="text-sm font-medium text-gray-700">Columns</label>
                        <button type="button" @click="addCol()"
                                class="text-xs bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-1 rounded-lg">+ Add Column</button>
                    </div>

                    <div id="colsContainer" class="space-y-2 mb-4">
                        <template x-for="(col, i) in cols" :key="i">
                            <div class="grid grid-cols-12 gap-2 items-center text-xs">
                                <span class="drag-handle col-span-1 text-center text-gray-400 cursor-grab select-none text-base" title="Drag to reorder">⠿</span>
                                <input type="text" name="col_name[]" x-model="col.name" placeholder="column_name" required
                                       class="col-span-3 border border-gray-300 rounded-lg px-2 py-1.5 focus:outline-none focus:border-blue-500">
                                <select name="col_type[]" x-model="col.type"
                                        class="col-span-3 border border-gray-300 rounded-lg px-2 py-1.5 focus:outline-none focus:border-blue-500">
                                    <?php foreach ($pgTypes as $t): ?>
                                    <option value="<?= $t ?>"><?= $t ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" name="col_default[]" x-model="col.def" placeholder="default"
                                       class="col-span-2 border border-gray-300 rounded-lg px-2 py-1.5 focus:outline-none focus:border-blue-500">
                                <label class="col-span-1 flex items-center gap-1 cursor-pointer" title="NOT NULL">
                                    <input type="checkbox" :name="'col_notnull['+i+']'" value="1" x-model="col.notnull" class="rounded border-gray-300">
                                    <span class="text-gray-500">NN</span>
                                </label>
                                <label class="col-span-1 flex items-center gap-1 cursor-pointer" title="Primary Key">
                                    <input type="checkbox" :name="'col_pk['+i+']'" value="1" x-model="col.pk" class="rounded border-gray-300">
                                    <span class="text-gray-500">PK</span>
                                </label>
                                <button type="button" @click="cols.splice(i,1)"
                                        class="col-span-1 text-red-400 hover:text-red-600 text-base font-bold text-center">×</button>
                            </div>
                        </template>
                    </div>

                    <div class="flex gap-2 justify-end pt-3 border-t border-gray-100">
                        <button type="button" @click="createOpen = false"
                                class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-xl">Cancel</button>
                        <button type="submit"
                                class="px-4 py-2 text-sm bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-medium">Create Table</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
