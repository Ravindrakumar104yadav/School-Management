<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\Teacher;
use App\Services\Staff\StaffAttendanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StaffAttendanceController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('staff-attendance.view');
        $date = $request->input('date', today()->toDateString());
        $term = trim((string) $request->input('search'));
        $teacherIds = $term === '' ? [] : Teacher::where('employee_id','like',"%$term%")->orWhere('first_name','like',"%$term%")->orWhere('last_name','like',"%$term%")->pluck('id');
        $staffIds = $term === '' ? [] : Staff::where('employee_id','like',"%$term%")->orWhere('first_name','like',"%$term%")->orWhere('last_name','like',"%$term%")->pluck('id');
        $rows = StaffAttendance::whereDate('attendance_date', $date)->when($request->type, fn ($q, $type) => $q->where('staff_type', $type))->when($term !== '', fn ($q) => $q->where(fn ($sub) => $sub->where(fn ($part) => $part->where('staff_type','teacher')->whereIn('staff_id',$teacherIds))->orWhere(fn ($part) => $part->where('staff_type','staff')->whereIn('staff_id',$staffIds))))->latest('updated_at')->paginate(25)->withQueryString();
        $rows->getCollection()->each(function (StaffAttendance $row): void { $row->setRelation('employeeRecord', $row->employee()); });
        return view('staff.attendance.index', ['rows' => $rows, 'date' => $date, 'teachers' => Teacher::where('status','active')->orderBy('first_name')->get(), 'employees' => Staff::where('status','active')->orderBy('first_name')->get()]);
    }

    public function store(Request $request, StaffAttendanceService $service)
    {
        Gate::authorize('staff-attendance.create');
        $data = $this->data($request); $service->save([...$data, 'marked_by' => $request->user()->id]);
        return back()->with('status', 'Attendance recorded.');
    }

    public function show(StaffAttendance $attendance)
    {
        Gate::authorize('staff-attendance.view');
        $attendance->setRelation('employeeRecord', $attendance->employee());
        return view('staff.attendance.show', compact('attendance'));
    }

    public function update(Request $request, StaffAttendance $attendance, StaffAttendanceService $service)
    {
        Gate::authorize('staff-attendance.update');
        $service->save([...$this->data($request), 'marked_by' => $request->user()->id], $attendance);
        return back()->with('status', 'Attendance corrected.');
    }

    private function data(Request $request): array
    {
        return $request->validate(['staff_type' => ['required',Rule::in(['teacher','staff'])], 'staff_id' => ['required','integer'], 'attendance_date' => ['required','date'], 'status' => ['required',Rule::in(['present','absent','late','half_day','leave'])], 'check_in' => ['nullable','date_format:H:i'], 'check_out' => ['nullable','date_format:H:i','after_or_equal:check_in'], 'remarks' => ['nullable','string','max:2000']]);
    }
}
