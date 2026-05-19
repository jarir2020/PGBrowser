<?php $pageTitle = APP_NAME . ' — ' . ucfirst($page ?? 'Dashboard'); ?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($pageTitle) ?></title>
<link rel="stylesheet" href="<?= rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\') ?>/assets/css/tailwind.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

<!-- Tippy.js -->
<link rel="stylesheet" href="https://unpkg.com/tippy.js@6/dist/tippy.css">
<!-- Prism.js SQL highlighting -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/themes/prism-tomorrow.min.css">
<!-- Tom Select -->
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.min.css" rel="stylesheet">
<!-- Flatpickr -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<style>
body { font-family: 'Inter', system-ui, sans-serif; }
.font-mono, pre, code, textarea.sql { font-family: 'JetBrains Mono', 'Fira Code', Consolas, monospace; }
.nav-active { background: rgba(255,255,255,0.12); border-left: 3px solid #60a5fa !important; color: #fff; }
.nav-item   { border-left: 3px solid transparent; transition: all .15s; }
.tab-active { border-bottom: 2px solid #3b82f6; color: #3b82f6; }
[x-cloak]   { display: none !important; }
/* HTMX loading */
.htmx-indicator { opacity:0; transition:opacity 200ms; }
.htmx-request .htmx-indicator, .htmx-request.htmx-indicator { opacity:1; }
/* Tom Select */
.ts-wrapper { min-height: unset; }
.ts-control  { border-radius: 0.75rem !important; border-color: #d1d5db !important; padding: 0.375rem 0.75rem !important; font-size: 0.875rem !important; }
.ts-control:focus-within { border-color: #3b82f6 !important; box-shadow: 0 0 0 2px rgba(59,130,246,.2) !important; }
.ts-dropdown { border-radius: 0.75rem !important; border-color: #e5e7eb !important; box-shadow: 0 4px 16px rgba(0,0,0,.1) !important; }
/* Tippy dark */
.tippy-box[data-theme~=pgb] { background:#1e293b; color:#e2e8f0; font-size:12px; font-family:'JetBrains Mono',monospace; max-width:480px; white-space:pre-wrap; word-break:break-all; }
.tippy-box[data-theme~=pgb][data-placement^=top]>.tippy-arrow::before { border-top-color:#1e293b; }
.tippy-box[data-theme~=pgb][data-placement^=bottom]>.tippy-arrow::before { border-bottom-color:#1e293b; }
/* Flatpickr */
.flatpickr-calendar { font-size: 12px; }
/* CodeMirror */
.cm-editor { border-radius: 0; font-size: 13px; }
.cm-editor.cm-focused { outline: none; }
.cm-scroller { font-family: 'JetBrains Mono','Fira Code',Consolas,monospace !important; min-height: 200px; }
/* Drag handle */
.drag-handle { cursor: grab; color: #9ca3af; }
.drag-handle:active { cursor: grabbing; }
/* Sortable ghost */
.sortable-ghost { opacity: 0.4; background: #eff6ff; }
</style>

<!-- JS libraries (defer, Alpine last so others are available) -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js" defer></script>
<script src="https://unpkg.com/@popperjs/core@2/dist/umd/popper.min.js" defer></script>
<script src="https://unpkg.com/tippy.js@6/dist/tippy-bundle.umd.min.js" defer></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/prism.min.js" defer></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/prism-sql.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.3/Sortable.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr" defer></script>
<script src="https://unpkg.com/htmx.org@2.0.3/dist/htmx.min.js" defer></script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

<script>const APP_BASE = <?= json_encode(rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\')) ?>;</script>
</head>
<body class="bg-gray-50 text-gray-900 h-full">
