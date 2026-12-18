<x-admin-layout title="User management">
    <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-sm font-semibold text-indigo-700">Administration</p><h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">User management</h1><p class="mt-2 text-sm text-slate-500">Manage sign-in accounts and their access.</p></div>
        @can('users.create')<a href="{{ route('admin.users.create') }}" class="rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800">Add user</a>@endcan
    </div>
    <form method="GET" class="mb-4 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-[1fr_200px_160px_auto]">
        <input name="search" value="{{ $filters['search'] }}" placeholder="Search name or email" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <select name="role" class="rounded-xl border border-slate-300 px-3 py-2 text-sm"><option value="">All roles</option>@foreach ($roles as $role)<option value="{{ $role->name }}" @selected($filters['role'] === $role->name)>{{ $role->name }}</option>@endforeach</select>
        <select name="status" class="rounded-xl border border-slate-300 px-3 py-2 text-sm"><option value="">All statuses</option><option value="active" @selected($filters['status'] === 'active')>Active</option><option value="inactive" @selected($filters['status'] === 'inactive')>Inactive</option></select>
        <button class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold">Filter</button>
    </form>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Name</th><th class="px-5 py-3">Email</th><th class="px-5 py-3">Role</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Actions</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        <tr>
                            <td class="px-5 py-4 font-semibold text-slate-900">{{ $user->name }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $user->email }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $user->getRoleNames()->join(', ') ?: 'No role' }}</td>
                            <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $user->is_active ? 'bg-green-50 text-green-800' : 'bg-slate-100 text-slate-600' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="px-5 py-4"><div class="flex items-center gap-3">
                                <a class="font-semibold text-slate-700 hover:underline" href="{{ route('admin.users.show', $user) }}">Details</a>
                                @can('users.update')<a class="font-semibold text-indigo-700 hover:underline" href="{{ route('admin.users.edit', $user) }}">Edit</a>@endcan
                                @can('users.delete')<form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Delete this account?')">@csrf @method('DELETE')<button class="font-semibold text-red-700 hover:underline">Delete</button></form>@endcan
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center text-slate-500">No users found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $users->links() }}</div>
    </div>
</x-admin-layout>
