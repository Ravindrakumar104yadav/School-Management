<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AccessControlSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissionNames = [
            'dashboard.view',
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'roles.view',
            'roles.create',
            'roles.update',
            'roles.delete',
            'school-settings.view',
            'school-settings.update',
            'academic-sessions.view', 'academic-sessions.create', 'academic-sessions.update', 'academic-sessions.delete', 'academic-sessions.activate',
            'classes.view', 'classes.create', 'classes.update', 'classes.delete',
            'sections.view', 'sections.create', 'sections.update', 'sections.delete',
            'subjects.view', 'subjects.create', 'subjects.update', 'subjects.delete',
            'class-subjects.manage', 'timetables.view', 'timetables.create', 'timetables.update', 'timetables.delete',
            'departments.view', 'departments.create', 'departments.update', 'departments.delete',
            'teachers.view', 'teachers.create', 'teachers.update', 'teachers.delete', 'teacher-subjects.manage',
            'staff.view', 'staff.create', 'staff.update', 'staff.delete',
            'staff-attendance.view', 'staff-attendance.create', 'staff-attendance.update',
            'staff-leaves.view', 'staff-leaves.create', 'staff-leaves.approve', 'staff-leaves.reject', 'staff-leaves.cancel',
            'students.view', 'students.create', 'students.update', 'students.delete', 'student-documents.manage', 'student-enrollments.manage', 'student-promotions.manage',
        ];

        $permissions = collect($permissionNames)
            ->map(fn (string $name) => Permission::findOrCreate($name, 'web'));

        $admin = Role::findOrCreate('Admin', 'web');
        $admin->syncPermissions($permissions);

        foreach (['Teacher', 'Student'] as $name) {
            Role::findOrCreate($name, 'web')->syncPermissions(['dashboard.view']);
        }

        $legacyAdmin = Role::query()->where('name', 'Super Admin')->where('guard_name', 'web')->first();

        if ($legacyAdmin) {
            foreach ($legacyAdmin->users as $user) {
                $user->syncRoles([$admin]);
            }

            $legacyAdmin->delete();
        }

        Role::query()
            ->where('name', 'Accountant')
            ->where('guard_name', 'web')
            ->doesntHave('users')
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
