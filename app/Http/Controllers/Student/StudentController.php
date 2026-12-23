<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\StudentEnrollment;
use App\Models\StudentPromotion;
use App\Services\StudentAdmissionNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('students.view');
        $students = Student::query()->withCount('guardians')->with(['enrollments' => fn ($q) => $q->with(['schoolClass', 'section', 'academicSession'])->latest('id')])
            ->when($request->search, fn ($q, $v) => $q->where(fn ($s) => $s->where('admission_no', 'like', "%$v%")->orWhere('first_name', 'like', "%$v%")->orWhere('last_name', 'like', "%$v%")))
            ->when($request->session_id, fn ($q, $v) => $q->whereHas('enrollments', fn ($e) => $e->where('academic_session_id', $v)))
            ->when($request->class_id, fn ($q, $v) => $q->whereHas('enrollments', fn ($e) => $e->where('class_id', $v)))
            ->when($request->section_id, fn ($q, $v) => $q->whereHas('enrollments', fn ($e) => $e->where('section_id', $v)))
            ->orderBy('first_name')->paginate(15)->withQueryString();
        return view('students.index', ['students' => $students, 'sessions' => AcademicSession::orderByDesc('start_date')->get(), 'classes' => SchoolClass::orderBy('sort_order')->orderBy('name')->get(), 'sections' => Section::with('schoolClass')->orderBy('name')->get()]);
    }

    public function create()
    {
        Gate::authorize('students.create');
        return view('students.form', $this->formData(new Student));
    }

    public function store(Request $request)
    {
        Gate::authorize('students.create');
        $data = $this->studentData($request, null, false);
        $data['admission_no'] = app(StudentAdmissionNumberService::class)->generate();
        $guardianRows = $this->guardiansData($request);
        $enrollment = $this->enrollmentData($request);
        $student = DB::transaction(function () use ($data, $guardianRows, $enrollment): Student {
            $student = Student::create($data);
            $this->syncGuardians($student, $guardianRows);
            if ($enrollment) $student->enrollments()->create($enrollment);
            return $student;
        });
        return redirect()->route('students.show', $student)->with('status', 'Student admitted successfully.');
    }

    public function show(Student $student)
    {
        Gate::authorize('students.view');
        return view('students.show', ['student' => $student->load(['guardians', 'documents', 'enrollments.schoolClass', 'enrollments.section', 'enrollments.academicSession', 'promotions.fromClass', 'promotions.toClass', 'promotions.fromSession', 'promotions.toSession']), 'sessions' => AcademicSession::orderByDesc('start_date')->get(), 'classes' => SchoolClass::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(), 'sections' => Section::where('is_active', true)->orderBy('name')->get()]);
    }

    public function edit(Student $student)
    {
        Gate::authorize('students.update');
        return view('students.form', $this->formData($student->load('guardians')));
    }

    public function update(Request $request, Student $student)
    {
        Gate::authorize('students.update');
        $data = $this->studentData($request, $student);
        $guardianRows = $this->guardiansData($request);
        DB::transaction(function () use ($student, $data, $guardianRows): void { $student->update($data); $this->syncGuardians($student, $guardianRows); });
        return redirect()->route('students.show', $student)->with('status', 'Student profile updated.');
    }

    public function destroy(Student $student)
    {
        Gate::authorize('students.delete');
        if ($student->enrollments()->exists()) return back()->withErrors(['student' => 'Students with enrollment history cannot be deleted.']);
        DB::transaction(function () use ($student): void { $student->guardians()->detach(); $student->delete(); });
        return redirect()->route('students.index')->with('status', 'Student record deleted.');
    }

    public function enroll(Request $request, Student $student)
    {
        Gate::authorize('student-enrollments.manage');
        $data = $this->enrollmentData($request, false, $student);
        StudentEnrollment::create(['student_id' => $student->id] + $data);
        return back()->with('status', 'Enrollment added. Previous enrollment history was kept.');
    }

    public function promote(Request $request, Student $student)
    {
        Gate::authorize('student-promotions.manage');
        $data = $this->promotionData($request, $student);
        $source = StudentEnrollment::with(['academicSession', 'schoolClass'])->findOrFail($data['from_enrollment_id']);
        DB::transaction(function () use ($student, $source, $data): void {
            $destination = StudentEnrollment::create(['student_id' => $student->id, 'academic_session_id' => $data['academic_session_id'], 'class_id' => $data['class_id'], 'section_id' => $data['section_id'], 'roll_number' => trim($data['roll_number']), 'status' => 'active']);
            StudentPromotion::create(['student_id' => $student->id, 'from_class_id' => $source->class_id, 'to_class_id' => $destination->class_id, 'from_academic_session_id' => $source->academic_session_id, 'to_academic_session_id' => $destination->academic_session_id, 'from_enrollment_id' => $source->id, 'to_enrollment_id' => $destination->id]);
        });
        return back()->with('status', 'Student promoted. Both enrollment records are preserved.');
    }

    public function promotionPreview(Request $request, Student $student)
    {
        Gate::authorize('student-promotions.manage');
        $data = $this->promotionData($request, $student);
        $source = StudentEnrollment::with(['academicSession', 'schoolClass', 'section'])->findOrFail($data['from_enrollment_id']);
        $destinationSession = AcademicSession::findOrFail($data['academic_session_id']);
        $destinationClass = SchoolClass::findOrFail($data['class_id']);
        $destinationSection = Section::findOrFail($data['section_id']);

        return view('students.promotion-preview', compact('student', 'source', 'destinationSession', 'destinationClass', 'destinationSection', 'data'));
    }

    public function uploadDocument(Request $request, Student $student)
    {
        Gate::authorize('student-documents.manage');
        $data = $request->validate(['document_type' => ['required', 'string', 'max:100'], 'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120']]);
        $file = $data['document'];
        $path = $file->store("students/{$student->id}/documents", 'local');
        if (!$path) return back()->withErrors(['document' => 'The file could not be stored. Please try again.'])->withInput();
        try {
            $student->documents()->create(['document_type' => $data['document_type'], 'file_path' => $path, 'original_name' => $file->getClientOriginalName(), 'mime_type' => $file->getMimeType(), 'file_size' => $file->getSize(), 'uploaded_by' => $request->user()->id]);
        } catch (\Throwable $e) { Storage::disk('local')->delete($path); throw $e; }
        return back()->with('status', 'Student document uploaded privately.');
    }

    public function downloadDocument(Student $student, StudentDocument $document)
    {
        Gate::authorize('students.view');
        abort_unless($document->student_id === $student->id, 404);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);
        return Storage::disk('local')->download($document->file_path, $document->original_name ?: basename($document->file_path));
    }

    public function deleteDocument(Student $student, StudentDocument $document)
    {
        Gate::authorize('student-documents.manage');
        abort_unless($document->student_id === $student->id, 404);
        $path = $document->file_path;
        DB::transaction(fn () => $document->delete());
        Storage::disk('local')->delete($path);
        return back()->with('status', 'Student document deleted.');
    }

    private function studentData(Request $request, ?Student $student = null, bool $requireAdmissionNumber = true): array
    {
        $rules = [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'dob' => ['required', 'date', 'before:today'],
            'gender' => ['required', Rule::in(config('students.gender_options'))],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:5000'],
        ];
        if (!$student && $requireAdmissionNumber) $rules['admission_no'] = ['required', 'string', 'max:50', Rule::unique('students', 'admission_no')];
        $data = $request->validate($rules);
        if (isset($data['admission_no'])) $data['admission_no'] = strtoupper(trim($data['admission_no']));
        $data['first_name'] = trim($data['first_name']);
        return $data;
    }

    private function guardiansData(Request $request): array
    {
        $data = $request->validate(['guardians' => ['nullable', 'array', 'max:5'], 'guardians.*.id' => ['nullable', 'integer', 'exists:guardians,id'], 'guardians.*.name' => ['nullable', 'string', 'max:150'], 'guardians.*.phone' => ['nullable', 'string', 'max:30'], 'guardians.*.email' => ['nullable', 'email', 'max:150'], 'guardians.*.occupation' => ['nullable', 'string', 'max:100'], 'guardians.*.relation' => ['nullable', 'string', 'max:50']]);
        return collect($data['guardians'] ?? [])->filter(fn ($g) => !empty($g['id']) || !empty($g['name']) || !empty($g['phone']))->values()->all();
    }

    private function syncGuardians(Student $student, array $rows): void
    {
        $links = [];
        foreach ($rows as $row) {
            if (!empty($row['id'])) {
                $guardian = Guardian::findOrFail($row['id']);
                $updates = array_intersect_key($row, array_flip(['name', 'phone', 'email', 'occupation']));
                foreach ($updates as $key => $value) if ($value === '') $updates[$key] = null;
                if ($updates) $guardian->update($updates);
            }
            elseif (!empty($row['name']) && !empty($row['phone'])) $guardian = Guardian::create(['name' => trim($row['name']), 'phone' => trim($row['phone']), 'email' => $row['email'] ?? null, 'occupation' => $row['occupation'] ?? null]);
            else continue;
            $links[$guardian->id] = ['relation' => trim($row['relation'] ?? 'Guardian') ?: 'Guardian'];
        }
        $student->guardians()->sync($links);
    }

    private function enrollmentData(Request $request, bool $allowOmitted = true, ?Student $student = null): ?array
    {
        if ($request->filled('roll_number')) $request->merge(['roll_number' => trim((string) $request->input('roll_number'))]);
        $fields = ['academic_session_id', 'class_id', 'section_id', 'roll_number'];
        $hasAny = collect($fields)->contains(fn ($field) => $request->filled($field));
        if ($allowOmitted && !$hasAny) return null;
        $sessionRules = ['required', 'exists:academic_sessions,id'];
        if ($student) $sessionRules[] = Rule::unique('student_enrollments', 'academic_session_id')->where('student_id', $student->id);
        $data = $request->validate([
            'academic_session_id' => $sessionRules,
            'class_id' => ['required', Rule::exists('classes', 'id')->where('is_active', true)],
            'section_id' => ['required', Rule::exists('sections', 'id')->where('is_active', true)],
            'roll_number' => ['required', 'string', 'max:30', Rule::unique('student_enrollments', 'roll_number')->where(fn ($query) => $query->where('academic_session_id', $request->input('academic_session_id'))->where('class_id', $request->input('class_id'))->where('section_id', $request->input('section_id')))],
        ]);
        $this->validatePlacement($data);
        $data['status'] = 'active'; $data['roll_number'] = trim($data['roll_number']);
        return $data;
    }

    private function promotionData(Request $request, Student $student): array
    {
        if ($request->filled('roll_number')) $request->merge(['roll_number' => trim((string) $request->input('roll_number'))]);
        $sessionRule = Rule::unique('student_enrollments', 'academic_session_id')->where('student_id', $student->id);
        $rollRule = Rule::unique('student_enrollments', 'roll_number')->where(fn ($query) => $query->where('academic_session_id', $request->input('academic_session_id'))->where('class_id', $request->input('class_id'))->where('section_id', $request->input('section_id')));
        $data = $request->validate([
            'from_enrollment_id' => ['required', Rule::exists('student_enrollments', 'id')->where('student_id', $student->id)],
            'academic_session_id' => ['required', 'exists:academic_sessions,id', $sessionRule],
            'class_id' => ['required', Rule::exists('classes', 'id')->where('is_active', true)],
            'section_id' => ['required', Rule::exists('sections', 'id')->where('is_active', true)],
            'roll_number' => ['required', 'string', 'max:30', $rollRule],
        ]);
        $this->validatePlacement($data);
        if ((int) StudentEnrollment::whereKey($data['from_enrollment_id'])->value('academic_session_id') === (int) $data['academic_session_id']) {
            throw \Illuminate\Validation\ValidationException::withMessages(['academic_session_id' => 'Promotion destination must be a different academic session.']);
        }
        $data['roll_number'] = trim($data['roll_number']);
        return $data;
    }

    private function validatePlacement(array $data): void
    {
        $section = Section::findOrFail($data['section_id']);
        if ((int) $section->class_id !== (int) $data['class_id']) throw \Illuminate\Validation\ValidationException::withMessages(['section_id' => 'The selected section does not belong to the selected class.']);
    }

    private function formData(Student $student): array
    {
        return ['student' => $student, 'sessions' => AcademicSession::orderByDesc('start_date')->get(), 'classes' => SchoolClass::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(), 'sections' => Section::where('is_active', true)->orderBy('name')->get(), 'existingGuardians' => Guardian::orderBy('name')->get(), 'genderOptions' => config('students.gender_options')];
    }
}
