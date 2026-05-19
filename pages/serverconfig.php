<?php
try { $config = DB::getServerConfig(); $err = null; }
catch (Exception $e) { $config = []; $err = $e->getMessage(); }

$search = strtolower($_GET['q'] ?? '');
if ($search) {
    $config = array_filter($config, fn($r) =>
        str_contains(strtolower($r['name']), $search) ||
        str_contains(strtolower($r['short_desc']??''), $search) ||
        str_contains(strtolower($r['category']??''), $search)
    );
}

$byCategory = [];
foreach ($config as $row) {
    $byCategory[$row['category']][] = $row;
}
ksort($byCategory);

$editableCtx = ['user', 'superuser', 'sighup', 'backend'];
?>
<div class="p-6 max-w-7xl mx-auto space-y-5">
    <div class="flex items-center justify-between flex-wrap gap-3">
        <h1 class="text-xl font-bold text-gray-800">Server Configuration</h1>
        <form method="GET" action="<?= url('serverconfig') ?>" class="flex gap-2">
            <input type="text" name="q" value="<?= h($search) ?>" placeholder="Search settings..."
                   class="border border-gray-300 rounded-xl px-3 py-1.5 text-sm focus:outline-none focus:border-blue-500 w-56">
            <button type="submit" class="bg-gray-700 hover:bg-gray-800 text-white text-sm px-3 py-1.5 rounded-xl">Search</button>
            <?php if ($search): ?>
            <a href="<?= url('serverconfig') ?>" class="text-gray-500 hover:text-gray-700 text-sm px-2 py-1.5">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if ($flash): ?>
    <div class="px-4 py-3 rounded-xl text-sm <?= $flash['type']==='error' ? 'bg-red-100 border border-red-300 text-red-700' : 'bg-green-100 border border-green-300 text-green-700' ?>">
        <?= h($flash['msg']) ?>
    </div>
    <?php endif; ?>

    <?php if ($err): ?>
    <div class="bg-red-50 border border-red-300 text-red-700 px-4 py-3 rounded-xl text-sm"><?= h($err) ?></div>
    <?php else: ?>

    <p class="text-xs text-gray-400"><?= count($config) ?> settings<?= $search ? ' matching "'.h($search).'"' : '' ?> — editable settings use <code>ALTER SYSTEM SET</code> + reload</p>

    <?php foreach ($byCategory as $cat => $rows): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-5 py-3 bg-gray-50 border-b border-gray-200">
            <h2 class="text-sm font-semibold text-gray-600"><?= h($cat) ?></h2>
        </div>
        <table class="w-full text-xs">
            <thead><tr class="bg-gray-50/50 text-left text-gray-400 uppercase tracking-wide border-b border-gray-100">
                <th class="px-5 py-2">Name</th>
                <th class="px-5 py-2">Value</th>
                <th class="px-5 py-2">Unit</th>
                <th class="px-5 py-2">Source</th>
                <th class="px-5 py-2">Context</th>
                <th class="px-5 py-2 max-w-sm">Description</th>
                <th class="px-3 py-2"></th>
            </tr></thead>
            <?php foreach ($rows as $row):
                $editable = in_array($row['context'], $editableCtx);
                $enumVals = [];
                if ($row['vartype'] === 'enum' && !empty($row['enumvals'])) {
                    $enumVals = explode(',', trim($row['enumvals'], '{}'));
                }
            ?>
            <tbody x-data="{ open: false }">
                <!-- Display row -->
                <tr class="hover:bg-gray-50 transition-colors border-b border-gray-50">
                    <td class="px-5 py-2 font-mono text-gray-700 font-medium"><?= h($row['name']) ?></td>
                    <td class="px-5 py-2 font-mono text-blue-700 font-semibold"><?= h($row['setting']) ?></td>
                    <td class="px-5 py-2 text-gray-400"><?= h($row['unit'] ?? '') ?></td>
                    <td class="px-5 py-2">
                        <span class="px-1.5 py-0.5 rounded text-xs
                            <?= $row['source']==='default' ? 'bg-gray-100 text-gray-500'
                                : ($row['source']==='configuration file' ? 'bg-blue-100 text-blue-600'
                                : 'bg-green-100 text-green-600') ?>">
                            <?= h($row['source']) ?>
                        </span>
                    </td>
                    <td class="px-5 py-2 text-gray-500"><?= h($row['context']) ?></td>
                    <td class="px-5 py-2 text-gray-400 max-w-xs"><?= h($row['short_desc'] ?? '') ?></td>
                    <td class="px-3 py-2 text-right">
                        <?php if ($editable): ?>
                        <button @click="open = !open"
                                :class="open ? 'text-blue-600' : 'text-gray-400 hover:text-blue-600'"
                                class="transition-colors" title="Edit">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <!-- Edit row -->
                <?php if ($editable): ?>
                <tr x-show="open" x-cloak class="bg-blue-50/40">
                    <td class="px-5 py-3 font-mono text-gray-700 font-medium align-top pt-3"><?= h($row['name']) ?></td>
                    <td colspan="5" class="px-5 py-3">
                        <form method="POST" action="index.php" class="flex flex-wrap items-center gap-2">
                            <input type="hidden" name="action"   value="set_config">
                            <input type="hidden" name="cfg_name" value="<?= h($row['name']) ?>">
                            <?php if ($row['vartype'] === 'bool'): ?>
                            <select name="cfg_value"
                                    class="border border-gray-300 rounded-lg px-2 py-1 text-xs focus:outline-none focus:border-blue-500 bg-white">
                                <option value="on"  <?= $row['setting']==='on'  ?'selected':'' ?>>on</option>
                                <option value="off" <?= $row['setting']==='off' ?'selected':'' ?>>off</option>
                            </select>
                            <?php elseif ($row['vartype'] === 'enum' && $enumVals): ?>
                            <select name="cfg_value"
                                    class="border border-gray-300 rounded-lg px-2 py-1 text-xs focus:outline-none focus:border-blue-500 bg-white">
                                <?php foreach ($enumVals as $ev): ?>
                                <option value="<?= h(trim($ev)) ?>" <?= trim($ev)===$row['setting']?'selected':'' ?>><?= h(trim($ev)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php elseif (in_array($row['vartype'], ['integer','real'])): ?>
                            <input type="number" name="cfg_value" value="<?= h($row['setting']) ?>"
                                   <?= $row['min_val']!==null?'min="'.h($row['min_val']).'"':'' ?>
                                   <?= $row['max_val']!==null?'max="'.h($row['max_val']).'"':'' ?>
                                   step="<?= $row['vartype']==='real'?'any':'1' ?>"
                                   class="border border-gray-300 rounded-lg px-2 py-1 text-xs font-mono w-36 focus:outline-none focus:border-blue-500">
                            <?php else: ?>
                            <input type="text" name="cfg_value" value="<?= h($row['setting']) ?>"
                                   class="border border-gray-300 rounded-lg px-2 py-1 text-xs font-mono w-56 focus:outline-none focus:border-blue-500">
                            <?php endif; ?>
                            <?php if ($row['unit']): ?>
                            <span class="text-gray-400"><?= h($row['unit']) ?></span>
                            <?php endif; ?>
                            <button type="submit"
                                    class="bg-blue-600 hover:bg-blue-700 text-white text-xs px-3 py-1 rounded-lg font-medium transition-colors">Save</button>
                            <button type="submit" name="cfg_reset" value="1"
                                    onclick="return confirm('Reset <?= addslashes($row['name']) ?> to default (<?= addslashes($row['boot_val']??'') ?>)?')"
                                    class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs px-3 py-1 rounded-lg transition-colors">Reset</button>
                            <button type="button" @click="open = false"
                                    class="text-gray-400 hover:text-gray-600 text-xs px-2 py-1 transition-colors">Cancel</button>
                            <?php if ($row['context'] === 'postmaster'): ?>
                            <span class="text-amber-600 text-xs ml-1">⚠ Requires server restart</span>
                            <?php endif; ?>
                        </form>
                        <?php if (!empty($row['short_desc'])): ?>
                        <p class="text-gray-400 mt-1.5 text-xs"><?= h($row['short_desc']) ?></p>
                        <?php endif; ?>
                    </td>
                    <td class="px-3 py-3 align-top"></td>
                </tr>
                <?php endif; ?>
            </tbody>
            <?php endforeach; ?>
        </table>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>
