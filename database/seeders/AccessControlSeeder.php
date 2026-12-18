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
