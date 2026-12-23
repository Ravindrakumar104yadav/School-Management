<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Models\StaffLeave;
use App\Models\Teacher;
use App\Services\Staff\StaffLeaveService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StaffLeaveController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('staff-leaves.view');
        $term = trim((string) $request->input('search'));
        $teacherIds = $term === '' ? [] : Teacher::where('employee_id','like',"%$term%")->orWhere('first_name','like',"%$term%")->orWhere('last_name','like',"%$term%")->pluck('id');
        $staffIds = $term === '' ? [] : Staff::where('employee_id','like',"%$term%")->orWhere('first_name','like',"%$term%")->orWhere('last_name','like',"%$term%")->pluck('id');
        $leaves = StaffLeave::when($request->status, fn ($q, $v) => $q->where('status', $v))->when($request->type, fn ($q, $v) => $q->where('staff_type', $v))->when($term !== '', fn ($q) => $q->where(fn ($sub) => $sub->where(fn ($part) => $part->where('staff_type','teacher')->whereIn('staff_id',$teacherIds))->orWhere(fn ($part) => $part->where('staff_type','staff')->whereIn('staff_id',$staffIds))))->orderByDesc('created_at')->paginate(20)->withQueryString();
        $leaves->getCollection()->each(function (StaffLeave $leave): void { $leave->setRelation('employeeRecord', $leave->employee()); });
        return view('staff.leaves.index', compact('leaves'));
    }

    public function create()
    {
        Gate::authorize('staff-leaves.create');
        return view('staff.leaves.form', ['teachers' => Teacher::where('status','active')->orderBy('first_name')->get(), 'employees' => Staff::where('status','active')->orderBy('first_name')->get()]);
    }

    public function store(Request $request, StaffLeaveService $service)
    {
        Gate::authorize('staff-leaves.create');
        $data = $request->validate(['staff_type' => ['required',Rule::in(['teacher','staff'])], 'staff_id' => ['required','integer'], 'leave_type' => ['required','string','max:50'], 'from_date' => ['required','date'], 'to_date' => ['required','date','after_or_equal:from_date'], 'reason' => ['required','string','max:2000']]);
        $leave = $service->submit($data);
        return redirect()->route('staff-management.leaves.show', $leave)->with('status', 'Leave request submitted.');
    }

    public function show(StaffLeave $leave)
    {
        Gate::authorize('staff-leaves.view');
        $leave->load('reviewer')->setRelation('employeeRecord', $leave->employee());
        return view('staff.leaves.show', compact('leave'));
    }

    public function approve(Request $request, StaffLeave $leave, StaffLeaveService $service)
    {
        Gate::authorize('staff-leaves.approve');
        $this->preventSelfReview($request, $leave);
        $data = $request->validate(['review_remarks' => ['nullable','string','max:2000']]);
        $service->review($leave, 'approved', $request->user()->id, $data['review_remarks'] ?? null);
        return back()->with('status', 'Leave approved and attendance marked.');
    }

    public function reject(Request $request, StaffLeave $leave, StaffLeaveService $service)
    {
        Gate::authorize('staff-leaves.reject');
        $this->preventSelfReview($request, $leave);
        $data = $request->validate(['review_remarks' => ['nullable','string','max:2000']]);
        $service->review($leave, 'rejected', $request->user()->id, $data['review_remarks'] ?? null);
        return back()->with('status', 'Leave rejected.');
    }

    public function cancel(Request $request, StaffLeave $leave, StaffLeaveService $service)
    {
        Gate::authorize('staff-leaves.cancel');
        $this->preventSelfReview($request, $leave);
        $service->cancel($leave);
        return back()->with('status', 'Leave request cancelled.');
    }

    private function preventSelfReview(Request $request, StaffLeave $leave): void
    {
        $employee = $leave->employee();
        abort_if($employee && $employee->user_id === $request->user()->id, 403, 'You cannot review your own leave request.');
    }
}
