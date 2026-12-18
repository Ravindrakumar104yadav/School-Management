<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('users.view');

        $users = User::query()->with('roles')->orderBy('name');
        $search = trim((string) $request->query('search'));
        $role = $request->query('role');
        $status = $request->query('status');

        if ($search !== '') {
            $users->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }

        if (is_string($role) && $role !== '') {
            $users->role($role);
        }

        if ($status === 'active' || $status === 'inactive') {
            $users->where('is_active', $status === 'active');
        }

        return view('admin.users.index', [
            'users' => $users->paginate(15)->withQueryString(),
            'roles' => Role::query()->where('guard_name', 'web')->orderBy('name')->get(),
            'filters' => compact('search', 'role', 'status'),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('users.create');

        return view('admin.users.create', [
            'user' => new User(['is_active' => true]),
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function show(User $user): View
    {
        Gate::authorize('users.view');

        return view('admin.users.show', [
            'user' => $user->load('roles'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('users.create');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:32'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'role' => ['required', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'is_active' => $request->boolean('is_active'),
        ]);
        $this->assignRole($user, $validated['role']);

        return redirect()->route('admin.users.index')->with('status', 'User created.');
    }

    public function edit(User $user): View
    {
        Gate::authorize('users.update');

        return view('admin.users.edit', [
            'user' => $user->load('roles'),
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('users.update');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:32'],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
            'role' => ['required', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($user->is(auth()->user()) && $validated['role'] !== $user->getRoleNames()->first()) {
            abort(403, 'You cannot change your own role.');
        }

        $this->protectLastAdmin($user, $request->boolean('is_active'), $validated['role']);

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();
        $this->assignRole($user, $validated['role']);

        return redirect()->route('admin.users.index')->with('status', 'User updated.');
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('users.delete');

        abort_if($user->is(auth()->user()), 403, 'You cannot delete your own account.');
        $this->protectLastAdmin($user, false, null);
        $user->delete();

        return back()->with('status', 'User deleted.');
    }

    private function assignableRoles()
    {
        $roles = Role::query()->where('guard_name', 'web')->orderBy('name');

        if (! auth()->user()->hasRole('Admin')) {
            $roles->where('name', '!=', 'Admin');
        }

        return $roles->get();
    }

    private function assignRole(User $user, string $role): void
    {
        abort_if($role === 'Admin' && ! auth()->user()->hasRole('Admin'), 403);
        $user->syncRoles([$role]);
    }

    private function protectLastAdmin(User $user, bool $willBeActive, ?string $newRole): void
    {
        if (! $user->hasRole('Admin') || ($willBeActive && $newRole === 'Admin')) {
            return;
        }

        $remaining = User::role('Admin')->where('is_active', true)->where('id', '!=', $user->id)->exists();

        abort_unless($remaining, 422, 'The last active Admin cannot be removed or deactivated.');
    }
}
