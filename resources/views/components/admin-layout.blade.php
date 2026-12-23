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
<body class="min-h-screen overflow-x-hidden bg-gray-100 font-sans text-slate-800 antialiased">
    <header class="fixed inset-x-0 top-0 z-40 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-5 shadow-sm">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 font-bold text-slate-950 no-underline">
            <span class="grid size-9 place-items-center rounded-xl bg-indigo-600 text-white">S</span> SchoolDesk
        </a>
        <div class="flex items-center gap-4 text-sm">
            @if($activeAcademicSession)<span class="hidden rounded-lg bg-indigo-50 px-3 py-2 font-medium text-indigo-800 sm:inline">Session {{ $activeAcademicSession->name }}</span>@endif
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
        @can('academic-sessions.view')<a href="{{ route('academic.sessions.index') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('academic.*') ? 'bg-indigo-600 text-white' : 'text-slate-700 hover:bg-indigo-50' }}">Academics</a>@endcan
        @canany(['teachers.view','staff.view','departments.view','staff-attendance.view','staff-leaves.view'])
            @if(auth()->user()->can('teachers.view'))<a href="{{ route('staff-management.teachers.index') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('staff-management.*') ? 'bg-indigo-600 text-white' : 'text-slate-700 hover:bg-indigo-50' }}">Staff</a>
            @elseif(auth()->user()->can('staff.view'))<a href="{{ route('staff-management.employees.index') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('staff-management.*') ? 'bg-indigo-600 text-white' : 'text-slate-700 hover:bg-indigo-50' }}">Staff</a>
            @elseif(auth()->user()->can('departments.view'))<a href="{{ route('staff-management.departments.index') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('staff-management.*') ? 'bg-indigo-600 text-white' : 'text-slate-700 hover:bg-indigo-50' }}">Staff</a>
            @elseif(auth()->user()->can('staff-attendance.view'))<a href="{{ route('staff-management.attendance.index') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('staff-management.*') ? 'bg-indigo-600 text-white' : 'text-slate-700 hover:bg-indigo-50' }}">Staff</a>
            @else<a href="{{ route('staff-management.leaves.index') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('staff-management.*') ? 'bg-indigo-600 text-white' : 'text-slate-700 hover:bg-indigo-50' }}">Staff</a>@endif
        @endcanany
        @can('students.view')<a href="{{ route('students.index') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('students.*') ? 'bg-indigo-600 text-white' : 'text-slate-700 hover:bg-indigo-50' }}">Students</a>@endcan
        <a href="{{ route('profile.edit') }}" class="shrink-0 rounded-lg px-3 py-2 {{ request()->routeIs('profile.*') ? 'bg-indigo-600 text-white' : 'text-slate-700 hover:bg-indigo-50' }}">Profile</a>
    </nav>
    <aside class="fixed inset-y-16 left-0 z-30 hidden w-64 flex-col overflow-hidden border-r border-slate-800 bg-slate-900 px-4 py-6 md:flex">
        <nav aria-label="Main navigation" class="admin-sidebar-navigation min-h-0 flex-1 space-y-1 overflow-y-auto overscroll-contain pr-1 text-sm">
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
            @can('academic-sessions.view')
                <p class="px-3 pt-5 pb-1 text-[11px] font-bold uppercase tracking-wider text-slate-500">Academic management</p>
                <a href="{{ route('academic.sessions.index') }}" class="block rounded-xl px-3 py-2 font-medium {{ request()->routeIs('academic.sessions.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">Sessions</a>
                <a href="{{ route('academic.classes.index') }}" class="block rounded-xl px-3 py-2 font-medium {{ request()->routeIs('academic.classes.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">Classes & subjects</a>
                <a href="{{ route('academic.sections.index') }}" class="block rounded-xl px-3 py-2 font-medium {{ request()->routeIs('academic.sections.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">Sections</a>
                <a href="{{ route('academic.subjects.index') }}" class="block rounded-xl px-3 py-2 font-medium {{ request()->routeIs('academic.subjects.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">Subjects</a>
                <a href="{{ route('academic.timetables.index') }}" class="block rounded-xl px-3 py-2 font-medium {{ request()->routeIs('academic.timetables.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">Timetable</a>
            @endcan
            @canany(['departments.view','teachers.view','staff.view','staff-attendance.view','staff-leaves.view'])
                <p class="px-3 pt-5 pb-1 text-[11px] font-bold uppercase tracking-wider text-slate-500">Staff management</p>
                @can('teachers.view')<a href="{{ route('staff-management.teachers.index') }}" class="block rounded-xl px-3 py-2 font-medium {{ request()->routeIs('staff-management.teachers.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">Teachers</a>@endcan
                @can('staff.view')<a href="{{ route('staff-management.employees.index') }}" class="block rounded-xl px-3 py-2 font-medium {{ request()->routeIs('staff-management.employees.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">Employees</a>@endcan
                @can('departments.view')<a href="{{ route('staff-management.departments.index') }}" class="block rounded-xl px-3 py-2 font-medium {{ request()->routeIs('staff-management.departments.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">Departments</a>@endcan
                @can('staff-attendance.view')<a href="{{ route('staff-management.attendance.index') }}" class="block rounded-xl px-3 py-2 font-medium {{ request()->routeIs('staff-management.attendance.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">Attendance</a>@endcan
                @can('staff-leaves.view')<a href="{{ route('staff-management.leaves.index') }}" class="block rounded-xl px-3 py-2 font-medium {{ request()->routeIs('staff-management.leaves.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">Leave requests</a>@endcan
            @endcanany
            @can('students.view')
                <p class="px-3 pt-5 pb-1 text-[11px] font-bold uppercase tracking-wider text-slate-500">Student management</p>
                <a href="{{ route('students.index') }}" class="block rounded-xl px-3 py-2 font-medium {{ request()->routeIs('students.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">Students & admissions</a>
            @endcan
            <a href="{{ route('profile.edit') }}" class="block rounded-xl px-3 py-2.5 font-medium {{ request()->routeIs('profile.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">My profile</a>
            <a href="{{ route('chat.index') }}" class="block rounded-xl px-3 py-2.5 font-medium {{ request()->routeIs('chat.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">Gemini assistant</a>
        </nav>
    </aside>
    <main class="min-h-screen px-4 pb-10 pt-32 md:ml-64 md:px-8 md:pt-20">
        <div class="mx-auto min-w-0 max-w-6xl">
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
