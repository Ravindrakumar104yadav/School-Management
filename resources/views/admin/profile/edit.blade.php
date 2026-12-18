<x-admin-layout title="My profile">
    <div class="mb-7">
        <p class="text-sm font-semibold text-indigo-700">Account</p>
        <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">My profile</h1>
    </div>
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold">Profile details</h2>
            <p class="mt-1 text-sm text-slate-500">Assigned role: {{ $user->getRoleNames()->join(', ') ?: 'Not assigned' }}</p>
            <form method="POST" action="{{ route('profile.update') }}" class="mt-5 space-y-4">@csrf @method('PUT')
                <label class="block text-sm font-medium">Name<input name="name" value="{{ old('name', $user->name) }}" required maxlength="255" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
                <label class="block text-sm font-medium">Email<input type="email" name="email" value="{{ old('email', $user->email) }}" required class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
                <label class="block text-sm font-medium">Phone<input name="phone" value="{{ old('phone', $user->phone) }}" maxlength="32" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
                <label class="block text-sm font-medium">Current password <span class="font-normal text-slate-500">(required to save profile changes)</span><input type="password" name="current_password" required autocomplete="current-password" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
                <button class="rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white">Save profile</button>
            </form>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold">Change password</h2>
            <form method="POST" action="{{ route('profile.password.update') }}" class="mt-5 space-y-4">@csrf @method('PUT')
                <label class="block text-sm font-medium">Current password<input type="password" name="current_password" required autocomplete="current-password" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
                <label class="block text-sm font-medium">New password<input type="password" name="password" required minlength="12" autocomplete="new-password" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
                <label class="block text-sm font-medium">Confirm new password<input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
                <button class="rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white">Update password</button>
            </form>
        </section>
    </div>
</x-admin-layout>
