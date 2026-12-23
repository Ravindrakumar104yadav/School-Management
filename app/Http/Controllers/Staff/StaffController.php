<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Staff;
use App\Services\Staff\EmployeeIdService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('staff.view');
        $employees = Staff::with('department')->when($request->search, fn ($q, $v) => $q->where(fn ($s) => $s->where('employee_id','like',"%$v%")->orWhere('first_name','like',"%$v%")->orWhere('last_name','like',"%$v%")))->when($request->status, fn ($q, $v) => $q->where('status', $v))->when($request->department_id, fn ($q, $v) => $q->where('department_id', $v))->orderBy('first_name')->paginate(15)->withQueryString();
        return view('staff.employees.index', ['employees' => $employees, 'departments' => Department::orderBy('name')->get()]);
    }

    public function create()
    {
        Gate::authorize('staff.create');
        return view('staff.employees.form', ['employee' => new Staff(['status' => 'active']), 'departments' => Department::where('is_active', true)->orderBy('name')->get(), 'users' => \App\Models\User::orderBy('name')->get()]);
    }

    public function store(Request $request, EmployeeIdService $ids)
    {
        Gate::authorize('staff.create');
        $data = $this->data($request); $photo = $data['photo'] ?? null; unset($data['photo']);
        $employee = $ids->create($data['employee_id'], 'staff', function () use ($data, $photo): Staff {
            if ($photo) $data['photo'] = $photo->store('staff/employees', 'public');
            return Staff::create($data);
        });
        return redirect()->route('staff-management.employees.show', $employee)->with('status', 'Employee profile created.');
    }

    public function show(Staff $employee)
    {
        Gate::authorize('staff.view');
        return view('staff.employees.show', ['employee' => $employee->load('department'), 'attendance' => $employee->attendances()->latest('attendance_date')->limit(20)->get(), 'leaves' => $employee->leaves()->latest('from_date')->limit(20)->get()]);
    }

    public function edit(Staff $employee)
    {
        Gate::authorize('staff.update');
        return view('staff.employees.form', ['employee' => $employee, 'departments' => Department::where('is_active', true)->orWhereKey($employee->department_id)->orderBy('name')->get(), 'users' => \App\Models\User::orderBy('name')->get()]);
    }

    public function update(Request $request, Staff $employee, EmployeeIdService $ids)
    {
        Gate::authorize('staff.update');
        $data = $this->data($request, $employee); $photo = $data['photo'] ?? null; unset($data['photo']);
        if ($photo) { if ($employee->photo) Storage::disk('public')->delete($employee->photo); $data['photo'] = $photo->store('staff/employees', 'public'); }
        $ids->update($employee, 'staff', $data['employee_id'], $data);
        return redirect()->route('staff-management.employees.show', $employee)->with('status', 'Employee profile updated.');
    }

    public function destroy(Staff $employee)
    {
        Gate::authorize('staff.delete');
        $employee->update(['status' => 'inactive']);
        return back()->with('status', 'Employee deactivated; history was kept.');
    }

    private function data(Request $request, ?Staff $employee = null): array
    {
        $data = $request->validate([
            'employee_id' => ['required','string','max:50'], 'first_name' => ['required','string','max:100'], 'last_name' => ['nullable','string','max:100'],
            'email' => ['nullable','email','max:150',Rule::unique('staff','email')->ignore($employee?->id),Rule::unique('teachers','email')],
            'phone' => ['required','string','max:20'], 'alternate_phone' => ['nullable','string','max:20'], 'gender' => ['nullable','string','max:20'],
            'date_of_birth' => ['nullable','date','before:today'], 'department_id' => ['nullable',Rule::exists('departments','id')->where('is_active',true)],
            'designation' => ['required','string','max:100'], 'joining_date' => ['nullable','date'], 'employment_type' => ['nullable','string','max:30'],
            'address' => ['nullable','string','max:5000'], 'photo' => ['nullable','image','max:2048'], 'status' => ['required',Rule::in(['active','inactive','resigned'])],
            'user_id' => ['nullable','exists:users,id',Rule::unique('staff','user_id')->ignore($employee?->id),Rule::unique('teachers','user_id')],
        ]);
        $data['first_name'] = trim($data['first_name']); $data['employee_id'] = strtoupper(trim($data['employee_id']));
        return $data;
    }
}
