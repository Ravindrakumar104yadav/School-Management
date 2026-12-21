<?php

namespace App\Http\Controllers\Academic;

use App\DataTables\SectionsDataTable;
use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SectionController extends Controller
{
    public function index(SectionsDataTable $t): View|JsonResponse
    {
        Gate::authorize('sections.view');

        return $t->render('academic.sections.index');
    }

    public function create(): View
    {
        Gate::authorize('sections.create');

        return view('academic.sections.form', ['section' => new Section(['is_active' => true]), 'classes' => SchoolClass::orderBy('sort_order')->get()]);
    }

    public function store(Request $r)
    {
        Gate::authorize('sections.create');
        Section::create($this->data($r));

        return redirect()->route('academic.sections.index')->with('status', 'Section created.');
    }

    public function edit(Section $section): View
    {
        Gate::authorize('sections.update');

        return view('academic.sections.form', ['section' => $section, 'classes' => SchoolClass::orderBy('sort_order')->get()]);
    }

    public function update(Request $r, Section $section)
    {
        Gate::authorize('sections.update');
        $data = $this->data($r, $section);
        abort_if($section->timetables()->exists() && (int) $data['class_id'] !== $section->class_id, 422, 'A section with timetable entries cannot move to another class.');
        $section->update($data);

        return redirect()->route('academic.sections.index')->with('status', 'Section updated.');
    }

    public function destroy(Section $section)
    {
        Gate::authorize('sections.delete');
        abort_if($section->timetables()->exists(), 422, 'This section has timetable records and cannot be deleted.');
        $section->delete();

        return back()->with('status', 'Section deleted.');
    }

    private function data(Request $r, ?Section $s = null): array
    {
        $d = $r->validate(['class_id' => ['required', 'exists:classes,id'], 'name' => ['required', 'string', 'max:30'], 'capacity' => ['nullable', 'integer', 'min:1', 'max:65535'], 'room_number' => ['nullable', 'string', 'max:30'], 'is_active' => ['sometimes', 'boolean']]);
        validator($d, ['name' => [Rule::unique('sections', 'name')->where('class_id', $d['class_id'])->ignore($s?->id)]])->validate();

        return $d;
    }
}
