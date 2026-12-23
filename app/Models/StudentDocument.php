<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentDocument extends Model
{
    protected $fillable = ['student_id', 'document_type', 'file_path', 'original_name', 'mime_type', 'file_size', 'uploaded_by'];
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
}
