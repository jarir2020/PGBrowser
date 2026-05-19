<?php
$db      = currentDb();
$lastSql = $_SESSION['pgb_last_sql'] ?? '';
$history = $_SESSION['pgb_history']  ?? [];
$results = null;
$execErr = null;
$execTime = null;
$rowsAffected = 0;

if (isset($_GET['run']) && $lastSql && ($_SESSION['pgb_query_db'] ?? '') === $db) {
    $t0 = microtime(true);
    try {
        $pdo  = DB::pdo($db);
        $stmt = $pdo->query($lastSql);
        $execTime = round((microtime(true) - $t0) * 1000, 2);
        if ($stmt) {
            $results      = $stmt->fetchAll();
            $rowsAffected = $stmt->rowCount();
        } else {
            $results = [];
        }
    } catch (Exception $e) {
        $execErr  = $e->getMessage();
        $execTime = round((microtime(true) - $t0) * 1000, 2);
    }
    unset($_SESSION['pgb_query_db']);
}

try { $schemas = DB::getSchemas($db); } catch (Exception $e) { $schemas = []; }
try { $qtables = DB::getTables($db);  } catch (Exception $e) { $qtables = []; }
?>
<div class="p-6 max-w-7xl mx-auto space-y-5">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold text-gray-800">Query Editor — <span class="text-blue-600"><?= h($db) ?></span></h1>
    </div>

    <?php if ($flash): ?>
    <div class="px-4 py-3 rounded-xl text-sm <?= $flash['type']==='error' ? 'bg-red-100 border border-red-300 text-red-700' : 'bg-green-100 border border-green-300 text-green-700' ?>">
        <?= h($flash['msg']) ?>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-5">
        <!-- Editor + Results -->
        <div class="lg:col-span-3 space-y-4">
            <form id="queryForm" method="POST" action="index.php" class="space-y-3">
                <input type="hidden" name="action" value="execute_query">
                <input type="hidden" name="db"     value="<?= h($db) ?>">
                <input type="hidden" name="sql"    id="sqlHidden" value="<?= h($lastSql) ?>">
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="px-4 py-2 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                        <span class="text-xs text-gray-500 font-medium uppercase tracking-wide">SQL</span>
                        <div class="flex gap-2 items-center">
                            <span class="text-xs text-gray-400">Ctrl+Enter to run</span>
                            <button type="button" id="clearBtn"
                                    class="text-xs text-gray-400 hover:text-gray-600">Clear</button>
                        </div>
                    </div>
                    <!-- Ace Editor mounts here -->
                    <div id="sqlEditor" class="w-full" style="min-height:200px;height:auto"></div>
                </div>
                <div class="flex items-center gap-3">
                    <button type="submit"
                            class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-5 py-2 rounded-xl text-sm transition-colors flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Execute
                    </button>
                    <?php if ($execTime !== null): ?>
                    <span class="text-xs text-gray-500 ml-auto">
                        <?= $execTime ?>ms
                        <?php if ($execErr === null): ?>· <?= number_format(count($results ?? [])) ?> rows<?php endif; ?>
                    </span>
                    <?php endif; ?>
                </div>
            </form>

            <?php if ($execErr): ?>
            <div class="bg-red-50 border border-red-300 text-red-700 px-4 py-3 rounded-xl text-sm font-mono whitespace-pre-wrap">
                <?= h($execErr) ?>
            </div>
            <?php endif; ?>

            <?php if ($results !== null && $execErr === null): ?>
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-4 py-2.5 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                    <span class="text-xs text-gray-500 font-medium uppercase tracking-wide">
                        Results — <?= number_format(count($results)) ?> rows
                        <?php if ($rowsAffected > 0 && count($results) === 0): ?>
                        (<?= $rowsAffected ?> rows affected)
                        <?php endif; ?>
                    </span>
                </div>
                <?php if (empty($results)): ?>
                <div class="px-5 py-6 text-center text-gray-400 text-sm">Query executed successfully. No rows returned.</div>
                <?php else: ?>
                <div class="overflow-auto max-h-96">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="bg-gray-50 text-left text-gray-500 uppercase tracking-wide sticky top-0">
                                <?php foreach (array_keys($results[0]) as $col): ?>
                                <th class="px-3 py-2 font-medium whitespace-nowrap"><?= h($col) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($results as $row): ?>
                            <tr class="hover:bg-gray-50">
                                <?php foreach ($row as $v): ?>
                                <td class="px-3 py-1.5 font-mono max-w-xs">
                                    <?php if ($v === null): ?><span class="text-gray-300 italic">NULL</span>
                                    <?php elseif (strlen((string)$v) > 80): ?>
                                    <span data-tippy-content="<?= h($v) ?>" data-tippy-theme="pgb" class="cursor-help"><?= h(mb_substr((string)$v,0,80)) ?>…</span>
                                    <?php else: ?><?= h((string)$v) ?><?php endif; ?>
                                </td>
                                <?php endforeach; ?>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Sidebar -->
        <div class="space-y-4">
            <!-- Query History -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="text-xs font-semibold text-gray-600 uppercase tracking-wide">History</h3>
                    <?php if ($history): ?>
                    <a href="<?= url('query', ['db' => $db, 'clear_history' => 1]) ?>"
                       class="text-xs text-gray-400 hover:text-red-500">Clear</a>
                    <?php endif; ?>
                </div>
                <div class="divide-y divide-gray-100 max-h-72 overflow-y-auto">
                    <?php if (empty($history)): ?>
                    <div class="px-4 py-3 text-xs text-gray-400">No history yet</div>
                    <?php else: foreach ($history as $h_item): ?>
                    <div class="px-3 py-2 hover:bg-gray-50 cursor-pointer"
                         onclick="loadSql(<?= json_encode($h_item['sql']) ?>)">
                        <div class="text-gray-400 text-xs mb-1"><?= h($h_item['ts']) ?> · <?= h($h_item['db']) ?></div>
                        <pre class="text-xs overflow-hidden max-h-12"><code class="language-sql"><?= h(mb_substr($h_item['sql'],0,120)) ?></code></pre>
                    </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <!-- Tables quick reference -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                <div class="px-4 py-3 border-b border-gray-200">
                    <h3 class="text-xs font-semibold text-gray-600 uppercase tracking-wide">Tables</h3>
                </div>
                <div class="divide-y divide-gray-100 max-h-64 overflow-y-auto">
                    <?php foreach ($qtables as $qt): ?>
                    <div class="px-3 py-1.5 hover:bg-gray-50 cursor-pointer text-xs font-mono text-gray-600"
                         onclick="loadSql('SELECT * FROM public.<?= addslashes($qt['table_name']) ?> LIMIT 100;')">
                        <?= h($qt['table_name']) ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (isset($_GET['clear_history'])) { $_SESSION['pgb_history'] = []; redirect(url('query', ['db' => $db])); } ?>

<!-- Ace Editor -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/ace/1.32.9/ace.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/ace/1.32.9/mode-sql.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/ace/1.32.9/theme-monokai.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/ace/1.32.9/ext-language_tools.min.js"></script>
<script>
(function() {
    const editor = ace.edit('sqlEditor');
    editor.setTheme('ace/theme/monokai');
    editor.session.setMode('ace/mode/sql');
    editor.setValue(<?= json_encode($lastSql ?: 'SELECT * FROM public. LIMIT 100;') ?>, -1);
    editor.setOptions({
        enableBasicAutocompletion: true,
        enableLiveAutocompletion: false,
        fontSize: '13px',
        showPrintMargin: false,
        minLines: 8,
        maxLines: 20,
        wrap: false,
    });

    // Ctrl+Enter to run
    editor.commands.addCommand({
        name: 'runQuery',
        bindKey: { win: 'Ctrl-Enter', mac: 'Cmd-Enter' },
        exec: () => submitQuery(),
    });

    function submitQuery() {
        document.getElementById('sqlHidden').value = editor.getValue();
        document.getElementById('queryForm').submit();
    }

    document.getElementById('queryForm').addEventListener('submit', () => {
        document.getElementById('sqlHidden').value = editor.getValue();
    });

    document.getElementById('clearBtn').addEventListener('click', () => {
        editor.setValue('', -1);
        editor.focus();
    });

    window.loadSql = (sql) => {
        editor.setValue(sql, -1);
        editor.focus();
    };
})();
</script>

<script>
// Tippy on result cells
document.addEventListener('DOMContentLoaded', () => {
    if (typeof tippy !== 'undefined') {
        tippy('[data-tippy-content]', { theme: 'pgb', placement: 'top', arrow: true });
        if (typeof Prism !== 'undefined') Prism.highlightAll();
    }
});
</script>
