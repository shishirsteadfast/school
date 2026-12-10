<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 64);
            $table->string('name_bn', 64)->nullable();
            $table->boolean('counts_as_present')->default(false);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('student_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('sections')->restrictOnDelete();
            $table->foreignId('enrollment_id')->constrained('enrollments')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->date('attendance_date')->index();
            $table->foreignId('attendance_status_id')->constrained('attendance_statuses')->restrictOnDelete();
            $table->string('status_code', 32)->index();
            $table->string('remarks')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'attendance_date', 'academic_session_id'], 'student_attendance_unique');
            $table->index(['academic_session_id', 'school_class_id', 'section_id', 'attendance_date'], 'sa_lookup_idx');
        });

        Schema::create('student_attendance_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_attendance_id')->constrained('student_attendances')->cascadeOnDelete();
            $table->string('from_status_code', 32);
            $table->string('to_status_code', 32);
            $table->string('reason');
            $table->foreignId('corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('staff_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->date('attendance_date')->index();
            $table->string('status_code', 32)->index();
            $table->time('check_in_time')->nullable();
            $table->time('check_out_time')->nullable();
            $table->string('remarks')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'attendance_date'], 'staff_attendance_unique');
        });

        Schema::create('staff_attendance_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_attendance_id')->constrained('staff_attendances')->cascadeOnDelete();
            $table->string('from_status_code', 32);
            $table->string('to_status_code', 32);
            $table->string('reason');
            $table->foreignId('corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('school_days', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('day_of_week')->unique();
            $table->string('name', 32);
            $table->string('name_bn', 32)->nullable();
            $table->boolean('is_working_day')->default(true);
            $table->unsignedTinyInteger('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::create('routine_periods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 64);
            $table->string('name_bn', 64)->nullable();
            $table->unsignedInteger('period_number');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_break')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('class_routines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('sections')->restrictOnDelete();
            $table->string('title', 150);
            $table->unsignedInteger('version')->default(1);
            $table->date('effective_from')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('routine_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_routine_id')->constrained('class_routines')->cascadeOnDelete();
            $table->foreignId('school_day_id')->constrained('school_days')->restrictOnDelete();
            $table->foreignId('routine_period_id')->constrained('routine_periods')->restrictOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->restrictOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('room_number', 50)->nullable();
            $table->timestamps();

            $table->unique(['class_routine_id', 'school_day_id', 'routine_period_id'], 'routine_slot_unique');
            $table->index(['school_day_id', 'routine_period_id', 'teacher_id'], 'routine_teacher_conflict_idx');
        });

        Schema::create('academic_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_session_id')->nullable()->constrained('academic_sessions')->nullOnDelete();
            $table->string('title');
            $table->string('title_bn')->nullable();
            $table->string('event_type', 32)->default('event')->index();
            $table->date('start_date')->index();
            $table->date('end_date')->nullable();
            $table->text('description')->nullable();
            $table->text('description_bn')->nullable();
            $table->string('audience', 32)->default('public')->index();
            $table->boolean('is_published')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_events');
        Schema::dropIfExists('routine_entries');
        Schema::dropIfExists('class_routines');
        Schema::dropIfExists('routine_periods');
        Schema::dropIfExists('school_days');
        Schema::dropIfExists('staff_attendance_corrections');
        Schema::dropIfExists('staff_attendances');
        Schema::dropIfExists('student_attendance_corrections');
        Schema::dropIfExists('student_attendances');
        Schema::dropIfExists('attendance_statuses');
    }
};
