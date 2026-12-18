<x-admin-layout title="Dashboard">
    <div class="mb-7">
        <p class="text-sm font-semibold text-indigo-700">School workspace</p>
        <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950">Welcome, {{ auth()->user()->name }}</h1>
        <p class="mt-2 text-sm text-slate-600">Role: {{ auth()->user()->getRoleNames()->join(', ') ?: 'Not assigned' }}</p>
        <p class="mt-1 text-sm text-slate-500">{{ $schoolDate }}</p>
    </div>
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-900">{{ $school?->name ?? 'School setup incomplete' }}</h2>
        <p class="mt-2 text-sm text-slate-600">
            @if ($school)
                {{ $school->address ?: 'Add your school address in settings.' }}
            @else
                Add your school details to complete the foundation setup.
            @endif
        </p>
        <div class="mt-5 flex flex-wrap gap-3">
            @can('school-settings.view')
                <a href="{{ route('admin.school-settings.edit') }}" class="rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-800">Configure school</a>
            @endcan
            @can('users.view')
                <a href="{{ route('admin.users.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Manage users</a>
            @endcan
        </div>
    </section>
</x-admin-layout>
