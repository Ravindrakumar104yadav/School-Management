<x-admin-layout title="School settings">
    <div class="mb-7">
        <p class="text-sm font-semibold text-indigo-700">Configuration</p>
        <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">School settings</h1>
        <p class="mt-2 text-sm text-slate-500">Manage the school identity and basic display preferences.</p>
    </div>
    <form method="POST" action="{{ route('admin.school-settings.update') }}" class="max-w-3xl space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">@csrf @method('PUT')
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="text-sm font-medium sm:col-span-2">School name<input name="name" value="{{ old('name', $school->name) }}" required maxlength="255" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
            <label class="text-sm font-medium sm:col-span-2">Address<textarea name="address" rows="3" maxlength="255" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5">{{ old('address', $school->address) }}</textarea></label>
            <label class="text-sm font-medium">Phone<input name="phone" value="{{ old('phone', $school->phone) }}" maxlength="32" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
            <label class="text-sm font-medium">Email<input type="email" name="email" value="{{ old('email', $school->email) }}" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
            <label class="text-sm font-medium">Timezone<input name="timezone" value="{{ old('timezone', $settings['timezone'] ?? config('app.timezone')) }}" list="timezones" required class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5"><datalist id="timezones"><option value="Asia/Kolkata"><option value="UTC"><option value="Asia/Dubai"><option value="Europe/London"></datalist></label>
            <label class="text-sm font-medium">Date format<select name="date_format" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5">@foreach (['Y-m-d' => 'YYYY-MM-DD', 'd/m/Y' => 'DD/MM/YYYY', 'm/d/Y' => 'MM/DD/YYYY'] as $value => $label)<option value="{{ $value }}" @selected(old('date_format', $settings['date_format'] ?? 'd/m/Y') === $value)>{{ $label }}</option>@endforeach</select></label>
            <label class="text-sm font-medium">Currency code<input name="currency" value="{{ old('currency', $settings['currency'] ?? 'INR') }}" required minlength="3" maxlength="3" pattern="[A-Za-z]{3}" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2.5 uppercase"></label>
        </div>
        <button class="rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800">Save school settings</button>
    </form>
</x-admin-layout>
