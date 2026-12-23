<?php

namespace App\Services\Staff;

use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\StaffLeave;
use App\Models\Teacher;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StaffLeaveService
{
    public function submit(array $data): StaffLeave
    {
        $model = $data['staff_type'] === 'teacher' ? Teacher::class : Staff::class;
        return DB::transaction(function () use ($model, $data): StaffLeave {
            $employee = $model::whereKey($data['staff_id'])->lockForUpdate()->first();
            if (! $employee || $employee->status !== 'active') {
                throw ValidationException::withMessages(['staff_id' => 'Select an active employee in the selected category.']);
            }
            $overlap = StaffLeave::where('staff_type', $data['staff_type'])->where('staff_id', $data['staff_id'])->whereIn('status', ['pending', 'approved'])->whereDate('from_date', '<=', $data['to_date'])->whereDate('to_date', '>=', $data['from_date'])->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['from_date' => 'This request overlaps a pending or approved leave.']);
            }
            $data['status'] = 'pending';
            $data['total_days'] = Carbon::parse($data['from_date'])->diffInDays(Carbon::parse($data['to_date'])) + 1;
            $data['applied_at'] = now();
            return StaffLeave::create($data);
        }, 3);
    }

    public function review(StaffLeave $leave, string $status, int $reviewerId, ?string $remarks): void
    {
        DB::transaction(function () use ($leave, $status, $reviewerId, $remarks): void {
            $leave = StaffLeave::whereKey($leave->id)->lockForUpdate()->firstOrFail();
            if ($leave->status !== 'pending') throw ValidationException::withMessages(['status' => 'Only pending leave requests can be reviewed.']);
            if ($status === 'approved') {
                $conflict = StaffAttendance::where('staff_type', $leave->staff_type)->where('staff_id', $leave->staff_id)->whereBetween('attendance_date', [$leave->from_date, $leave->to_date])->whereNot('status', 'leave')->exists();
                if ($conflict) throw ValidationException::withMessages(['status' => 'Attendance has already been recorded during these leave dates. Resolve those records before approval.']);
            }
            $leave->update(['status' => $status, 'reviewed_by' => $reviewerId, 'reviewed_at' => now(), 'review_remarks' => $remarks]);
            if ($status === 'approved') {
                $cursor = $leave->from_date->copy();
                while ($cursor->lte($leave->to_date)) {
                    StaffAttendance::updateOrCreate(
                        ['staff_type' => $leave->staff_type, 'staff_id' => $leave->staff_id, 'attendance_date' => $cursor->toDateString()],
                        ['status' => 'leave', 'remarks' => 'Approved leave', 'marked_by' => $reviewerId],
                    );
                    $cursor->addDay();
                }
            }
        }, 3);
    }

    public function cancel(StaffLeave $leave): void
    {
        DB::transaction(function () use ($leave): void {
            $leave = StaffLeave::whereKey($leave->id)->lockForUpdate()->firstOrFail();
            if (! in_array($leave->status, ['pending', 'approved'], true)) throw ValidationException::withMessages(['status' => 'This leave request cannot be cancelled.']);
            if ($leave->status === 'approved') {
                StaffAttendance::where('staff_type', $leave->staff_type)->where('staff_id', $leave->staff_id)->whereBetween('attendance_date', [$leave->from_date, $leave->to_date])->where('status', 'leave')->where('remarks', 'Approved leave')->delete();
            }
            $leave->update(['status' => 'cancelled']);
        });
    }
}
