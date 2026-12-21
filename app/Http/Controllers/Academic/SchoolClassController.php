<?php

namespace App\Http\Controllers\Academic;

use App\DataTables\ClassesDataTable;
use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SchoolClassController extends Controller
{
    public function index(ClassesDataTable $table): View|JsonResponse
    {
        Gate::authorize('classes.view');

        return $table->render('academic.classes.index');
    }

    public function create(): View
    {
        Gate::authorize('classes.create');

        return view('academic.classes.form', ['schoolClass' => new SchoolClass(['is_active' => true])]);
    }

    public function store(Request $r)
    {
        Gate::authorize('classes.create');
        SchoolClass::create($this->data($r));

        return redirect()->route('academic.classes.index')->with('status', 'Class created.');
    }

    public function edit(SchoolClass $schoolClass): View
    {
        Gate::authorize('classes.update');

        return view('academic.classes.form', compact('schoolClass'));
    }

    public function update(Request $r, SchoolClass $schoolClass)
    {
        Gate::authorize('classes.update');
        $schoolClass->update($this->data($r, $schoolClass));

        return redirect()->route('academic.classes.index')->with('status', 'Class updated.');
    }

    public function destroy(SchoolClass $schoolClass)
    {
        Gate::authorize('classes.delete');
        abort_if($schoolClass->sections()->exists() || $schoolClass->classSubjects()->exists() || $schoolClass->timetables()->exists(), 422, 'This class has academic records and cannot be deleted.');
        $schoolClass->delete();

        return back()->with('status', 'Class deleted.');
    }

    private function data(Request $r, ?SchoolClass $c = null): array
    {
        return $r->validate(['name' => ['required', 'string', 'max:100', Rule::unique('classes', 'name')->ignore($c?->id)], 'short_name' => ['nullable', 'string', 'max:30'], 'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'], 'description' => ['nullable', 'string', 'max:2000'], 'is_active' => ['sometimes', 'boolean']]);
    }
}
