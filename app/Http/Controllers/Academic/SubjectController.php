<?php

namespace App\Http\Controllers\Academic;

use App\DataTables\SubjectsDataTable;
use App\Http\Controllers\Controller;
use App\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function index(SubjectsDataTable $t): View|JsonResponse
    {
        Gate::authorize('subjects.view');

        return $t->render('academic.subjects.index');
    }

    public function create(): View
    {
        Gate::authorize('subjects.create');

        return view('academic.subjects.form', ['subject' => new Subject(['is_active' => true])]);
    }

    public function store(Request $r)
    {
        Gate::authorize('subjects.create');
        Subject::create($this->data($r));

        return redirect()->route('academic.subjects.index')->with('status', 'Subject created.');
    }

    public function edit(Subject $subject): View
    {
        Gate::authorize('subjects.update');

        return view('academic.subjects.form', compact('subject'));
    }

    public function update(Request $r, Subject $subject)
    {
        Gate::authorize('subjects.update');
        $subject->update($this->data($r, $subject));

        return redirect()->route('academic.subjects.index')->with('status', 'Subject updated.');
    }

    public function destroy(Subject $subject)
    {
        Gate::authorize('subjects.delete');
        abort_if($subject->class_subjects()->exists() || $subject->timetables()->exists(), 422, 'This subject is assigned to academic records and cannot be deleted.');
        $subject->delete();

        return back()->with('status', 'Subject deleted.');
    }

    private function data(Request $r, ?Subject $s = null): array
    {
        return $r->validate(['name' => ['required', 'string', 'max:100', Rule::unique('subjects', 'name')->ignore($s?->id)], 'code' => ['nullable', 'string', 'max:30', Rule::unique('subjects', 'code')->ignore($s?->id)], 'description' => ['nullable', 'string', 'max:2000'], 'is_active' => ['sometimes', 'boolean']]);
    }
}
