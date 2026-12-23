<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class StaffAccessControlSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $names = [
            'departments.view','departments.create','departments.update','departments.delete',
            'teachers.view','teachers.create','teachers.update','teachers.delete','teacher-subjects.manage',
            'staff.view','staff.create','staff.update','staff.delete',
            'staff-attendance.view','staff-attendance.create','staff-attendance.update',
            'staff-leaves.view','staff-leaves.create','staff-leaves.approve','staff-leaves.reject','staff-leaves.cancel',
        ];
        $permissions = collect($names)->map(fn (string $name) => Permission::findOrCreate($name, 'web'));
        Role::query()->where('name', 'Admin')->where('guard_name', 'web')->first()?->givePermissionTo($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
