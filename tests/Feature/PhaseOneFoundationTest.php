<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhaseOneFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AccessControlSeeder::class);
    }

    public function test_an_admin_can_open_phase_one_administration_screens(): void
    {
        $this->actingAs($this->makeUserWithRole('Admin'));

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('users-table')
            ->assertSee('users-role-filter')
            ->assertSee('js-select2');
        $this->get(route('admin.roles.index'))->assertOk();
        $this->get(route('admin.school-settings.edit'))->assertOk();
        $this->get(route('profile.edit'))->assertOk();
    }

    public function test_a_teacher_cannot_open_administration_pages(): void
    {
        $this->actingAs($this->makeUserWithRole('Teacher'))
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->getJson(route('admin.users.index'))->assertForbidden();

        $this->get(route('admin.roles.index'))->assertForbidden();
        $this->get(route('admin.school-settings.edit'))->assertForbidden();
    }

    public function test_guests_are_redirected_from_protected_pages_and_can_log_out(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $user = $this->makeUserWithRole('Teacher');
        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_login_rejects_invalid_credentials_and_accepts_valid_credentials(): void
    {
        $user = $this->makeUserWithRole('Teacher');

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'current-test-password',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_an_admin_can_create_a_limited_user_account(): void
    {
        $this->actingAs($this->makeUserWithRole('Admin'))
            ->post(route('admin.users.store'), [
                'name' => 'Student Example',
                'email' => 'student@example.test',
                'phone' => '1234567890',
                'password' => 'a-long-test-password',
                'password_confirmation' => 'a-long-test-password',
                'role' => 'Student',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $student = User::query()->where('email', 'student@example.test')->firstOrFail();

        $this->assertTrue(Hash::check('a-long-test-password', $student->password));
        $this->assertTrue($student->hasRole('Student'));
        $this->assertTrue($student->is_active);
    }

    public function test_user_creation_rejects_duplicate_email_and_admin_role_escalation(): void
    {
        $existing = $this->makeUserWithRole('Teacher');
        $admin = $this->makeUserWithRole('Admin');
        $payload = [
            'name' => 'New User',
            'email' => $existing->email,
            'password' => 'a-long-test-password',
            'password_confirmation' => 'a-long-test-password',
            'role' => 'Teacher',
        ];

        $this->actingAs($admin)->post(route('admin.users.store'), $payload)
            ->assertSessionHasErrors('email');

        $normalAdmin = $this->makeUserWithRole('Teacher');
        $this->actingAs($normalAdmin)->post(route('admin.users.store'), array_merge($payload, [
            'email' => 'escalation@example.test',
            'role' => 'Admin',
        ]))->assertForbidden();
    }

    public function test_role_permissions_can_be_changed_by_an_authorized_admin(): void
    {
        $admin = $this->makeUserWithRole('Admin');

        $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => 'Office Manager',
            'permissions' => ['dashboard.view'],
        ])->assertRedirect(route('admin.roles.index'));

        $this->assertDatabaseHas('roles', ['name' => 'Office Manager', 'guard_name' => 'web']);
        $role = \Spatie\Permission\Models\Role::findByName('Office Manager', 'web');
        $this->assertTrue($role->hasPermissionTo('dashboard.view'));
    }

    public function test_navigation_only_shows_links_the_user_can_access(): void
    {
        $teacher = $this->makeUserWithRole('Teacher');

        $this->actingAs($teacher)->get(route('dashboard'))
            ->assertSee('Dashboard')
            ->assertDontSee('User management')
            ->assertDontSee('School settings');
    }

    public function test_yajra_users_endpoint_applies_role_and_status_filters(): void
    {
        $admin = $this->makeUserWithRole('Admin');
        $activeTeacher = $this->makeUserWithRole('Teacher');
        $this->makeUserWithRole('Teacher', active: false);

        $response = $this->actingAs($admin)
            ->withHeader('X-Requested-With', 'XMLHttpRequest')
            ->getJson(route('admin.users.index', [
                'draw' => 3,
                'start' => 0,
                'length' => 10,
                'role' => 'Teacher',
                'status' => 'active',
                'columns' => [
                    ['data' => 'name', 'name' => 'name', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
                    ['data' => 'email', 'name' => 'email', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
                ],
            ]));

        $response->assertOk()
            ->assertJsonPath('draw', 3)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeTeacher->id)
            ->assertJsonPath('data.0.role', 'Teacher')
            ->assertJsonPath('data.0.status_label', 'Active');
    }

    public function test_profile_and_password_can_be_updated_with_current_password_confirmation(): void
    {
        $user = $this->makeUserWithRole('Teacher');

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Updated Teacher',
                'email' => 'updated-teacher@example.test',
                'phone' => '9876543210',
                'current_password' => 'current-test-password',
            ])
            ->assertSessionHasNoErrors();

        $this->put(route('profile.password.update'), [
            'current_password' => 'current-test-password',
            'password' => 'a-new-test-password',
            'password_confirmation' => 'a-new-test-password',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Teacher',
            'email' => 'updated-teacher@example.test',
            'phone' => '9876543210',
        ]);
        $this->assertTrue(Hash::check('a-new-test-password', $user->fresh()->password));
    }

    public function test_school_settings_can_be_saved(): void
    {
        $this->actingAs($this->makeUserWithRole('Admin'))
            ->put(route('admin.school-settings.update'), [
                'name' => 'Vision Public School',
                'address' => 'Main Road',
                'phone' => '1234567890',
                'email' => 'office@example.test',
                'timezone' => 'Asia/Kolkata',
                'date_format' => 'd/m/Y',
                'currency' => 'INR',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('schools', [
            'name' => 'Vision Public School',
            'address' => 'Main Road',
            'email' => 'office@example.test',
        ]);
        $this->assertDatabaseHas('school_settings', [
            'key' => 'timezone',
            'value' => 'Asia/Kolkata',
        ]);
        $this->assertDatabaseHas('school_settings', [
            'key' => 'currency',
            'value' => 'INR',
        ]);
    }

    public function test_school_settings_reject_invalid_timezone_and_currency(): void
    {
        $this->actingAs($this->makeUserWithRole('Admin'))
            ->put(route('admin.school-settings.update'), [
                'name' => 'Vision Public School',
                'timezone' => 'not-a-timezone',
                'date_format' => 'd/m/Y',
                'currency' => 'INR123',
            ])
            ->assertSessionHasErrors(['timezone', 'currency']);
    }

    public function test_inactive_users_cannot_sign_in(): void
    {
        $user = $this->makeUserWithRole('Teacher', active: false);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'current-test-password',
        ])
            ->assertSessionHasErrors('email')
            ->assertRedirect();

        $this->assertGuest();
    }

    private function makeUserWithRole(string $role, bool $active = true): User
    {
        $user = User::factory()->create([
            'password' => 'current-test-password',
            'is_active' => $active,
        ]);
        $user->assignRole($role);

        return $user;
    }
}
