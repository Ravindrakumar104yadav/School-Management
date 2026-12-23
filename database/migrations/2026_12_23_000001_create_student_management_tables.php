<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table): void {
            $table->id();
            $table->string('admission_no', 50)->unique();
            $table->string('first_name', 100)->index();
            $table->string('last_name', 100)->nullable()->index();
            $table->date('dob')->nullable();
            $table->string('gender', 30)->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
        });

        Schema::create('guardians', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('phone', 30);
            $table->string('email', 150)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('student_guardians', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guardian_id')->constrained()->restrictOnDelete();
            $table->string('relation', 50);
            $table->timestamps();
            $table->unique(['student_id', 'guardian_id']);
        });

        Schema::create('student_enrollments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_session_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('section_id')->constrained()->restrictOnDelete();
            $table->string('roll_number', 30);
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->unique(['student_id', 'academic_session_id']);
            $table->unique(['academic_session_id', 'class_id', 'section_id', 'roll_number'], 'student_enrollment_roll_unique');
            $table->index(['academic_session_id', 'class_id', 'section_id'], 'student_enrollments_placement_idx');
        });

        Schema::create('student_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('document_type', 100);
            $table->string('file_path');
            $table->string('original_name')->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('student_promotions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('from_class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('to_class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('from_academic_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->foreignId('to_academic_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->foreignId('from_enrollment_id')->constrained('student_enrollments')->restrictOnDelete();
            $table->foreignId('to_enrollment_id')->constrained('student_enrollments')->restrictOnDelete();
            $table->timestamps();
            $table->unique('to_enrollment_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_promotions');
        Schema::dropIfExists('student_documents');
        Schema::dropIfExists('student_enrollments');
        Schema::dropIfExists('student_guardians');
        Schema::dropIfExists('guardians');
        Schema::dropIfExists('students');
    }
};
