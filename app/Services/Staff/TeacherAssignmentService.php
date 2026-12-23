<?php

namespace App\Services\Staff;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeacherAssignmentService
{
    public function sync(Teacher $teacher, AcademicSession $session, array $assignments): void
    {
        if (! $teacher->status || $teacher->status !== 'active' || ! $session->is_active) {
            throw ValidationException::withMessages(['assignments' => 'Only active teachers and the active academic session can be assigned.']);
        }
        DB::transaction(function () use ($teacher, $session, $assignments): void {
            Teacher::query()->whereKey($teacher->id)->lockForUpdate()->firstOrFail();
            foreach ($assignments as $assignment) {
                $class = SchoolClass::whereKey($assignment['class_id'])->where('is_active', true)->first();
                $valid = $class && $class->subjects()->wherePivot('academic_session_id', $session->id)->where('subjects.id', $assignment['subject_id'])->where('subjects.is_active', true)->exists();
                if (! $valid) {
                    throw ValidationException::withMessages(['assignments' => 'Each subject must be active and assigned to its selected class for this session.']);
                }
            }
            $teacher->assignments()->where('academic_session_id', $session->id)->delete();
            foreach ($assignments as $assignment) {
                $teacher->assignments()->create([...$assignment, 'academic_session_id' => $session->id]);
            }
        });
    }
}
