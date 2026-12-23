<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('departments.view');
        $departments = Department::withCount(['teachers', 'staff'])->when($request->search, fn ($q, $v) => $q->where(fn ($s) => $s->where('name', 'like', "%$v%")->orWhere('code', 'like', "%$v%")))->orderBy('name')->paginate(15)->withQueryString();
        return view('staff.departments.index', compact('departments'));
    }

    public function create()
    {
        Gate::authorize('departments.create');
        return view('staff.departments.form', ['department' => new Department(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        Gate::authorize('departments.create');
        Department::create($this->data($request));
        return redirect()->route('staff-management.departments.index')->with('status', 'Department created.');
    }

    public function edit(Department $department)
    {
        Gate::authorize('departments.update');
        return view('staff.departments.form', compact('department'));
    }

    public function update(Request $request, Department $department)
    {
        Gate::authorize('departments.update');
        $department->update($this->data($request, $department));
        return redirect()->route('staff-management.departments.index')->with('status', 'Department updated.');
    }

    public function destroy(Department $department)
    {
        Gate::authorize('departments.delete');
        abort_if($department->teachers()->exists() || $department->staff()->exists(), 422, 'Departments with employee history cannot be deleted. Deactivate the department instead.');
        $department->delete();
        return back()->with('status', 'Department deleted.');
    }

    private function data(Request $request, ?Department $department = null): array
    {
        if ($request->filled('name')) $request->merge(['name' => preg_replace('/\s+/', ' ', trim($request->input('name')))]);
        if ($request->filled('code')) $request->merge(['code' => strtoupper(trim($request->input('code')))]);
        $data = $request->validate([
            'name' => ['required','string','max:100',Rule::unique('departments', 'name')->ignore($department?->id)],
            'code' => ['nullable','string','max:30',Rule::unique('departments', 'code')->ignore($department?->id)],
            'description' => ['nullable','string','max:2000'], 'is_active' => ['sometimes','boolean'],
        ]);
        return $data;
    }
}
