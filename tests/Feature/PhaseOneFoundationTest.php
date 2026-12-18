<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhaseOneFoundationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AccessControlSeeder::class);
    }

    public function test_an_admin_can_open_phase_one_administration_screens(): void
    {
        $this->actingAs($this->makeUserWithRole('Admin'));

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('admin.users.index'))->assertOk();
        $this->get(route('admin.roles.index'))->assertOk();
        $this->get(route('admin.school-settings.edit'))->assertOk();
        $this->get(route('profile.edit'))->assertOk();
    }

    public function test_a_teacher_cannot_open_administration_pages(): void
    {
        $this->actingAs($this->makeUserWithRole('Teacher'))
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->get(route('admin.roles.index'))->assertForbidden();
        $this->get(route('admin.school-settings.edit'))->assertForbidden();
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
