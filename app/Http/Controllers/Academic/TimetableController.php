<?php

namespace App\Http\Controllers\Academic;

use App\DataTables\TimetablesDataTable;
use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Timetable;
use App\Models\Teacher;
use App\Services\TimetableService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TimetableController extends Controller
{
    public function index(TimetablesDataTable $t): View|JsonResponse
    {
        Gate::authorize('timetables.view');

        return $t->render('academic.timetables.index');
    }

    public function weekly(): View
    {
        Gate::authorize('timetables.view');
        $session = AcademicSession::where('is_active', true)->first();

        return view('academic.timetables.weekly', ['session' => $session, 'slots' => $session ? Timetable::with(['schoolClass', 'section', 'subject', 'teacher'])->where('academic_session_id', $session->id)->orderBy('day_of_week')->orderBy('start_time')->get() : collect()]);
    }

    public function create(): View
    {
        Gate::authorize('timetables.create');

        return view('academic.timetables.form', ['slot' => new Timetable, 'sessions' => AcademicSession::where('is_active', true)->orderByDesc('start_date')->get(), 'classes' => SchoolClass::where('is_active', true)->orderBy('sort_order')->get(), 'sections' => Section::where('is_active', true)->with('schoolClass')->get(), 'subjects' => Subject::where('is_active', true)->get(), 'teachers' => Teacher::where('status','active')->orderBy('first_name')->get(), 'assignments' => DB::table('class_subjects')->get()]);
    }

    public function store(Request $r, TimetableService $s)
    {
        Gate::authorize('timetables.create');
        $d = $this->data($r);
        $s->save($d);

        return redirect()->route('academic.timetables.index')->with('status', 'Timetable period created.');
    }

    public function edit(Timetable $timetable): View
    {
        Gate::authorize('timetables.update');

        return view('academic.timetables.form', ['slot' => $timetable, 'sessions' => AcademicSession::where('is_active', true)->orWhereKey($timetable->academic_session_id)->orderByDesc('start_date')->get(), 'classes' => SchoolClass::where('is_active', true)->orWhereKey($timetable->class_id)->orderBy('sort_order')->get(), 'sections' => Section::where('is_active', true)->orWhereKey($timetable->section_id)->with('schoolClass')->get(), 'subjects' => Subject::where('is_active', true)->orWhereKey($timetable->subject_id)->get(), 'teachers' => Teacher::where('status','active')->orWhereKey($timetable->teacher_id)->orderBy('first_name')->get(), 'assignments' => DB::table('class_subjects')->get()]);
    }

    public function update(Request $r, Timetable $timetable, TimetableService $s)
    {
        Gate::authorize('timetables.update');
        $s->save($this->data($r), $timetable);

        return redirect()->route('academic.timetables.index')->with('status', 'Timetable period updated.');
    }

    public function destroy(Timetable $timetable)
    {
        Gate::authorize('timetables.delete');
        $timetable->delete();

        return back()->with('status', 'Timetable period deleted.');
    }

    private function data(Request $r): array
    {
        $d = $r->validate(['academic_session_id' => ['required', 'exists:academic_sessions,id'], 'class_id' => ['required', 'exists:classes,id'], 'section_id' => ['required', 'exists:sections,id'], 'subject_id' => ['required', 'exists:subjects,id'], 'teacher_id' => ['nullable','exists:teachers,id'], 'day_of_week' => ['required', 'integer', 'between:1,7'], 'start_time' => ['required', 'date_format:H:i'], 'end_time' => ['required', 'date_format:H:i', 'after:start_time'], 'room_number' => ['nullable', 'string', 'max:30'], 'notes' => ['nullable', 'string', 'max:2000']]);
        $relatedRules = [
            'academic_session_id' => [Rule::exists('academic_sessions', 'id')->where('is_active', true)],
            'class_id' => [Rule::exists('classes', 'id')->where('is_active', true)],
            'section_id' => [Rule::exists('sections', 'id')->where('class_id', $d['class_id'])->where('is_active', true)],
            'subject_id' => [Rule::exists('class_subjects', 'subject_id')->where('class_id', $d['class_id'])->where('academic_session_id', $d['academic_session_id']), Rule::exists('subjects', 'id')->where('is_active', true)],
        ];
        if (! empty($d['teacher_id'])) {
            $relatedRules['teacher_id'] = [Rule::exists('teachers', 'id')->where('status', 'active'), Rule::exists('teacher_subjects', 'teacher_id')->where('class_id', $d['class_id'])->where('subject_id', $d['subject_id'])->where('academic_session_id', $d['academic_session_id'])];
        }
        validator($d, $relatedRules)->validate();

        return $d;
    }
}
