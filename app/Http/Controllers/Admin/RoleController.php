<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(): View
    {
        Gate::authorize('roles.view');

        return view('admin.roles.index', [
            'roles' => Role::query()->where('guard_name', 'web')->withCount('users')->with('permissions')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('roles.create');

        return view('admin.roles.form', [
            'role' => new Role(['guard_name' => 'web']),
            'permissions' => Permission::query()->where('guard_name', 'web')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('roles.create');
        $validated = $this->validateRole($request);
        $role = Role::create(['name' => $validated['name'], 'guard_name' => 'web']);
        $role->syncPermissions($validated['permissions'] ?? []);

        return redirect()->route('admin.roles.index')->with('status', 'Role created.');
    }

    public function edit(Role $role): View
    {
        Gate::authorize('roles.update');
        abort_unless($role->guard_name === 'web', 404);
        abort_if($role->name === 'Admin', 403, 'The Admin role is protected.');

        return view('admin.roles.form', [
            'role' => $role->load('permissions'),
            'permissions' => Permission::query()->where('guard_name', 'web')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        Gate::authorize('roles.update');
        abort_unless($role->guard_name === 'web', 404);
        abort_if($role->name === 'Admin', 403, 'The Admin role is protected.');

        $validated = $this->validateRole($request, $role);
        $role->update(['name' => $validated['name']]);
        $role->syncPermissions($validated['permissions'] ?? []);

        return redirect()->route('admin.roles.index')->with('status', 'Role updated.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        Gate::authorize('roles.delete');
        abort_unless($role->guard_name === 'web', 404);
        abort_if($role->name === 'Admin', 403, 'The Admin role is protected.');
        abort_if($role->users()->exists(), 422, 'Remove this role from its users before deleting it.');
        $role->delete();

        return back()->with('status', 'Role deleted.');
    }

    private function validateRole(Request $request, ?Role $role = null): array
    {
        Gate::authorize($role ? 'roles.update' : 'roles.create');

        return $request->validate([
            'name' => ['required', 'string', 'max:125', Rule::unique('roles')->where('guard_name', 'web')->ignore($role?->id)],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ]);
    }
}
