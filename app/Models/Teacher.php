<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teacher extends Model
{
    protected $fillable = ['employee_id','first_name','last_name','email','phone','alternate_phone','gender','date_of_birth','qualification','specialization','department_id','designation','joining_date','employment_type','address','photo','status','user_id'];

    protected function casts(): array { return ['date_of_birth' => 'date', 'joining_date' => 'date']; }
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function assignments(): HasMany { return $this->hasMany(TeacherSubject::class); }
    public function subjects(): BelongsToMany { return $this->belongsToMany(Subject::class, 'teacher_subjects')->withPivot(['class_id','academic_session_id'])->withTimestamps(); }
    public function schoolClasses(): BelongsToMany { return $this->belongsToMany(SchoolClass::class, 'teacher_subjects', 'teacher_id', 'class_id')->withPivot(['subject_id','academic_session_id'])->withTimestamps(); }
    public function timetables(): HasMany { return $this->hasMany(Timetable::class); }
    public function attendances(): HasMany { return $this->hasMany(StaffAttendance::class, 'staff_id')->where('staff_type', 'teacher'); }
    public function leaves(): HasMany { return $this->hasMany(StaffLeave::class, 'staff_id')->where('staff_type', 'teacher'); }
    public function getFullNameAttribute(): string { return trim($this->first_name.' '.$this->last_name); }
}
