<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmployeeIdRegistry extends Model
{
    protected $table = 'employee_id_registry';
    protected $fillable = ['employee_id', 'employee_type', 'employee_record_id'];
}
