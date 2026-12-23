<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('timetables', function (Blueprint $table): void {
            $table->foreignId('teacher_id')->nullable()->after('subject_id')->constrained()->restrictOnDelete();
            $table->index(['teacher_id', 'academic_session_id', 'day_of_week'], 'timetable_teacher_session_day_idx');
        });
    }

    public function down(): void
    {
        Schema::table('timetables', function (Blueprint $table): void {
            $table->dropIndex('timetable_teacher_session_day_idx');
            $table->dropConstrainedForeignId('teacher_id');
        });
    }
};
