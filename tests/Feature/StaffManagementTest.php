<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\Staff\EmployeeIdService;
use App\Services\Staff\StaffAttendanceService;
use App\Services\Staff\StaffLeaveService;
use App\Services\Staff\TeacherAssignmentService;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_admin_can_create_and_deactivate_a_department(): void
    {
        $this->actingAs($this->admin())->post(route('staff-management.departments.store'), ['name' => ' Teaching ', 'code' => 'teach', 'is_active' => '1'])
            ->assertRedirect(route('staff-management.departments.index'));
        $department = Department::where('name', 'Teaching')->firstOrFail();
        $this->actingAs($this->admin())->put(route('staff-management.departments.update', $department), ['name' => 'Teaching', 'code' => 'teach', 'is_active' => '0'])
            ->assertRedirect(route('staff-management.departments.index'));
        $this->assertFalse($department->fresh()->is_active);
    }

    public function test_admin_can_create_teacher_and_non_teaching_staff_profiles(): void
    {
        $this->actingAs($this->admin());
        $teacherResponse = $this->post(route('staff-management.teachers.store'), ['employee_id' => 'TCH-100', 'first_name' => 'Asha', 'last_name' => 'Kumar', 'phone' => '1112223333', 'designation' => 'TGT', 'status' => 'active']);
        $teacher = Teacher::where('employee_id', 'TCH-100')->firstOrFail();
        $teacherResponse->assertRedirect(route('staff-management.teachers.show', $teacher));
        $this->assertDatabaseHas('employee_id_registry', ['employee_id' => 'TCH-100', 'employee_type' => 'teacher', 'employee_record_id' => $teacher->id]);

        $staffResponse = $this->post(route('staff-management.employees.store'), ['employee_id' => 'STF-100', 'first_name' => 'Ravi', 'phone' => '1112224444', 'designation' => 'Clerk', 'status' => 'active']);
        $employee = Staff::where('employee_id', 'STF-100')->firstOrFail();
        $staffResponse->assertRedirect(route('staff-management.employees.show', $employee));
        $this->assertDatabaseHas('employee_id_registry', ['employee_id' => 'STF-100', 'employee_type' => 'staff', 'employee_record_id' => $employee->id]);
    }

    public function test_employee_id_is_unique_across_teacher_and_staff_profiles(): void
    {
        $ids = app(EmployeeIdService::class);
        $teacher = $ids->create('EMP-100', 'teacher', fn () => Teacher::create(['employee_id' => 'EMP-100', 'first_name' => 'Asha', 'phone' => '123', 'status' => 'active']));
        $this->assertSame('EMP-100', $teacher->employee_id);
        try {
            $ids->create('EMP-100', 'staff', fn () => Staff::create(['employee_id' => 'EMP-100', 'first_name' => 'Ravi', 'phone' => '456', 'designation' => 'Clerk', 'status' => 'active']));
            $this->fail('A duplicate cross-category employee ID should be rejected.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('staff', 0);
        }
    }

    public function test_overlapping_leave_is_rejected_and_approval_marks_attendance(): void
    {
        $employee = Staff::create(['employee_id' => 'STF-1', 'first_name' => 'Ravi', 'phone' => '456', 'designation' => 'Clerk', 'status' => 'active']);
        $service = app(StaffLeaveService::class);
        $leave = $service->submit(['staff_type' => 'staff', 'staff_id' => $employee->id, 'leave_type' => 'Sick', 'from_date' => '2026-05-04', 'to_date' => '2026-05-05', 'reason' => 'Unwell']);
        try {
            $service->submit(['staff_type' => 'staff', 'staff_id' => $employee->id, 'leave_type' => 'Casual', 'from_date' => '2026-05-05', 'to_date' => '2026-05-06', 'reason' => 'Other']);
            $this->fail('Overlapping leave should be rejected.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('staff_leaves', 1);
        }
        $service->review($leave, 'approved', $this->admin()->id, 'Approved');
        $this->assertDatabaseCount('staff_attendances', 2);
        $this->assertSame('leave', StaffAttendance::first()->status);
    }

    public function test_teacher_assignment_requires_subject_to_belong_to_class_and_session(): void
    {
        $session = AcademicSession::create(['name' => '2026-2027', 'start_date' => '2026-04-01', 'end_date' => '2027-03-31', 'is_active' => true]);
        $class = SchoolClass::create(['name' => 'Class 1', 'is_active' => true]);
        $subject = Subject::create(['name' => 'Mathematics', 'is_active' => true]);
        $teacher = Teacher::create(['employee_id' => 'TCH-1', 'first_name' => 'Asha', 'phone' => '123', 'status' => 'active']);
        $class->subjects()->attach($subject->id, ['academic_session_id' => $session->id]);

        app(TeacherAssignmentService::class)->sync($teacher, $session, [['class_id' => $class->id, 'subject_id' => $subject->id]]);
        $this->assertDatabaseCount('teacher_subjects', 1);
        $this->assertSame($subject->id, $teacher->assignments()->firstOrFail()->subject_id);
        $unassigned = Subject::create(['name' => 'History', 'is_active' => true]);
        try {
            app(TeacherAssignmentService::class)->sync($teacher, $session, [['class_id' => $class->id, 'subject_id' => $unassigned->id]]);
            $this->fail('A subject not assigned to the class should be rejected.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('teacher_subjects', 1);
        }
    }

    public function test_duplicate_daily_attendance_is_rejected(): void
    {
        $employee = Staff::create(['employee_id' => 'STF-2', 'first_name' => 'Ravi', 'phone' => '456', 'designation' => 'Clerk', 'status' => 'active']);
        $service = app(StaffAttendanceService::class);
        $data = ['staff_type' => 'staff', 'staff_id' => $employee->id, 'attendance_date' => '2026-06-01', 'status' => 'present'];
        $service->save($data);
        try {
            $service->save($data);
            $this->fail('Duplicate daily attendance should be rejected.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('staff_attendances', 1);
        }
    }

    public function test_admin_can_open_staff_management_screens(): void
    {
        $admin = $this->admin();
        $teacher = Teacher::create(['employee_id' => 'TCH-3', 'first_name' => 'Asha', 'phone' => '123', 'status' => 'active']);
        $employee = Staff::create(['employee_id' => 'STF-3', 'first_name' => 'Ravi', 'phone' => '456', 'designation' => 'Clerk', 'status' => 'active']);
        $session = AcademicSession::create(['name' => '2027-2028', 'start_date' => '2027-04-01', 'end_date' => '2028-03-31', 'is_active' => true]);
        $leave = app(StaffLeaveService::class)->submit(['staff_type' => 'staff', 'staff_id' => $employee->id, 'leave_type' => 'Casual', 'from_date' => '2027-05-01', 'to_date' => '2027-05-01', 'reason' => 'Personal']);
        $this->actingAs($admin);
        foreach ([
            'staff-management.departments.index', 'staff-management.departments.create',
            'staff-management.teachers.index', 'staff-management.teachers.create', 'staff-management.teachers.show', 'staff-management.teachers.edit', 'staff-management.teachers.assignments.edit',
            'staff-management.employees.index', 'staff-management.employees.create', 'staff-management.employees.show', 'staff-management.employees.edit',
            'staff-management.attendance.index', 'staff-management.leaves.index', 'staff-management.leaves.create', 'staff-management.leaves.show',
        ] as $name) {
            $parameters = match ($name) {
                'staff-management.teachers.show', 'staff-management.teachers.edit', 'staff-management.teachers.assignments.edit' => ['teacher' => $teacher],
                'staff-management.employees.show', 'staff-management.employees.edit' => ['employee' => $employee],
                'staff-management.leaves.show' => ['leave' => $leave],
                default => [],
            };
            $this->get(route($name, $parameters))->assertOk();
        }
    }

    private function admin(): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('Admin');
        return $user;
    }
}
