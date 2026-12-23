<?php

namespace App\Services\Staff;

use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\StaffLeave;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StaffAttendanceService
{
    public function save(array $data, ?StaffAttendance $attendance = null): StaffAttendance
    {
        $model = $data['staff_type'] === 'teacher' ? Teacher::class : Staff::class;
        $employeeQuery = $model::whereKey($data['staff_id']);
        if (! $attendance) $employeeQuery->where('status', 'active');
        $employee = $employeeQuery->first();
        if (! $employee) {
            throw ValidationException::withMessages(['staff_id' => 'Select an active employee in the selected category.']);
        }
        $onLeave = StaffLeave::where('staff_type', $data['staff_type'])->where('staff_id', $data['staff_id'])->where('status', 'approved')->whereDate('from_date', '<=', $data['attendance_date'])->whereDate('to_date', '>=', $data['attendance_date'])->exists();
        if ($onLeave !== ($data['status'] === 'leave')) {
            throw ValidationException::withMessages(['status' => $onLeave ? 'Approved leave requires Leave attendance.' : 'Leave attendance requires an approved leave request.']);
        }
        if (! $attendance && StaffAttendance::where('staff_type', $data['staff_type'])->where('staff_id', $data['staff_id'])->whereDate('attendance_date', $data['attendance_date'])->exists()) {
            throw ValidationException::withMessages(['staff_id' => 'Attendance is already recorded for this employee on that date. Use the correction action.']);
        }
        return DB::transaction(function () use ($data, $attendance): StaffAttendance {
            $attendance ??= new StaffAttendance();
            $attendance->fill($data)->save();
            return $attendance;
        });
    }
}
