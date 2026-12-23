<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class StudentAccessControlSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permissions = collect(['students.view', 'students.create', 'students.update', 'students.delete', 'student-documents.manage', 'student-enrollments.manage', 'student-promotions.manage'])->map(fn (string $name) => Permission::findOrCreate($name, 'web'));
        Role::query()->where('name', 'Admin')->where('guard_name', 'web')->first()?->givePermissionTo($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
