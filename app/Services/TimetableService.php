<?php

namespace App\Services;

use App\Models\Section;
use App\Models\Timetable;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TimetableService
{
    public function save(array $data, ?Timetable $slot = null): Timetable
    {
        return DB::transaction(function () use ($data, $slot): Timetable {
            Section::query()->whereKey($data['section_id'])->lockForUpdate()->firstOrFail();
            if (! empty($data['teacher_id'])) {
                Teacher::query()->whereKey($data['teacher_id'])->lockForUpdate()->firstOrFail();
            }
            $query = Timetable::query()
                ->where('academic_session_id', $data['academic_session_id'])
                ->where('class_id', $data['class_id'])->where('section_id', $data['section_id'])
                ->where('day_of_week', $data['day_of_week'])
                ->where('start_time', '<', $data['end_time'])->where('end_time', '>', $data['start_time']);
            if ($slot) {
                $query->whereKeyNot($slot->getKey());
            }
            if ($query->exists()) {
                throw ValidationException::withMessages(['start_time' => 'This period overlaps another timetable entry for the selected section and day.']);
            }
            if (! empty($data['teacher_id'])) {
                $teacherConflict = Timetable::query()->where('teacher_id', $data['teacher_id'])
                    ->where('academic_session_id', $data['academic_session_id'])->where('day_of_week', $data['day_of_week'])
                    ->where('start_time', '<', $data['end_time'])->where('end_time', '>', $data['start_time'])
                    ->when($slot, fn ($q) => $q->whereKeyNot($slot->getKey()))->exists();
                if ($teacherConflict) {
                    throw ValidationException::withMessages(['teacher_id' => 'This teacher already has a timetable period at that time.']);
                }
            }
            $slot ??= new Timetable;
            $slot->fill($data)->save();

            return $slot;
        });
    }
}
