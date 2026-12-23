<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentPromotion extends Model
{
    protected $fillable = ['student_id', 'from_class_id', 'to_class_id', 'from_academic_session_id', 'to_academic_session_id', 'from_enrollment_id', 'to_enrollment_id'];
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function fromClass(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'from_class_id'); }
    public function toClass(): BelongsTo { return $this->belongsTo(SchoolClass::class, 'to_class_id'); }
    public function fromSession(): BelongsTo { return $this->belongsTo(AcademicSession::class, 'from_academic_session_id'); }
    public function toSession(): BelongsTo { return $this->belongsTo(AcademicSession::class, 'to_academic_session_id'); }
}
