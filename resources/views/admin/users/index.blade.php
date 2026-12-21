<x-admin-layout title="User management">
    <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-sm font-semibold text-indigo-700">Administration</p><h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">User management</h1><p class="mt-2 text-sm text-slate-500">Manage sign-in accounts and their access.</p></div>
        @can('users.create')<a href="{{ route('admin.users.create') }}" class="rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800">Add user</a>@endcan
    </div>
    <div class="mb-4 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2">
        <label class="text-sm font-medium text-slate-700">Filter by role
            <select id="users-role-filter" data-grid-filter="users" data-filter-name="role" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm js-select2" data-placeholder="All roles">
                <option value="">All roles</option>
                @foreach ($roles as $role)<option value="{{ $role->name }}">{{ $role->name }}</option>@endforeach
            </select>
        </label>
        <label class="text-sm font-medium text-slate-700">Filter by status
            <select id="users-status-filter" data-grid-filter="users" data-filter-name="status" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <option value="">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option>
            </select>
        </label>
    </div>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table id="users-table" data-data-grid data-grid-name="users" data-source="{{ route('admin.users.index') }}" class="w-full min-w-[700px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th data-grid-column="name" class="px-5 py-3">Name</th><th data-grid-column="email" class="px-5 py-3">Email</th><th data-grid-column="role" data-searchable="false" data-orderable="false" class="px-5 py-3">Role</th><th data-grid-column="status_label" data-grid-name="is_active" data-searchable="false" data-renderer="status" class="px-5 py-3">Status</th><th data-grid-column="created_at" data-searchable="false" class="px-5 py-3">Created</th><th data-grid-column="actions" data-searchable="false" data-orderable="false" class="px-5 py-3">Actions</th></tr></thead>
                <tbody class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
    </div>
</x-admin-layout>
