<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_admission_creates_student_guardian_links_and_enrollment(): void
    {
        [$session, $class, $section] = $this->placement();
        $this->actingAs($this->admin())->post(route('students.store'), [
            'first_name' => 'Asha', 'last_name' => 'Kumar', 'dob' => '2012-05-10', 'gender' => 'Female', 'phone' => '12345',
            'guardians' => [['name' => 'Ravi Kumar', 'phone' => '555123', 'relation' => 'Father']],
            'academic_session_id' => $session->id, 'class_id' => $class->id, 'section_id' => $section->id, 'roll_number' => '01',
        ])->assertRedirect();
        $student = Student::where('admission_no', sprintf('ADM-%04d-000001', now()->year))->firstOrFail();
        $this->assertDatabaseCount('student_guardians', 1);
        $this->assertDatabaseHas('student_enrollments', ['student_id' => $student->id, 'roll_number' => '01']);
    }

    public function test_admission_generates_unique_formatted_number_and_rejects_future_dob(): void
    {
        Student::create(['admission_no' => sprintf('ADM-%04d-000001', now()->year), 'first_name' => 'Existing']);
        $this->actingAs($this->admin())->post(route('students.store'), [
            'first_name' => 'New', 'dob' => now()->addDay()->toDateString(), 'gender' => 'Female',
        ])->assertSessionHasErrors('dob');
        $this->actingAs($this->admin())->post(route('students.store'), [
            'first_name' => 'Valid', 'dob' => '2011-05-10', 'gender' => 'Female',
        ])->assertRedirect();
        $this->assertDatabaseHas('students', ['admission_no' => sprintf('ADM-%04d-000002', now()->year)]);
    }

    public function test_guardian_can_be_shared_and_relationship_is_per_student(): void
    {
        $guardian = \App\Models\Guardian::create(['name' => 'Parent', 'phone' => '555123']);
        $one = Student::create(['admission_no' => 'ADM-410', 'first_name' => 'One']);
        $two = Student::create(['admission_no' => 'ADM-411', 'first_name' => 'Two']);
        $one->guardians()->attach($guardian->id, ['relation' => 'Mother']);
        $two->guardians()->attach($guardian->id, ['relation' => 'Guardian']);
        $this->assertDatabaseCount('student_guardians', 2);
        $this->assertDatabaseHas('student_guardians', ['student_id' => $one->id, 'guardian_id' => $guardian->id, 'relation' => 'Mother']);
        $this->assertDatabaseHas('student_guardians', ['student_id' => $two->id, 'guardian_id' => $guardian->id, 'relation' => 'Guardian']);
    }

    public function test_student_create_permission_does_not_also_require_view_permission(): void
    {
        $role = Role::create(['name' => 'Admissions Clerk', 'guard_name' => 'web']);
        $role->givePermissionTo('students.create');
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole($role);
        $this->actingAs($user)->get(route('students.create'))->assertOk();
        $this->actingAs($user)->post(route('students.store'), ['first_name' => 'Clerk', 'dob' => '2012-01-01', 'gender' => 'Other'])->assertRedirect();
    }

    public function test_enrollment_rejects_mismatched_section_duplicate_student_session_and_duplicate_roll(): void
    {
        [$session, $class, $section] = $this->placement();
        $otherClass = SchoolClass::create(['name' => 'Class 2', 'is_active' => true]);
        $otherSection = Section::create(['class_id' => $otherClass->id, 'name' => 'A', 'is_active' => true]);
        $student = Student::create(['admission_no' => 'ADM-430', 'first_name' => 'Sam']);
        StudentEnrollment::create(['student_id' => $student->id, 'academic_session_id' => $session->id, 'class_id' => $class->id, 'section_id' => $section->id, 'roll_number' => '01']);
        $admin = $this->admin();
        $base = ['academic_session_id' => $session->id, 'class_id' => $otherClass->id, 'section_id' => $otherSection->id, 'roll_number' => '02'];
        $this->actingAs($admin)->post(route('students.enrollments.store', $student), $base)->assertSessionHasErrors('academic_session_id');
        $another = Student::create(['admission_no' => 'ADM-431', 'first_name' => 'Lee']);
        $this->actingAs($admin)->post(route('students.enrollments.store', $another), [...$base, 'section_id' => $section->id])->assertSessionHasErrors('section_id');
        $this->actingAs($admin)->post(route('students.enrollments.store', $another), [...$base, 'class_id' => $class->id, 'section_id' => $section->id, 'roll_number' => '01'])->assertSessionHasErrors('roll_number');
    }

    public function test_promotion_preview_displays_source_and_destination_before_confirmation(): void
    {
        [$sourceSession, $class, $section] = $this->placement('2026-2027');
        $destinationSession = AcademicSession::create(['name' => '2027-2028', 'start_date' => '2027-04-01', 'end_date' => '2028-03-31']);
        $destinationClass = SchoolClass::create(['name' => 'Class 2', 'is_active' => true]);
        $destinationSection = Section::create(['class_id' => $destinationClass->id, 'name' => 'A', 'is_active' => true]);
        $student = Student::create(['admission_no' => 'ADM-440', 'first_name' => 'Nina']);
        $source = StudentEnrollment::create(['student_id' => $student->id, 'academic_session_id' => $sourceSession->id, 'class_id' => $class->id, 'section_id' => $section->id, 'roll_number' => '03']);
        $this->actingAs($this->admin())->get(route('students.promotions.preview', $student) . '?' . http_build_query([
            'from_enrollment_id' => $source->id, 'academic_session_id' => $destinationSession->id, 'class_id' => $destinationClass->id, 'section_id' => $destinationSection->id, 'roll_number' => '04',
        ]))->assertOk()->assertSee('Current enrollment')->assertSee('Destination enrollment');
        $this->assertDatabaseCount('student_enrollments', 1);
        $this->assertDatabaseCount('student_promotions', 0);
    }

    public function test_promotion_adds_destination_enrollment_and_keeps_source(): void
    {
        [$sourceSession, $class, $section] = $this->placement('2026-2027');
        $destinationSession = AcademicSession::create(['name' => '2027-2028', 'start_date' => '2027-04-01', 'end_date' => '2028-03-31']);
        $destinationClass = SchoolClass::create(['name' => 'Class 2', 'is_active' => true]);
        $destinationSection = Section::create(['class_id' => $destinationClass->id, 'name' => 'A', 'is_active' => true]);
        $student = Student::create(['admission_no' => 'ADM-200', 'first_name' => 'Neha']);
        $source = StudentEnrollment::create(['student_id' => $student->id, 'academic_session_id' => $sourceSession->id, 'class_id' => $class->id, 'section_id' => $section->id, 'roll_number' => '02']);
        $this->actingAs($this->admin())->post(route('students.promotions.store', $student), ['from_enrollment_id' => $source->id, 'academic_session_id' => $destinationSession->id, 'class_id' => $destinationClass->id, 'section_id' => $destinationSection->id, 'roll_number' => '05'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('student_enrollments', 2);
        $this->assertDatabaseHas('student_promotions', ['from_enrollment_id' => $source->id, 'from_academic_session_id' => $sourceSession->id, 'to_academic_session_id' => $destinationSession->id]);
    }

    public function test_student_document_is_private_and_download_is_authorized(): void
    {
        Storage::fake('local');
        $student = Student::create(['admission_no' => 'ADM-300', 'first_name' => 'Arun']);
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('students.documents.store', $student), ['document_type' => 'Birth certificate', 'document' => UploadedFile::fake()->create('birth.pdf', 20, 'application/pdf')])->assertSessionHasNoErrors();
        $document = $student->documents()->firstOrFail();
        Storage::disk('local')->assertExists($document->file_path);
        $this->actingAs($admin)->get(route('students.documents.download', [$student, $document]))->assertOk();
        $other = Student::create(['admission_no' => 'ADM-301', 'first_name' => 'Mira']);
        $this->get(route('students.documents.download', [$other, $document]))->assertNotFound();
    }

    private function placement(string $name = '2026-2027'): array
    {
        $session = AcademicSession::create(['name' => $name, 'start_date' => '2026-04-01', 'end_date' => '2027-03-31', 'is_active' => true]);
        $class = SchoolClass::create(['name' => 'Class 1', 'is_active' => true]);
        $section = Section::create(['class_id' => $class->id, 'name' => 'A', 'is_active' => true]);
        return [$session, $class, $section];
    }

    private function admin(): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('Admin');
        return $user;
    }
}
