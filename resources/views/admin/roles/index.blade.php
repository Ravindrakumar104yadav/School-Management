<x-admin-layout title="Roles and permissions">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">Settings <span class="px-1 text-slate-300">/</span> User management</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900">Roles</h1>
            <p class="mt-1 text-sm text-slate-500">Manage roles and control access to school management features.</p>
        </div>
        @can('roles.create')<a href="{{ route('admin.roles.create') }}" class="rounded-md bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Create role</a>@endcan
    </div>

    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
            <div><h2 class="text-sm font-semibold text-slate-900">Role list</h2><p class="mt-0.5 text-xs text-slate-500">{{ $roles->count() }} role{{ $roles->count() === 1 ? '' : 's' }} configured</p></div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[620px] text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Name</th><th class="px-5 py-3">Permissions</th><th class="px-5 py-3">Assigned users</th><th class="px-5 py-3 text-right">Actions</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($roles as $role)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-4"><div class="font-semibold text-slate-900">{{ $role->name }}</div>@if($role->name === 'Admin')<span class="mt-1 inline-flex rounded bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-700">Protected</span>@endif</td>
                            <td class="px-5 py-4"><span class="text-slate-700">{{ $role->permissions_count ?? $role->permissions->count() }}</span><span class="text-slate-500"> permission{{ ($role->permissions_count ?? $role->permissions->count()) === 1 ? '' : 's' }}</span></td>
                            <td class="px-5 py-4 text-slate-600">{{ $role->users_count }} user{{ $role->users_count === 1 ? '' : 's' }}</td>
                            <td class="px-5 py-4"><div class="flex justify-end gap-4">
                                @can('roles.update')@if ($role->name !== 'Admin')<a href="{{ route('admin.roles.edit', $role) }}" class="font-medium text-indigo-700 hover:text-indigo-900">Edit</a>@endif @endcan
                                @can('roles.delete')@if ($role->name !== 'Admin' && $role->users_count === 0)<form method="POST" action="{{ route('admin.roles.destroy', $role) }}" onsubmit="return confirm('Delete this role?')">@csrf @method('DELETE')<button class="font-medium text-red-600 hover:text-red-800">Delete</button></form>@endif @endcan
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-12 text-center text-sm text-slate-500">No roles have been configured.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>
