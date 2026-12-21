<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClassSubjectController extends Controller
{
    public function edit(SchoolClass $schoolClass): View
    {
        Gate::authorize('class-subjects.manage');
        $session = AcademicSession::where('is_active', true)->firstOrFail();

        return view('academic.classes.subjects', ['schoolClass' => $schoolClass, 'session' => $session, 'subjects' => Subject::where('is_active', true)->orderBy('name')->get(), 'assigned' => $schoolClass->subjects()->wherePivot('academic_session_id', $session->id)->pluck('subjects.id')->all()]);
    }

    public function update(Request $r, SchoolClass $schoolClass)
    {
        Gate::authorize('class-subjects.manage');
        $session = AcademicSession::where('is_active', true)->firstOrFail();
        $d = $r->validate(['subjects' => ['nullable', 'array'], 'subjects.*' => ['integer', 'distinct', 'exists:subjects,id']]);
        DB::transaction(function () use ($d, $session, $schoolClass) {
            DB::table('class_subjects')->where('class_id', $schoolClass->id)->where('academic_session_id', $session->id)->delete();
            foreach ($d['subjects'] ?? [] as $id) {
                DB::table('class_subjects')->insert(['class_id' => $schoolClass->id, 'academic_session_id' => $session->id, 'subject_id' => $id, 'is_optional' => false, 'created_at' => now(), 'updated_at' => now()]);
            }
        });

        return back()->with('status', 'Class subjects saved for '.$session->name.'.');
    }
}
