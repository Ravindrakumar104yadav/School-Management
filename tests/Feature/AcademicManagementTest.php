<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use App\Services\AcademicSessionService;
use App\Services\TimetableService;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AcademicManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_admin_can_create_academic_session_and_activate_it_exclusively(): void
    {
        $this->actingAs($this->userWithRole('Admin'));
        $this->post(route('academic.sessions.store'), ['name' => '2026-2027', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31', 'is_active' => '1'])
            ->assertRedirect(route('academic.sessions.index'));
        $first = AcademicSession::where('name', '2026-2027')->firstOrFail();
        $second = AcademicSession::create(['name' => '2027-2028', 'start_date' => '2027-04-01', 'end_date' => '2028-03-31']);
        app(AcademicSessionService::class)->activate($second);
        $this->assertFalse($first->fresh()->is_active);
        $this->assertTrue($second->fresh()->is_active);
    }

    public function test_teacher_cannot_access_academic_management(): void
    {
        $this->actingAs($this->userWithRole('Teacher'))
            ->get(route('academic.sessions.index'))
            ->assertForbidden();
    }

    public function test_admin_can_open_academic_management_screens(): void
    {
        $this->actingAs($this->userWithRole('Admin'));

        foreach (['academic.sessions.index', 'academic.classes.index', 'academic.sections.index', 'academic.subjects.index', 'academic.timetables.index', 'academic.timetables.weekly'] as $route) {
            $this->get(route($route))->assertOk();
        }

        foreach (['academic.sessions.create', 'academic.classes.create', 'academic.sections.create', 'academic.subjects.create', 'academic.timetables.create'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_academic_data_grids_return_ajax_json(): void
    {
        $this->actingAs($this->userWithRole('Admin'));

        foreach (['academic.sessions.index', 'academic.classes.index', 'academic.sections.index', 'academic.subjects.index', 'academic.timetables.index'] as $route) {
            $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
                ->getJson(route($route))
                ->assertOk()
                ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);
        }
    }

    public function test_section_names_are_unique_per_class_and_can_repeat_in_other_classes(): void
    {
        $admin = $this->userWithRole('Admin');
        $one = SchoolClass::create(['name' => 'Grade 1']);
        $two = SchoolClass::create(['name' => 'Grade 2']);
        $this->actingAs($admin)->post(route('academic.sections.store'), ['class_id' => $one->id, 'name' => 'A'])->assertRedirect(route('academic.sections.index'));
        $this->actingAs($admin)->post(route('academic.sections.store'), ['class_id' => $two->id, 'name' => 'A'])->assertRedirect(route('academic.sections.index'));
        $this->assertSame(2, Section::where('name', 'A')->count());
    }

    public function test_timetable_rejects_periods_that_overlap_in_same_section(): void
    {
        $session = AcademicSession::create(['name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']);
        $class = SchoolClass::create(['name' => 'Grade 1']);
        $section = Section::create(['class_id' => $class->id, 'name' => 'A']);
        $subject = Subject::create(['name' => 'Math']);
        $class->subjects()->attach($subject->id, ['academic_session_id' => $session->id]);
        $data = ['academic_session_id' => $session->id, 'class_id' => $class->id, 'section_id' => $section->id, 'subject_id' => $subject->id, 'day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '10:00'];
        app(TimetableService::class)->save($data);
        $this->expectException(ValidationException::class);
        app(TimetableService::class)->save([...$data, 'start_time' => '09:30', 'end_time' => '10:30']);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);

        return $user;
    }
}
