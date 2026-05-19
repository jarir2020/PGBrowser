<?php
try {
    $info  = DB::getServerInfo();
    $dbs   = DB::getDatabases();
    $conns = DB::getActiveConnections();
    $err   = null;
} catch (Exception $e) {
    $info = $dbs = $conns = [];
    $err  = $e->getMessage();
}
?>
<div class="p-6 space-y-6 max-w-7xl mx-auto">

    <!-- Header -->
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold text-gray-800">Dashboard</h1>
        <span class="text-xs text-gray-400"><?= date('D, M j Y  H:i:s') ?></span>
    </div>

    <?php if ($flash): ?>
    <div class="px-4 py-3 rounded-xl text-sm <?= $flash['type']==='error' ? 'bg-red-100 border border-red-300 text-red-700' : 'bg-green-100 border border-green-300 text-green-700' ?>">
        <?= h($flash['msg']) ?>
    </div>
    <?php endif; ?>

    <?php if ($err): ?>
    <div class="bg-red-50 border border-red-300 text-red-700 px-4 py-3 rounded-xl text-sm">
        <strong>Connection failed:</strong> <?= h($err) ?>
    </div>
    <?php else: ?>

    <!-- Stat cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <?php
        $cards = [
            ['label'=>'Databases',         'value'=>$info['dbCount']??0,   'color'=>'blue',   'icon'=>'M4 7v10c0 2 1.5 3 3.5 3s3.5-1 3.5-3V7c0-2-1.5-3-3.5-3S4 5 4 7z'],
            ['label'=>'Active Connections','value'=>$info['connCount']??0, 'color'=>'green',  'icon'=>'M13 10V3L4 14h7v7l9-11h-7z'],
            ['label'=>'Host',              'value'=>PG_HOST.':'.PG_PORT,   'color'=>'purple', 'icon'=>'M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2'],
            ['label'=>'Uptime',            'value'=>$info['uptime']??'—',  'color'=>'orange', 'icon'=>'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
        ];
        $clr = ['blue'=>['bg-blue-50','text-blue-600'],'green'=>['bg-green-50','text-green-600'],'purple'=>['bg-purple-50','text-purple-600'],'orange'=>['bg-orange-50','text-orange-600']];
        foreach ($cards as $c): [$bg,$tc] = $clr[$c['color']]; ?>
        <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-200 flex items-center gap-3">
            <div class="<?= $bg ?> rounded-xl p-2.5">
                <svg class="w-5 h-5 <?= $tc ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $c['icon'] ?>"/>
                </svg>
            </div>
            <div>
                <p class="text-xs text-gray-400"><?= $c['label'] ?></p>
                <p class="font-bold text-gray-800 text-sm leading-tight"><?= h($c['value']) ?></p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Version -->
    <?php if (!empty($info['version'])): ?>
    <div class="bg-slate-800 text-blue-300 rounded-xl px-4 py-2.5 text-xs font-mono truncate">
        <?= h($info['version']) ?>
    </div>
    <?php endif; ?>

    <?php
    // Build chart data — parse size strings to bytes for Chart.js
    $chartLabels = [];
    $chartBytes  = [];
    foreach ($dbs as $d) {
        if (empty($d['size'])) continue;
        $chartLabels[] = $d['datname'];
        preg_match('/([\d.]+)\s*(\w+)?/', $d['size'], $m);
        $num  = (float)($m[1] ?? 0);
        $unit = strtolower($m[2] ?? '');
        $mult = match(true) {
            str_starts_with($unit,'g') => 1073741824,
            str_starts_with($unit,'m') => 1048576,
            str_starts_with($unit,'k') => 1024,
            default                    => 1,
        };
        $chartBytes[] = round($num * $mult);
    }
    ?>
    <?php if (count($chartLabels) > 1): ?>
    <!-- DB size chart -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
        <h2 class="font-semibold text-gray-700 text-sm mb-3">Database Sizes</h2>
        <div class="relative" style="height:180px">
            <canvas id="dbSizeChart"></canvas>
        </div>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const ctx = document.getElementById('dbSizeChart');
        if (!ctx || typeof Chart === 'undefined') return;
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($chartLabels) ?>,
                datasets: [{
                    label: 'Size (bytes)',
                    data: <?= json_encode($chartBytes) ?>,
                    backgroundColor: 'rgba(59,130,246,0.7)',
                    borderColor: 'rgba(59,130,246,1)',
                    borderWidth: 1,
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => {
                                const b = ctx.parsed.y;
                                if (b >= 1073741824) return (b/1073741824).toFixed(2) + ' GB';
                                if (b >= 1048576)    return (b/1048576).toFixed(2) + ' MB';
                                if (b >= 1024)       return (b/1024).toFixed(2) + ' kB';
                                return b + ' bytes';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (v) => {
                                if (v >= 1073741824) return (v/1073741824).toFixed(1)+'G';
                                if (v >= 1048576)    return (v/1048576).toFixed(1)+'M';
                                if (v >= 1024)       return (v/1024).toFixed(1)+'k';
                                return v;
                            },
                            font: { size: 10 }
                        },
                        grid: { color: 'rgba(0,0,0,0.05)' }
                    },
                    x: { ticks: { font: { size: 11 } }, grid: { display: false } }
                }
            }
        });
    });
    </script>
    <?php endif; ?>

    <!-- Databases table -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-200 flex items-center justify-between">
            <h2 class="font-semibold text-gray-700 text-sm">Databases (<?= count($dbs) ?>)</h2>
            <a href="<?= url('databases') ?>" class="text-blue-600 text-xs hover:underline">Manage →</a>
        </div>
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50 text-left text-xs text-gray-500 uppercase tracking-wide">
                    <th class="px-5 py-3">Name</th>
                    <th class="px-5 py-3">Owner</th>
                    <th class="px-5 py-3">Encoding</th>
                    <th class="px-5 py-3">Size</th>
                    <th class="px-5 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($dbs as $d): ?>
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-5 py-2.5">
                        <a href="<?= url('tables', ['db' => $d['datname']]) ?>"
                           class="text-blue-600 font-medium hover:underline"><?= h($d['datname']) ?></a>
                    </td>
                    <td class="px-5 py-2.5 text-gray-500"><?= h($d['owner']) ?></td>
                    <td class="px-5 py-2.5 text-gray-500"><?= h($d['encoding']) ?></td>
                    <td class="px-5 py-2.5 text-gray-500"><?= h($d['size']) ?></td>
                    <td class="px-5 py-2.5 space-x-2">
                        <a href="<?= url('query', ['db' => $d['datname']]) ?>" class="text-indigo-600 text-xs hover:underline">Query</a>
                        <a href="<?= url('tables', ['db' => $d['datname']]) ?>" class="text-green-600 text-xs hover:underline">Browse</a>
                        <a href="<?= url('export', ['db' => $d['datname']]) ?>" class="text-gray-500 text-xs hover:underline">Export</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Active connections -->
    <?php if ($conns): ?>
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-200">
            <h2 class="font-semibold text-gray-700 text-sm">Active Connections (<?= count($conns) ?>)</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead>
                    <tr class="bg-gray-50 text-left text-gray-500 uppercase tracking-wide">
                        <th class="px-4 py-2.5">PID</th>
                        <th class="px-4 py-2.5">User</th>
                        <th class="px-4 py-2.5">Database</th>
                        <th class="px-4 py-2.5">State</th>
                        <th class="px-4 py-2.5">Duration</th>
                        <th class="px-4 py-2.5">Query</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($conns as $c): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-2 font-mono"><?= h($c['pid']) ?></td>
                        <td class="px-4 py-2"><?= h($c['usename']) ?></td>
                        <td class="px-4 py-2"><?= h($c['datname']) ?></td>
                        <td class="px-4 py-2">
                            <span class="px-2 py-0.5 rounded-full <?= $c['state']==='active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' ?>">
                                <?= h($c['state'] ?? 'idle') ?>
                            </span>
                        </td>
                        <td class="px-4 py-2 font-mono"><?= h($c['duration'] ?? '') ?></td>
                        <td class="px-4 py-2 font-mono text-gray-400 max-w-xs truncate"><?= h($c['query_preview'] ?? '') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>
