<?php

namespace Database\Seeders;

use App\Models\School;
use Illuminate\Database\Seeder;

class SchoolSeeder extends Seeder
{
    public function run(): void
    {
        $name = trim((string) env('SCHOOL_NAME', ''));

        // School identity is installation-specific; do not add fake details.
        if ($name === '') {
            return;
        }

        School::query()->firstOrCreate([], [
            'name' => $name,
            'address' => env('SCHOOL_ADDRESS') ?: null,
            'phone' => env('SCHOOL_PHONE') ?: null,
            'email' => env('SCHOOL_EMAIL') ?: null,
        ]);
    }
}
