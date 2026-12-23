<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('code', 30)->nullable()->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('employee_id_registry', function (Blueprint $table): void {
            $table->id();
            $table->string('employee_id', 50)->unique();
            $table->string('employee_type', 20);
            $table->unsignedBigInteger('employee_record_id')->nullable();
            $table->timestamps();
            $table->index(['employee_type', 'employee_record_id']);
        });

        foreach (['teachers', 'staff'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) use ($tableName): void {
                $table->id();
                $table->string('employee_id', 50)->unique();
                $table->string('first_name', 100);
                $table->string('last_name', 100)->nullable();
                $table->string('email', 150)->nullable()->unique();
                $table->string('phone', 20);
                $table->string('alternate_phone', 20)->nullable();
                $table->string('gender', 20)->nullable();
                $table->date('date_of_birth')->nullable();
                if ($tableName === 'teachers') {
                    $table->string('qualification', 255)->nullable();
                    $table->string('specialization', 150)->nullable();
                }
                $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
                $table->string('designation', 100)->nullable();
                $table->date('joining_date')->nullable();
                $table->string('employment_type', 30)->nullable();
                $table->text('address')->nullable();
                $table->string('photo')->nullable();
                $table->string('status', 20)->default('active')->index();
                $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
                $table->timestamps();
                $table->index(['department_id', 'status']);
            });
        }

        Schema::create('teacher_subjects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teacher_id')->constrained()->restrictOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('academic_session_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['academic_session_id', 'teacher_id', 'subject_id', 'class_id'], 'teacher_subject_session_unique');
            $table->index(['academic_session_id', 'class_id']);
        });

        Schema::create('staff_attendances', function (Blueprint $table): void {
            $table->id();
            $table->string('staff_type', 20);
            $table->unsignedBigInteger('staff_id');
            $table->date('attendance_date');
            $table->string('status', 20);
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['staff_type', 'staff_id', 'attendance_date'], 'staff_attendance_employee_date_unique');
            $table->index(['attendance_date', 'staff_type']);
        });

        Schema::create('staff_leaves', function (Blueprint $table): void {
            $table->id();
            $table->string('staff_type', 20);
            $table->unsignedBigInteger('staff_id');
            $table->string('leave_type', 50);
            $table->date('from_date');
            $table->date('to_date');
            $table->decimal('total_days', 5, 1)->nullable();
            $table->text('reason');
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('applied_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_remarks')->nullable();
            $table->timestamps();
            $table->index(['staff_type', 'staff_id', 'from_date', 'to_date'], 'staff_leave_employee_dates_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_leaves');
        Schema::dropIfExists('staff_attendances');
        Schema::dropIfExists('teacher_subjects');
        Schema::dropIfExists('staff');
        Schema::dropIfExists('teachers');
        Schema::dropIfExists('employee_id_registry');
        Schema::dropIfExists('departments');
    }
};
