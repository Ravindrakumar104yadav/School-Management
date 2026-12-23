<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class StudentAdmissionNumberService
{
    public function generate(): string
    {
        $year = (int) now()->format('Y');

        $number = DB::transaction(function () use ($year): int {
            DB::table('student_admission_sequences')->insertOrIgnore([
                'admission_year' => $year,
                'next_number' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $sequence = DB::table('student_admission_sequences')->where('admission_year', $year)->lockForUpdate()->first();
            $number = (int) $sequence->next_number;
            while (DB::table('students')->where('admission_no', sprintf('ADM-%04d-%06d', $year, $number))->exists()) {
                $number++;
            }
            DB::table('student_admission_sequences')->where('admission_year', $year)->update([
                'next_number' => $number + 1,
                'updated_at' => now(),
            ]);

            return $number;
        }, 3);

        return sprintf('ADM-%04d-%06d', $year, $number);
    }
}
