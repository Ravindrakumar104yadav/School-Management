<x-admin-layout :title="$role->exists ? 'Edit role' : 'Create role'">
    <div class="mb-7"><p class="text-sm font-semibold text-indigo-700">Access control</p><h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">{{ $role->exists ? 'Edit role' : 'Create role' }}</h1></div>
    <form method="POST" action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}" class="max-w-4xl space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf @if ($role->exists) @method('PUT') @endif
        <label class="block max-w-lg text-sm font-medium">Role name<input name="name" value="{{ old('name', $role->name) }}" required maxlength="125" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
        <fieldset><legend class="mb-3 text-sm font-semibold">Permissions</legend><div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($permissions as $permission)
                <label class="flex items-center gap-2 rounded-xl border border-slate-200 p-3 text-sm text-slate-700"><input type="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked(in_array($permission->name, old('permissions', $role->permissions->pluck('name')->all()), true)) class="size-4 rounded border-slate-300 text-indigo-700">{{ $permission->name }}</label>
            @endforeach
        </div></fieldset>
        <div class="flex gap-3"><button class="rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white">Save role</button><a href="{{ route('admin.roles.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold">Cancel</a></div>
    </form>
</x-admin-layout>
