<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Services\Staff\TeacherAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TeacherSubjectController extends Controller
{
    public function edit(Request $request, Teacher $teacher)
    {
        Gate::authorize('teacher-subjects.manage');
        $session = $request->integer('session_id') ? AcademicSession::findOrFail($request->integer('session_id')) : AcademicSession::where('is_active', true)->firstOrFail();
        return view('staff.teachers.assignments', ['teacher' => $teacher, 'session' => $session, 'sessions' => AcademicSession::orderByDesc('start_date')->get(), 'classes' => SchoolClass::where('is_active', true)->with(['subjects' => fn ($q) => $q->where('subjects.is_active', true)->wherePivot('academic_session_id', $session->id)])->orderBy('sort_order')->get(), 'assigned' => $teacher->assignments()->where('academic_session_id', $session->id)->get()]);
    }

    public function update(Request $request, Teacher $teacher, TeacherAssignmentService $service)
    {
        Gate::authorize('teacher-subjects.manage');
        $data = $request->validate(['academic_session_id' => ['required','exists:academic_sessions,id'], 'assignments' => ['nullable','array'], 'assignments.*.class_id' => ['required','integer','exists:classes,id'], 'assignments.*.subject_id' => ['required','integer','exists:subjects,id']]);
        $keys = collect($data['assignments'] ?? [])->map(fn ($a) => $a['class_id'].':'.$a['subject_id']);
        if ($keys->unique()->count() !== $keys->count()) {
            return back()->withErrors(['assignments' => 'Duplicate class and subject assignments are not allowed.'])->withInput();
        }
        $service->sync($teacher, AcademicSession::findOrFail($data['academic_session_id']), $data['assignments'] ?? []);
        return redirect()->route('staff-management.teachers.assignments.edit', ['teacher' => $teacher, 'session_id' => $data['academic_session_id']])->with('status', 'Teacher assignments saved.');
    }
}
