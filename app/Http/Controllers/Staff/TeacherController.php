<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Teacher;
use App\Services\Staff\EmployeeIdService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TeacherController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('teachers.view');
        $teachers = Teacher::with('department')->when($request->search, fn ($q, $v) => $q->where(fn ($s) => $s->where('employee_id','like',"%$v%")->orWhere('first_name','like',"%$v%")->orWhere('last_name','like',"%$v%")))->when($request->status, fn ($q, $v) => $q->where('status', $v))->when($request->department_id, fn ($q, $v) => $q->where('department_id', $v))->orderBy('first_name')->paginate(15)->withQueryString();
        return view('staff.teachers.index', ['teachers' => $teachers, 'departments' => Department::orderBy('name')->get()]);
    }

    public function create()
    {
        Gate::authorize('teachers.create');
        return view('staff.teachers.form', ['teacher' => new Teacher(['status' => 'active']), 'departments' => Department::where('is_active', true)->orderBy('name')->get(), 'users' => \App\Models\User::orderBy('name')->get()]);
    }

    public function store(Request $request, EmployeeIdService $ids)
    {
        Gate::authorize('teachers.create');
        $data = $this->data($request);
        $photo = $data['photo'] ?? null; unset($data['photo']);
        $teacher = $ids->create($data['employee_id'], 'teacher', function () use ($data, $photo): Teacher {
            if ($photo) $data['photo'] = $photo->store('staff/teachers', 'public');
            return Teacher::create($data);
        });
        return redirect()->route('staff-management.teachers.show', $teacher)->with('status', 'Teacher profile created.');
    }

    public function show(Teacher $teacher)
    {
        Gate::authorize('teachers.view');
        return view('staff.teachers.show', ['teacher' => $teacher->load(['department','assignments.subject','assignments.schoolClass','assignments.academicSession','timetables.academicSession','timetables.schoolClass','timetables.section','timetables.subject']), 'attendance' => $teacher->attendances()->latest('attendance_date')->limit(20)->get(), 'leaves' => $teacher->leaves()->latest('from_date')->limit(20)->get()]);
    }

    public function edit(Teacher $teacher)
    {
        Gate::authorize('teachers.update');
        return view('staff.teachers.form', ['teacher' => $teacher, 'departments' => Department::where('is_active', true)->orWhereKey($teacher->department_id)->orderBy('name')->get(), 'users' => \App\Models\User::orderBy('name')->get()]);
    }

    public function update(Request $request, Teacher $teacher, EmployeeIdService $ids)
    {
        Gate::authorize('teachers.update');
        $data = $this->data($request, $teacher); $photo = $data['photo'] ?? null; unset($data['photo']);
        if ($photo) { if ($teacher->photo) Storage::disk('public')->delete($teacher->photo); $data['photo'] = $photo->store('staff/teachers', 'public'); }
        $ids->update($teacher, 'teacher', $data['employee_id'], $data);
        return redirect()->route('staff-management.teachers.show', $teacher)->with('status', 'Teacher profile updated.');
    }

    public function destroy(Teacher $teacher)
    {
        Gate::authorize('teachers.delete');
        $teacher->update(['status' => 'inactive']);
        return back()->with('status', 'Teacher deactivated; history was kept.');
    }

    private function data(Request $request, ?Teacher $teacher = null): array
    {
        $data = $request->validate([
            'employee_id' => ['required','string','max:50'], 'first_name' => ['required','string','max:100'], 'last_name' => ['nullable','string','max:100'],
            'email' => ['nullable','email','max:150',Rule::unique('teachers','email')->ignore($teacher?->id),Rule::unique('staff','email')],
            'phone' => ['required','string','max:20'], 'alternate_phone' => ['nullable','string','max:20'], 'gender' => ['nullable','string','max:20'],
            'date_of_birth' => ['nullable','date','before:today'], 'qualification' => ['nullable','string','max:255'], 'specialization' => ['nullable','string','max:150'],
            'department_id' => ['nullable',Rule::exists('departments','id')->where('is_active',true)], 'designation' => ['nullable','string','max:100'],
            'joining_date' => ['nullable','date'], 'employment_type' => ['nullable','string','max:30'], 'address' => ['nullable','string','max:5000'],
            'photo' => ['nullable','image','max:2048'], 'status' => ['required',Rule::in(['active','inactive','resigned'])],
            'user_id' => ['nullable','exists:users,id',Rule::unique('teachers','user_id')->ignore($teacher?->id),Rule::unique('staff','user_id')],
        ]);
        $data['first_name'] = trim($data['first_name']); $data['employee_id'] = strtoupper(trim($data['employee_id']));
        return $data;
    }
}
