<?php
try { $dbs = DB::getDatabases(); $err = null; }
catch (Exception $e) { $dbs = []; $err = $e->getMessage(); }
$protected    = ['postgres', 'template0', 'template1'];
$selectableDbs = array_values(array_column(
    array_filter($dbs, fn($d) => !in_array($d['datname'], $protected)),
    'datname'
));
?>
<script>
function dbsPage() {
    return {
        selected: [],
        allDbs: <?= json_encode($selectableDbs) ?>,
        createOpen: false,
        get allChecked() { return this.allDbs.length > 0 && this.selected.length === this.allDbs.length; },
        get indeterminate() { return this.selected.length > 0 && this.selected.length < this.allDbs.length; },
        toggleAll(checked) { this.selected = checked ? [...this.allDbs] : []; },
        bulkDrop() {
            if (!this.selected.length) return;
            if (!confirm('Drop ' + this.selected.length + ' database(s)? Cannot be undone.\n\n' + this.selected.join('\n'))) return;
            this.$refs.bulkForm.submit();
        }
    };
}
</script>
<div x-data="dbsPage()" class="p-6 max-w-5xl mx-auto space-y-5">

    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold text-gray-800">Databases</h1>
        <button @click="createOpen = true"
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-xl transition-colors flex items-center gap-1.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            New Database
        </button>
    </div>

    <?php if ($flash): ?>
    <div class="px-4 py-3 rounded-xl text-sm <?= $flash['type']==='error' ? 'bg-red-100 border border-red-300 text-red-700' : 'bg-green-100 border border-green-300 text-green-700' ?>">
        <?= h($flash['msg']) ?>
    </div>
    <?php endif; ?>

    <?php if ($err): ?>
    <div class="bg-red-50 border border-red-300 text-red-700 px-4 py-3 rounded-xl text-sm"><?= h($err) ?></div>
    <?php else: ?>

    <!-- Hidden bulk form -->
    <form x-ref="bulkForm" method="POST" action="index.php" class="hidden">
        <input type="hidden" name="action" value="bulk_drop_db">
        <template x-for="name in selected" :key="name">
            <input type="hidden" name="names[]" :value="name">
        </template>
    </form>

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
                    <th class="px-5 py-3">Owner</th>
                    <th class="px-5 py-3">Encoding</th>
                    <th class="px-5 py-3">Size</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($dbs as $d):
                    $isProtected = in_array($d['datname'], $protected);
                ?>
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-4 py-3">
                        <?php if (!$isProtected): ?>
                        <input type="checkbox" x-model="selected" value="<?= h($d['datname']) ?>"
                               class="rounded border-gray-300 text-blue-600 cursor-pointer">
                        <?php else: ?>
                        <span class="inline-block w-4"></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-3">
                        <a href="<?= url('tables', ['db' => $d['datname']]) ?>"
                           class="text-blue-600 font-semibold hover:underline flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 1.5 3 3.5 3s3.5-1 3.5-3V7c0-2-1.5-3-3.5-3S4 5 4 7z"/>
                            </svg>
                            <?= h($d['datname']) ?>
                        </a>
                    </td>
                    <td class="px-5 py-3 text-gray-500"><?= h($d['owner']) ?></td>
                    <td class="px-5 py-3 text-gray-500"><?= h($d['encoding']) ?></td>
                    <td class="px-5 py-3 text-gray-500"><?= h($d['size']) ?></td>
                    <td class="px-5 py-3 text-right space-x-2">
                        <a href="<?= url('tables', ['db' => $d['datname']]) ?>" class="text-green-600 text-xs hover:underline">Browse</a>
                        <a href="<?= url('query', ['db' => $d['datname']]) ?>" class="text-indigo-600 text-xs hover:underline">Query</a>
                        <a href="<?= url('export', ['db' => $d['datname']]) ?>" class="text-gray-500 text-xs hover:underline">Export</a>
                        <?php if (!$isProtected): ?>
                        <form method="POST" action="index.php" class="inline"
                              onsubmit="return confirm('Drop database \'<?= addslashes($d['datname']) ?>\'? This cannot be undone.')">
                            <input type="hidden" name="action" value="drop_db">
                            <input type="hidden" name="dbname" value="<?= h($d['datname']) ?>">
                            <button type="submit" class="text-red-500 text-xs hover:underline">Drop</button>
                        </form>
                        <?php else: ?>
                        <span class="text-gray-300 text-xs">protected</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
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

    <!-- Create DB Modal -->
    <div x-show="createOpen" x-cloak @click.self="createOpen = false"
         class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
        <div class="bg-white rounded-2xl shadow-xl p-6 w-full max-w-sm mx-4">
            <h2 class="font-bold text-gray-800 text-lg mb-4">New Database</h2>
            <form method="POST" action="index.php">
                <input type="hidden" name="action" value="create_db">
                <label class="block text-sm text-gray-600 mb-1">Database Name</label>
                <input type="text" name="dbname" required placeholder="my_database"
                       pattern="[a-zA-Z_][a-zA-Z0-9_\-]*"
                       class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 mb-4">
                <div class="flex gap-2 justify-end">
                    <button type="button" @click="createOpen = false"
                            class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-xl transition-colors">Cancel</button>
                    <button type="submit"
                            class="px-4 py-2 text-sm bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-medium transition-colors">Create</button>
                </div>
            </form>
        </div>
    </div>
</div>
