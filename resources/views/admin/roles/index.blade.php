<x-admin-layout title="Roles and permissions">
    <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-sm font-semibold text-indigo-700">Access control</p><h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">Roles & permissions</h1><p class="mt-2 text-sm text-slate-500">Grant access by role. The Admin role is protected.</p></div>
        @can('roles.create')<a href="{{ route('admin.roles.create') }}" class="rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white">Create role</a>@endcan
    </div>
    <div class="space-y-4">
        @forelse ($roles as $role)
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div><h2 class="text-lg font-semibold text-slate-900">{{ $role->name }}</h2><p class="mt-1 text-xs text-slate-500">{{ $role->users_count }} assigned user{{ $role->users_count === 1 ? '' : 's' }}</p></div>
                    <div class="flex gap-3">
                        @can('roles.update')@if ($role->name !== 'Admin')<a href="{{ route('admin.roles.edit', $role) }}" class="font-semibold text-indigo-700 hover:underline">Edit access</a>@endif @endcan
                        @can('roles.delete')@if ($role->name !== 'Admin' && $role->users_count === 0)<form method="POST" action="{{ route('admin.roles.destroy', $role) }}" onsubmit="return confirm('Delete this role?')">@csrf @method('DELETE')<button class="font-semibold text-red-700 hover:underline">Delete</button></form>@endif @endcan
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap gap-2">@forelse ($role->permissions as $permission)<span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-700">{{ $permission->name }}</span>@empty<span class="text-xs text-slate-400">No permissions assigned</span>@endforelse</div>
            </section>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white px-5 py-12 text-center text-sm text-slate-500">No roles have been configured.</div>
        @endforelse
    </div>
</x-admin-layout>
