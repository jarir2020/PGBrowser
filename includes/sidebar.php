<?php
$_curPage = $page ?? 'dashboard';
$_curDb   = currentDb();
try { $_dbs = DB::getDatabases(); } catch (Exception $e) { $_dbs = []; }

$_nav = [
    ['page' => 'dashboard',    'label' => 'Dashboard',    'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
    ['page' => 'databases',    'label' => 'Databases',    'icon' => 'M4 7v10c0 2 1.5 3 3.5 3s3.5-1 3.5-3V7c0-2-1.5-3-3.5-3S4 5 4 7zm9 0v10c0 2 1.5 3 3.5 3s3.5-1 3.5-3V7c0-2-1.5-3-3.5-3S13 5 13 7z'],
    ['page' => 'tables',       'label' => 'Tables',       'icon' => 'M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z'],
    ['page' => 'query',        'label' => 'Query Editor', 'icon' => 'M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4'],
    ['page' => 'import',       'label' => 'Import',       'icon' => 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12'],
    ['page' => 'export',       'label' => 'Export',       'icon' => 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4'],
    ['page' => 'users',        'label' => 'Users & Roles','icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
    ['page' => 'serverconfig', 'label' => 'Server Config','icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z'],
];
?>
<aside class="w-60 bg-slate-900 text-slate-100 flex flex-col flex-shrink-0 sticky top-0 h-screen">
    <!-- Logo -->
    <div class="px-4 py-4 border-b border-slate-700 flex items-center gap-3">
        <svg class="w-7 h-7 text-blue-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2 1.5 3 3.5 3s3.5-1 3.5-3V7c0-2-1.5-3-3.5-3S4 5 4 7zm9 0v10c0 2 1.5 3 3.5 3s3.5-1 3.5-3V7c0-2-1.5-3-3.5-3S13 5 13 7z"/>
        </svg>
        <div>
            <div class="text-sm font-bold text-white leading-tight">PG Browser</div>
            <div class="text-xs text-slate-400">PostgreSQL <?= h(PG_HOST . ':' . PG_PORT) ?></div>
        </div>
    </div>

    <!-- DB Selector -->
    <div class="px-3 py-3 border-b border-slate-700">
        <label class="text-xs text-slate-400 block mb-1 font-medium uppercase tracking-wide">Database</label>
        <select onchange="window.location = APP_BASE + '/tables/' + encodeURIComponent(this.value)"
                class="w-full bg-slate-700 text-white text-sm rounded-lg px-2 py-1.5 border border-slate-600 focus:outline-none focus:border-blue-400 cursor-pointer">
            <?php foreach ($_dbs as $d): ?>
            <option value="<?= h($d['datname']) ?>" <?= $d['datname'] === $_curDb ? 'selected' : '' ?>>
                <?= h($d['datname']) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <!-- Nav -->
    <nav class="flex-1 p-2 space-y-0.5 overflow-y-auto">
        <?php foreach ($_nav as $n):
            $active = $_curPage === $n['page'];
            $href   = url($n['page']);
            if (in_array($n['page'], ['tables','query','import','export'])) {
                $href = url($n['page'], ['db' => $_curDb]);
            }
        ?>
        <a href="<?= $href ?>"
           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm nav-item <?= $active ? 'nav-active' : 'text-slate-300 hover:bg-slate-700/60 hover:text-white' ?>">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $n['icon'] ?>"/>
            </svg>
            <span><?= $n['label'] ?></span>
        </a>
        <?php endforeach; ?>
    </nav>

    <!-- Footer -->
    <div class="p-3 border-t border-slate-700">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 bg-blue-600 rounded-full flex items-center justify-center text-white text-xs font-bold">
                    <?= strtoupper(substr($_SESSION['pgb_user'] ?? 'A', 0, 1)) ?>
                </div>
                <span class="text-sm text-slate-300 truncate"><?= h($_SESSION['pgb_user'] ?? 'admin') ?></span>
            </div>
            <form method="POST" action="<?= url('') ?>" class="inline">
                <input type="hidden" name="action" value="logout">
                <button type="submit" class="text-slate-400 hover:text-white text-xs px-2 py-1 rounded hover:bg-slate-700 transition-colors">
                    Logout
                </button>
            </form>
        </div>
    </div>
</aside>
