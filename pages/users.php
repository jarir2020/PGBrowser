<?php
try { $users = DB::getUsers(); $err = null; }
catch (Exception $e) { $users = []; $err = $e->getMessage(); }
?>
<div class="p-6 max-w-5xl mx-auto space-y-5">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-bold text-gray-800">Users & Roles</h1>
        <button onclick="openModal('createUserModal')"
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-xl transition-colors flex items-center gap-1.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
            </svg>
            New Role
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

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50 text-left text-xs text-gray-500 uppercase tracking-wide">
                    <th class="px-5 py-3">Role Name</th>
                    <th class="px-5 py-3 text-center">Superuser</th>
                    <th class="px-5 py-3 text-center">Login</th>
                    <th class="px-5 py-3 text-center">Create DB</th>
                    <th class="px-5 py-3 text-center">Create Role</th>
                    <th class="px-5 py-3">Conn Limit</th>
                    <th class="px-5 py-3">Expires</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($users as $u): ?>
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-5 py-2.5 font-medium text-gray-800 flex items-center gap-2">
                        <?php if ($u['rolcanlogin']): ?>
                        <div class="w-6 h-6 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 text-xs font-bold flex-shrink-0">
                            <?= strtoupper(substr($u['rolname'],0,1)) ?>
                        </div>
                        <?php else: ?>
                        <div class="w-6 h-6 bg-gray-100 rounded-full flex items-center justify-center text-gray-400 text-xs flex-shrink-0">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <?php endif; ?>
                        <?= h($u['rolname']) ?>
                        <?php if ($u['rolsuper']): ?>
                        <span class="px-1.5 py-0.5 bg-red-100 text-red-600 text-xs rounded">super</span>
                        <?php endif; ?>
                    </td>
                    <?php
                    $boolBadge = fn($v) => $v
                        ? '<span class="text-green-500">✓</span>'
                        : '<span class="text-gray-300">—</span>';
                    ?>
                    <td class="px-5 py-2.5 text-center"><?= $boolBadge($u['rolsuper']) ?></td>
                    <td class="px-5 py-2.5 text-center"><?= $boolBadge($u['rolcanlogin']) ?></td>
                    <td class="px-5 py-2.5 text-center"><?= $boolBadge($u['rolcreatedb']) ?></td>
                    <td class="px-5 py-2.5 text-center"><?= $boolBadge($u['rolcreaterole']) ?></td>
                    <td class="px-5 py-2.5 text-gray-500 text-sm"><?= $u['rolconnlimit'] === -1 ? '∞' : h($u['rolconnlimit']) ?></td>
                    <td class="px-5 py-2.5 text-gray-500 text-xs"><?= h($u['rolvaliduntil'] ?? '—') ?></td>
                    <td class="px-5 py-2.5 text-right space-x-2">
                        <button onclick="openChangePassModal('<?= addslashes($u['rolname']) ?>')"
                                class="text-blue-600 text-xs hover:underline">Change Pass</button>
                        <?php if ($u['rolname'] !== 'postgres'): ?>
                        <form method="POST" action="index.php" class="inline"
                              onsubmit="return confirm('Drop role \'<?= addslashes($u['rolname']) ?>\'?')">
                            <input type="hidden" name="action"  value="drop_user">
                            <input type="hidden" name="rolname" value="<?= h($u['rolname']) ?>">
                            <button type="submit" class="text-red-500 text-xs hover:underline">Drop</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Create User Modal -->
<div id="createUserModal" class="modal-backdrop hidden fixed inset-0 bg-black/50 items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <h2 class="font-bold text-gray-800">Create Role / User</h2>
            <button onclick="closeModal('createUserModal')" class="text-gray-400 hover:text-gray-600 text-xl">&times;</button>
        </div>
        <form method="POST" action="index.php" class="p-6 space-y-4">
            <input type="hidden" name="action" value="create_user">
            <div>
                <label class="block text-sm text-gray-600 mb-1">Role Name <span class="text-red-400">*</span></label>
                <input type="text" name="rolname" required pattern="[a-zA-Z_][a-zA-Z0-9_]*"
                       placeholder="my_user"
                       class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-blue-500">
            </div>
            <div>
                <label class="block text-sm text-gray-600 mb-1">Password</label>
                <input type="password" name="rolpass"
                       class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-blue-500">
            </div>
            <div class="space-y-2">
                <label class="flex items-center gap-2 text-sm text-gray-600">
                    <input type="checkbox" name="canlogin" class="rounded border-gray-300" checked>
                    Can Login
                </label>
                <label class="flex items-center gap-2 text-sm text-gray-600">
                    <input type="checkbox" name="createdb" class="rounded border-gray-300">
                    Create Databases
                </label>
                <label class="flex items-center gap-2 text-sm text-gray-600">
                    <input type="checkbox" name="superuser" class="rounded border-gray-300">
                    Superuser
                </label>
            </div>
            <div class="flex gap-2 justify-end pt-2 border-t border-gray-100">
                <button type="button" onclick="closeModal('createUserModal')"
                        class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-xl">Cancel</button>
                <button type="submit"
                        class="px-4 py-2 text-sm bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-medium">Create</button>
            </div>
        </form>
    </div>
</div>

<!-- Change Password Modal -->
<div id="changePassModal" class="modal-backdrop hidden fixed inset-0 bg-black/50 items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <h2 class="font-bold text-gray-800">Change Password</h2>
            <button onclick="closeModal('changePassModal')" class="text-gray-400 hover:text-gray-600 text-xl">&times;</button>
        </div>
        <form method="POST" action="index.php" class="p-6 space-y-4">
            <input type="hidden" name="action" value="change_password">
            <input type="hidden" name="rolname" id="cpRolname">
            <p class="text-sm text-gray-500">Changing password for: <strong id="cpRolnameLabel"></strong></p>
            <input type="password" name="newpass" required placeholder="New password"
                   class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-blue-500">
            <div class="flex gap-2 justify-end border-t border-gray-100 pt-3">
                <button type="button" onclick="closeModal('changePassModal')"
                        class="px-4 py-2 text-sm text-gray-600 hover:bg-gray-100 rounded-xl">Cancel</button>
                <button type="submit"
                        class="px-4 py-2 text-sm bg-green-600 hover:bg-green-700 text-white rounded-xl font-medium">Update</button>
            </div>
        </form>
    </div>
</div>

<script>
function openChangePassModal(rolname) {
    document.getElementById('cpRolname').value = rolname;
    document.getElementById('cpRolnameLabel').textContent = rolname;
    openModal('changePassModal');
}
</script>
