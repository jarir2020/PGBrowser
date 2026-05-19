<?php
$_lFlash = getFlash();
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PG Browser — Login</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-950 flex items-center justify-center p-4">
<div class="w-full max-w-sm">
    <div class="text-center mb-8">
        <svg class="w-14 h-14 text-blue-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                  d="M4 7v10c0 2 1.5 3 3.5 3s3.5-1 3.5-3V7c0-2-1.5-3-3.5-3S4 5 4 7zm9 0v10c0 2 1.5 3 3.5 3s3.5-1 3.5-3V7c0-2-1.5-3-3.5-3S13 5 13 7z"/>
        </svg>
        <h1 class="text-2xl font-bold text-white tracking-tight">PG Browser</h1>
        <p class="text-slate-400 text-sm mt-1">PostgreSQL Database Manager</p>
    </div>

    <?php if ($_lFlash): ?>
    <div class="mb-4 px-4 py-3 rounded-xl text-sm
        <?= $_lFlash['type'] === 'error'
            ? 'bg-red-500/15 border border-red-500/50 text-red-300'
            : 'bg-green-500/15 border border-green-500/50 text-green-300' ?>">
        <?= h($_lFlash['msg']) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="index.php"
          class="bg-slate-800/80 backdrop-blur rounded-2xl p-7 shadow-2xl border border-slate-700/60 space-y-5">
        <input type="hidden" name="action" value="login">
        <div>
            <label class="block text-sm text-slate-400 mb-1.5">Username</label>
            <input type="text" name="username" autofocus autocomplete="username" required
                   class="w-full bg-slate-700/80 border border-slate-600 text-white rounded-xl px-4 py-2.5 text-sm
                          focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition">
        </div>
        <div>
            <label class="block text-sm text-slate-400 mb-1.5">Password</label>
            <input type="password" name="password" autocomplete="current-password" required
                   class="w-full bg-slate-700/80 border border-slate-600 text-white rounded-xl px-4 py-2.5 text-sm
                          focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition">
        </div>
        <button type="submit"
                class="w-full bg-blue-600 hover:bg-blue-500 active:bg-blue-700 text-white font-semibold py-2.5 rounded-xl transition-colors text-sm">
            Sign In
        </button>
    </form>
</div>
</body>
</html>
