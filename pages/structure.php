<?php
$db     = currentDb();
$schema = currentSchema();
$table  = $_GET['table'] ?? '';
$tab    = $_GET['stab']  ?? 'columns';

if (!$table) { echo '<div class="p-6 text-red-500">No table specified.</div>'; return; }

try {
    $columns     = DB::getColumns($db, $schema, $table);
    $indexes     = DB::getIndexes($db, $schema, $table);
    $constraints = DB::getConstraints($db, $schema, $table);
    $err         = null;
} catch (Exception $e) {
    $columns = $indexes = $constraints = [];
    $err = $e->getMessage();
}

$pgTypes = ['text','varchar','char','integer','bigint','smallint','boolean','serial','bigserial',
            'float4','float8','numeric','decimal','date','time','timestamp','timestamptz',
            'interval','json','jsonb','uuid','bytea','inet','cidr','macaddr','xml','money'];
?>
<script>
function structurePage() {
    return {
        editOpen: false,
        addOpen: false,
        col: { name: '', type: 'text', default: '', notnull: false },
        pgTypes: <?= json_encode($pgTypes) ?>,
        openEdit(data) { this.col = data; this.editOpen = true; },
    };
}
</script>
<div x-data="structurePage()" class="p-6 max-w-6xl mx-auto space-y-5">

    <!-- Breadcrumb -->
    <nav class="text-xs text-gray-400 flex items-center gap-1.5">
        <a href="<?= url('databases') ?>" class="hover:text-blue-600"><?= h($db) ?></a>
        <span>/</span>
        <a href="<?= url('tables', ['db' => $db, 'schema' => $schema]) ?>" class="hover:text-blue-600"><?= h($schema) ?></a>
        <span>/</span>
        <span class="text-gray-700 font-medium"><?= h($table) ?></span>
    </nav>

    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold text-gray-800 flex items-center gap-2">
            <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
            </svg>
            <?= h($table) ?> — Structure
        </h1>
        <div class="flex gap-2 items-center">
            <?php if ($tab === 'columns' && !$err): ?>
            <button @click="addOpen = true"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 text-white text-sm rounded-lg hover:bg-blue-700 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Add Column
            </button>
            <?php endif; ?>
            <a href="<?= url('data', ['db' => $db, 'schema' => $schema, 'table' => $table]) ?>"
               class="text-sm text-blue-600 hover:underline">Browse Data →</a>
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
        <?php foreach (['columns'=>'Columns ('.count($columns).')','indexes'=>'Indexes ('.count($indexes).')','constraints'=>'Constraints ('.count($constraints).')'] as $k=>$v): ?>
        <a href="<?= url('structure', ['db' => $db, 'schema' => $schema, 'table' => $table, 'stab' => $k]) ?>"
           class="pb-2 px-1 font-medium transition-colors <?= $tab===$k ? 'tab-active' : 'text-gray-500 hover:text-gray-700' ?>">
            <?= $v ?>
        </a>
        <?php endforeach; ?>
    </div>

    <?php if ($tab === 'columns'): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <table class="w-full text-sm">
            <thead><tr class="bg-gray-50 text-left text-xs text-gray-500 uppercase tracking-wide">
                <th class="px-5 py-3">#</th>
                <th class="px-5 py-3">Column</th>
                <th class="px-5 py-3">Type</th>
                <th class="px-5 py-3">Nullable</th>
                <th class="px-5 py-3">Default</th>
                <th class="px-5 py-3">Constraints</th>
                <th class="px-5 py-3">Actions</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($columns as $i => $col): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-2.5 text-gray-400 font-mono text-xs"><?= $i+1 ?></td>
                    <td class="px-5 py-2.5 font-medium text-gray-800 font-mono text-sm"><?= h($col['column_name']) ?></td>
                    <td class="px-5 py-2.5">
                        <span class="px-2 py-0.5 bg-blue-50 text-blue-700 rounded-lg text-xs font-mono">
                            <?= h($col['udt_name']) ?>
                            <?php if ($col['character_maximum_length']): ?>(<?= $col['character_maximum_length'] ?>)<?php endif; ?>
                            <?php if ($col['numeric_precision'] && $col['data_type'] !== 'integer'): ?>
                                (<?= $col['numeric_precision'] ?><?= $col['numeric_scale'] ? ','.$col['numeric_scale'] : '' ?>)
                            <?php endif; ?>
                        </span>
                    </td>
                    <td class="px-5 py-2.5">
                        <?php if ($col['is_nullable'] === 'YES'): ?>
                        <span class="text-xs text-green-600">YES</span>
                        <?php else: ?>
                        <span class="text-xs text-red-500 font-medium">NO</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-2.5 font-mono text-xs text-gray-500 max-w-xs truncate">
                        <?= $col['column_default'] !== null ? h($col['column_default']) : '<span class="text-gray-300">NULL</span>' ?>
                    </td>
                    <td class="px-5 py-2.5">
                        <?php if ($col['constraints']): ?>
                        <?php foreach (explode(', ', $col['constraints']) as $con): ?>
                        <span class="inline-block px-1.5 py-0.5 rounded text-xs mr-1 <?= str_contains($con,'PRIMARY') ? 'bg-yellow-100 text-yellow-700' : (str_contains($con,'FOREIGN') ? 'bg-purple-100 text-purple-700' : 'bg-gray-100 text-gray-600') ?>">
                            <?= h($con) ?>
                        </span>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-2.5">
                        <div class="flex gap-1.5">
                            <button @click="openEdit(<?= htmlspecialchars(json_encode([
                                'name'    => $col['column_name'],
                                'oldname' => $col['column_name'],
                                'type'    => $col['udt_name'],
                                'default' => $col['column_default'] ?? '',
                                'notnull' => $col['is_nullable'] === 'NO',
                            ]), ENT_QUOTES) ?>)"
                                class="px-2 py-1 text-xs bg-blue-50 text-blue-700 rounded hover:bg-blue-100 transition-colors">
                                Edit
                            </button>
                            <form method="POST" action="index.php" onsubmit="return confirm('Drop column <?= h(addslashes($col['column_name'])) ?>? This is irreversible.')">
                                <input type="hidden" name="action"   value="drop_column">
                                <input type="hidden" name="db"       value="<?= h($db) ?>">
                                <input type="hidden" name="schema"   value="<?= h($schema) ?>">
                                <input type="hidden" name="table"    value="<?= h($table) ?>">
                                <input type="hidden" name="col_name" value="<?= h($col['column_name']) ?>">
                                <button type="submit" class="px-2 py-1 text-xs bg-red-50 text-red-600 rounded hover:bg-red-100 transition-colors">
                                    Drop
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php elseif ($tab === 'indexes'): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <table class="w-full text-sm">
            <thead><tr class="bg-gray-50 text-left text-xs text-gray-500 uppercase tracking-wide">
                <th class="px-5 py-3">Name</th><th class="px-5 py-3">Type</th><th class="px-5 py-3">Definition</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($indexes)): ?>
                <tr><td colspan="3" class="px-5 py-8 text-center text-gray-400">No indexes found</td></tr>
                <?php else: foreach ($indexes as $idx): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-2.5 font-mono text-sm text-gray-700"><?= h($idx['indexname']) ?></td>
                    <td class="px-5 py-2.5">
                        <?php if ($idx['indisprimary']): ?>
                        <span class="px-2 py-0.5 rounded-full text-xs bg-yellow-100 text-yellow-700">PRIMARY</span>
                        <?php elseif ($idx['indisunique']): ?>
                        <span class="px-2 py-0.5 rounded-full text-xs bg-blue-100 text-blue-700">UNIQUE</span>
                        <?php else: ?>
                        <span class="px-2 py-0.5 rounded-full text-xs bg-gray-100 text-gray-600">INDEX</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-2.5 font-mono text-xs text-gray-500"><?= h($idx['indexdef']) ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <?php elseif ($tab === 'constraints'): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <table class="w-full text-sm">
            <thead><tr class="bg-gray-50 text-left text-xs text-gray-500 uppercase tracking-wide">
                <th class="px-5 py-3">Name</th><th class="px-5 py-3">Type</th>
                <th class="px-5 py-3">Columns</th><th class="px-5 py-3">References</th>
                <th class="px-5 py-3">On Update</th><th class="px-5 py-3">On Delete</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($constraints)): ?>
                <tr><td colspan="6" class="px-5 py-8 text-center text-gray-400">No constraints found</td></tr>
                <?php else: foreach ($constraints as $c): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-2.5 font-mono text-xs text-gray-700"><?= h($c['constraint_name']) ?></td>
                    <td class="px-5 py-2.5">
                        <?php $clsBadge = match($c['constraint_type']) { 'PRIMARY KEY'=>'bg-yellow-100 text-yellow-700', 'FOREIGN KEY'=>'bg-purple-100 text-purple-700', 'UNIQUE'=>'bg-blue-100 text-blue-700', default=>'bg-gray-100 text-gray-600' }; ?>
                        <span class="px-2 py-0.5 rounded-full text-xs <?= $clsBadge ?>"><?= h($c['constraint_type']) ?></span>
                    </td>
                    <td class="px-5 py-2.5 font-mono text-xs text-gray-600"><?= h($c['columns']) ?></td>
                    <td class="px-5 py-2.5 text-xs text-gray-500">
                        <?= $c['ref_table'] ? h($c['ref_table']) . '(' . h($c['ref_columns']) . ')' : '—' ?>
                    </td>
                    <td class="px-5 py-2.5 text-xs text-gray-500"><?= h($c['update_rule'] ?? '—') ?></td>
                    <td class="px-5 py-2.5 text-xs text-gray-500"><?= h($c['delete_rule'] ?? '—') ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <!-- Edit Column Modal -->
    <div x-show="editOpen" x-cloak @click.self="editOpen = false"
         class="fixed inset-0 bg-black/40 z-50 flex items-center justify-center">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-lg p-6 space-y-4 mx-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-gray-800">Edit Column — <span class="font-mono text-blue-600" x-text="col.oldname"></span></h2>
                <button @click="editOpen = false" class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
            </div>
            <form method="POST" action="index.php" class="space-y-3">
                <input type="hidden" name="action"   value="alter_column">
                <input type="hidden" name="db"       value="<?= h($db) ?>">
                <input type="hidden" name="schema"   value="<?= h($schema) ?>">
                <input type="hidden" name="table"    value="<?= h($table) ?>">
                <input type="hidden" name="old_name" :value="col.oldname">

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Column Name</label>
                        <input type="text" name="new_name" x-model="col.name" required
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Type</label>
                        <select @change="if($event.target.value) col.type=$event.target.value"
                                class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 mb-1">
                            <option value="">— custom —</option>
                            <template x-for="t in pgTypes" :key="t">
                                <option :value="t" :selected="col.type === t" x-text="t"></option>
                            </template>
                        </select>
                        <input type="text" name="col_type" x-model="col.type" placeholder="e.g. varchar(255)"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Default Value</label>
                    <input type="text" name="col_default" x-model="col.default" placeholder="e.g. now(), 0, 'active'"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <label class="flex items-center gap-2 mt-1 text-xs text-gray-500 cursor-pointer">
                        <input type="checkbox" name="drop_default" class="rounded">
                        Drop existing default
                    </label>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">USING expression <span class="font-normal text-gray-400">(optional, for type casts)</span></label>
                    <input type="text" name="col_using" placeholder="e.g. col_name::integer"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" name="col_notnull" :checked="col.notnull" @change="col.notnull=$event.target.checked" class="rounded" id="editNotNull">
                    <label for="editNotNull" class="text-sm text-gray-700 cursor-pointer">NOT NULL</label>
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="flex-1 bg-blue-600 text-white text-sm py-2 rounded-lg hover:bg-blue-700 transition-colors font-medium">
                        Save Changes
                    </button>
                    <button type="button" @click="editOpen = false"
                            class="px-4 py-2 text-sm border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Column Modal -->
    <div x-show="addOpen" x-cloak @click.self="addOpen = false"
         class="fixed inset-0 bg-black/40 z-50 flex items-center justify-center">
        <div class="bg-white rounded-xl shadow-xl w-full max-w-lg p-6 space-y-4 mx-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-gray-800">Add Column</h2>
                <button @click="addOpen = false" class="text-gray-400 hover:text-gray-600 text-xl leading-none">&times;</button>
            </div>
            <form method="POST" action="index.php" class="space-y-3">
                <input type="hidden" name="action" value="add_column">
                <input type="hidden" name="db"     value="<?= h($db) ?>">
                <input type="hidden" name="schema" value="<?= h($schema) ?>">
                <input type="hidden" name="table"  value="<?= h($table) ?>">

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Column Name</label>
                        <input type="text" name="col_name" required placeholder="e.g. email"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Type</label>
                        <select name="col_type" id="addTypeSelect"
                                onchange="if(this.value) document.getElementById('addTypeCustom').value=this.value"
                                class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500 mb-1">
                            <?php foreach ($pgTypes as $t): ?>
                            <option value="<?= h($t) ?>" <?= $t === 'text' ? 'selected' : '' ?>><?= h($t) ?></option>
                            <?php endforeach; ?>
                            <option value="">— custom —</option>
                        </select>
                        <input type="text" id="addTypeCustom" name="col_type" value="text" required placeholder="e.g. varchar(255)"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1">Default Value <span class="font-normal text-gray-400">(optional)</span></label>
                    <input type="text" name="col_default" placeholder="e.g. now(), 0, 'active'"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" name="col_notnull" id="addNotNull" class="rounded">
                    <label for="addNotNull" class="text-sm text-gray-700 cursor-pointer">NOT NULL</label>
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="flex-1 bg-blue-600 text-white text-sm py-2 rounded-lg hover:bg-blue-700 transition-colors font-medium">
                        Add Column
                    </button>
                    <button type="button" @click="addOpen = false"
                            class="px-4 py-2 text-sm border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
