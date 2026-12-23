<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffLeave extends Model
{
    protected $fillable = ['staff_type','staff_id','leave_type','from_date','to_date','total_days','reason','status','applied_at','reviewed_by','reviewed_at','review_remarks'];
    protected function casts(): array { return ['from_date' => 'date', 'to_date' => 'date', 'applied_at' => 'datetime', 'reviewed_at' => 'datetime', 'total_days' => 'decimal:1']; }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function employee(): Teacher|Staff|null { return $this->staff_type === 'teacher' ? Teacher::find($this->staff_id) : Staff::find($this->staff_id); }
}
