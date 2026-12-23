<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    protected $fillable = ['admission_no', 'first_name', 'last_name', 'dob', 'gender', 'phone', 'address'];

    protected function casts(): array { return ['dob' => 'date']; }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'student_guardians')->withPivot('relation')->withTimestamps();
    }

    public function enrollments(): HasMany { return $this->hasMany(StudentEnrollment::class); }
    public function documents(): HasMany { return $this->hasMany(StudentDocument::class); }
    public function promotions(): HasMany { return $this->hasMany(StudentPromotion::class); }
}
