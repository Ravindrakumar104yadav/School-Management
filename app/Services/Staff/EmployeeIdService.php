<?php

namespace App\Services\Staff;

use App\Models\EmployeeIdRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeeIdService
{
    public function create(string $employeeId, string $type, callable $create): Model
    {
        return DB::transaction(function () use ($employeeId, $type, $create): Model {
            if (EmployeeIdRegistry::where('employee_id', $employeeId)->exists()) {
                throw ValidationException::withMessages(['employee_id' => 'This employee ID is already in use.']);
            }
            $registry = EmployeeIdRegistry::create(['employee_id' => $employeeId, 'employee_type' => $type]);
            $employee = $create();
            $registry->update(['employee_record_id' => $employee->getKey()]);
            return $employee;
        }, 3);
    }

    public function update(Model $employee, string $type, string $employeeId, array $data): void
    {
        DB::transaction(function () use ($employee, $type, $employeeId, $data): void {
            $registry = EmployeeIdRegistry::where('employee_type', $type)->where('employee_record_id', $employee->getKey())->lockForUpdate()->first();
            $taken = EmployeeIdRegistry::where('employee_id', $employeeId)->whereKeyNot($registry?->getKey())->exists();
            if ($taken) {
                throw ValidationException::withMessages(['employee_id' => 'This employee ID is already in use.']);
            }
            if ($registry) {
                $registry->update(['employee_id' => $employeeId]);
            } else {
                EmployeeIdRegistry::create(['employee_id' => $employeeId, 'employee_type' => $type, 'employee_record_id' => $employee->getKey()]);
            }
            $employee->update($data);
        }, 3);
    }
}
