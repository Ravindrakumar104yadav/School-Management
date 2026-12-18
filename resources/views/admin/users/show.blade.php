<x-admin-layout title="User details">
    <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-sm font-semibold text-indigo-700">Administration</p><h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">User details</h1></div>
        @can('users.update')<a href="{{ route('admin.users.edit', $user) }}" class="rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white">Edit user</a>@endcan
    </div>
    <dl class="grid max-w-3xl gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:grid-cols-2">
        <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Name</dt><dd class="mt-1 font-medium">{{ $user->name }}</dd></div>
        <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Email</dt><dd class="mt-1 font-medium">{{ $user->email }}</dd></div>
        <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Phone</dt><dd class="mt-1 font-medium">{{ $user->phone ?: '—' }}</dd></div>
        <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Role</dt><dd class="mt-1 font-medium">{{ $user->getRoleNames()->join(', ') ?: 'Not assigned' }}</dd></div>
        <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</dt><dd class="mt-1 font-medium">{{ $user->is_active ? 'Active' : 'Inactive' }}</dd></div>
        <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Created</dt><dd class="mt-1 font-medium">{{ $user->created_at?->format('M j, Y') }}</dd></div>
    </dl>
</x-admin-layout>
