@props(['title' => 'School Management'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · SchoolDesk</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 font-sans text-slate-800 antialiased">
    <header class="fixed inset-x-0 top-0 z-40 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-5 shadow-sm">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 font-bold text-slate-950 no-underline">
            <span class="grid size-9 place-items-center rounded-xl bg-indigo-600 text-white">S</span> SchoolDesk
        </a>
        <div class="flex items-center gap-4 text-sm">
            <a href="{{ route('profile.edit') }}" class="font-medium text-slate-700 hover:text-indigo-700">{{ auth()->user()->name }}</a>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="rounded-lg border border-slate-200 px-3 py-2 font-semibold hover:bg-slate-50">Log out</button>
            </form>
        </div>
    </header>
    <nav class="fixed inset-x-0 top-16 z-30 flex gap-1 overflow-x-auto border-b border-slate-200 bg-white px-3 py-2 text-xs md:hidden">
        @can('dashboard.view')<a href="{{ route('dashboard') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white' : 'text-slate-700 hover:bg-indigo-50' }}">Dashboard</a>@endcan
        @can('users.view')<a href="{{ route('admin.users.index') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('admin.users.*') ? 'bg-indigo-600 text-white' : 'text-slate-700 hover:bg-indigo-50' }}">Users</a>@endcan
        @can('roles.view')<a href="{{ route('admin.roles.index') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('admin.roles.*') ? 'bg-indigo-600 text-white' : 'text-slate-700 hover:bg-indigo-50' }}">Roles</a>@endcan
        @can('school-settings.view')<a href="{{ route('admin.school-settings.edit') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('admin.school-settings.*') ? 'bg-indigo-600 text-white' : 'text-slate-700 hover:bg-indigo-50' }}">School</a>@endcan
        <a href="{{ route('profile.edit') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('profile.*') ? 'bg-indigo-600 text-white' : 'text-slate-700 hover:bg-indigo-50' }}">Profile</a>
    </nav>
    <aside class="fixed inset-y-16 left-0 z-30 hidden w-64 flex-col border-r border-slate-800 bg-slate-900 px-4 py-6 md:flex">
        <nav class="space-y-1 text-sm">
            @can('dashboard.view')
                <a href="{{ route('dashboard') }}" class="block rounded-xl px-3 py-2.5 font-medium {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">Dashboard</a>
            @endcan
            @can('users.view')
                <a href="{{ route('admin.users.index') }}" class="block rounded-xl px-3 py-2.5 font-medium {{ request()->routeIs('admin.users.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">User management</a>
            @endcan
            @can('roles.view')
                <a href="{{ route('admin.roles.index') }}" class="block rounded-xl px-3 py-2.5 font-medium {{ request()->routeIs('admin.roles.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">Roles & permissions</a>
            @endcan
            @can('school-settings.view')
                <a href="{{ route('admin.school-settings.edit') }}" class="block rounded-xl px-3 py-2.5 font-medium {{ request()->routeIs('admin.school-settings.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">School settings</a>
            @endcan
            <a href="{{ route('profile.edit') }}" class="block rounded-xl px-3 py-2.5 font-medium {{ request()->routeIs('profile.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">My profile</a>
            <a href="{{ route('chat.index') }}" class="block rounded-xl px-3 py-2.5 font-medium {{ request()->routeIs('chat.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">Gemini assistant</a>
        </nav>
        <div class="mt-auto rounded-2xl border border-slate-700 bg-slate-800 p-4 text-xs leading-relaxed text-slate-200">
            Configure your school and grant users only the access they need.
        </div>
    </aside>
    <main class="min-h-screen px-4 pb-10 pt-32 md:ml-64 md:px-8 md:pt-20">
        <div class="mx-auto max-w-6xl">
            @if (session('status'))
                <div class="mb-5 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-900" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    <p class="font-semibold">Please check the highlighted fields.</p>
                    <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            {{ $slot }}
        </div>
    </main>
</body>
</html>
