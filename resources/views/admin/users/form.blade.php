<form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="max-w-3xl space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    @csrf
    @if ($user->exists) @method('PUT') @endif
    <div class="grid gap-4 sm:grid-cols-2">
        <label class="text-sm font-medium">Name<input name="name" value="{{ old('name', $user->name) }}" required maxlength="255" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
        <label class="text-sm font-medium">Email<input type="email" name="email" value="{{ old('email', $user->email) }}" required class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
        <label class="text-sm font-medium">Phone<input name="phone" value="{{ old('phone', $user->phone) }}" maxlength="32" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
        <label class="text-sm font-medium">Role<select name="role" required class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5"><option value="">Choose a role</option>@foreach ($roles as $role)<option value="{{ $role->name }}" @selected(old('role', $user->getRoleNames()->first()) === $role->name)>{{ $role->name }}</option>@endforeach</select></label>
        <label class="text-sm font-medium">{{ $user->exists ? 'New password (optional)' : 'Temporary password' }}<input type="password" name="password" {{ $user->exists ? '' : 'required' }} minlength="12" autocomplete="new-password" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
        <label class="text-sm font-medium">Confirm password<input type="password" name="password_confirmation" {{ $user->exists ? '' : 'required' }} minlength="12" autocomplete="new-password" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
    </div>
    <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="size-4 rounded border-slate-300 text-indigo-700"> Account active</label>
    <div class="flex gap-3"><button class="rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white">{{ $user->exists ? 'Save changes' : 'Create user' }}</button><a href="{{ route('admin.users.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700">Cancel</a></div>
</form>
