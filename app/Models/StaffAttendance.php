<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffAttendance extends Model
{
    protected $fillable = ['staff_type','staff_id','attendance_date','status','check_in','check_out','remarks','marked_by'];
    protected function casts(): array { return ['attendance_date' => 'date']; }
    public function marker(): BelongsTo { return $this->belongsTo(User::class, 'marked_by'); }
    public function employee(): Teacher|Staff|null { return $this->staff_type === 'teacher' ? Teacher::find($this->staff_id) : Staff::find($this->staff_id); }
}
