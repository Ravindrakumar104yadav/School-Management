<x-admin-layout :title="$role->exists ? 'Edit role' : 'Create role'">
    @php
        $selectedPermissions = old('permissions', $role->permissions->pluck('name')->all());
        $isAllSelected = count($selectedPermissions) === $permissions->count() && $permissions->isNotEmpty();
        $permissionGroups = $permissions->groupBy(fn ($permission) => str($permission->name)->before('.')->replace('-', ' ')->title()->toString());
    @endphp

    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <a href="{{ route('admin.roles.index') }}" class="text-sm font-medium text-slate-500 hover:text-indigo-700">Settings <span class="px-1 text-slate-300">/</span> Roles</a>
            <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">{{ $role->exists ? 'Edit role' : 'Create role' }}</h1>
            <p class="mt-1 text-sm text-slate-500">Choose which areas and actions this role can access.</p>
        </div>
    </div>

    <form method="POST" action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}" class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        @csrf @if ($role->exists) @method('PUT') @endif
        <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
            <label class="block max-w-xl text-sm font-medium text-slate-700">Role name
                <input name="name" value="{{ old('name', $role->name) }}" required maxlength="125" placeholder="e.g. Academic Coordinator" class="mt-1.5 block w-full rounded-md border border-slate-300 px-3 py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
            </label>
        </div>

        <section class="border-b border-slate-200 px-5 py-5 sm:px-6" aria-labelledby="permission-mode-heading">
            <div class="mb-3">
                <h2 id="permission-mode-heading" class="text-sm font-semibold text-slate-900">Permissions</h2>
                <p class="mt-1 text-xs text-slate-500">Give this role every permission or choose access by area.</p>
            </div>
            <div class="grid max-w-2xl gap-3 sm:grid-cols-2">
                <label class="flex cursor-pointer items-start gap-3 rounded-md border border-slate-200 p-3 hover:border-indigo-300">
                    <input type="radio" name="permission_mode" value="custom" @checked(old('permission_mode', $isAllSelected ? 'all' : 'custom') === 'custom') class="mt-0.5 size-4 border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span><span class="block text-sm font-medium text-slate-800">Custom access</span><span class="mt-0.5 block text-xs text-slate-500">Select the permissions this role needs.</span></span>
                </label>
                <label class="flex cursor-pointer items-start gap-3 rounded-md border border-slate-200 p-3 hover:border-indigo-300">
                    <input type="radio" name="permission_mode" value="all" @checked(old('permission_mode', $isAllSelected ? 'all' : 'custom') === 'all') class="mt-0.5 size-4 border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span><span class="block text-sm font-medium text-slate-800">All permissions</span><span class="mt-0.5 block text-xs text-slate-500">Allow every available action in the system.</span></span>
                </label>
            </div>
        </section>

        <div id="role-permission-groups" class="divide-y divide-slate-200">
            @foreach ($permissionGroups as $groupName => $groupPermissions)
                <section class="px-5 py-4 sm:px-6" data-permission-group>
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-semibold text-slate-800">{{ $groupName }}</h3>
                        <label class="flex items-center gap-2 text-xs font-medium text-slate-500"><input type="checkbox" data-select-group class="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"> Select all</label>
                    </div>
                    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($groupPermissions as $permission)
                            <label class="flex min-h-10 items-center gap-2.5 rounded-md border border-slate-200 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                                <input type="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked(in_array($permission->name, $selectedPermissions, true)) class="size-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                {{ str($permission->name)->after('.')->replace('-', ' ')->title() }}
                            </label>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-3 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:px-6">
            <button class="rounded-md bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Save role</button>
            <a href="{{ route('admin.roles.index') }}" class="rounded-md border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
        </div>
    </form>

    <script>
        (() => {
            const form = document.currentScript.closest('main').querySelector('form');
            if (!form) return;
            const allMode = form.querySelector('input[name="permission_mode"][value="all"]');
            const permissionGroups = form.querySelector('#role-permission-groups');
            const updateMode = () => {
                permissionGroups.classList.toggle('opacity-50', allMode.checked);
                permissionGroups.querySelectorAll('input').forEach((input) => input.disabled = allMode.checked);
            };
            form.querySelectorAll('input[name="permission_mode"]').forEach((input) => input.addEventListener('change', updateMode));
            permissionGroups.querySelectorAll('[data-permission-group]').forEach((group) => {
                const selectAll = group.querySelector('[data-select-group]');
                const boxes = [...group.querySelectorAll('input[name="permissions[]"]')];
                const sync = () => { selectAll.checked = boxes.length > 0 && boxes.every((box) => box.checked); };
                selectAll.addEventListener('change', () => boxes.forEach((box) => box.checked = selectAll.checked));
                boxes.forEach((box) => box.addEventListener('change', sync));
                sync();
            });
            updateMode();
        })();
    </script>
</x-admin-layout>
