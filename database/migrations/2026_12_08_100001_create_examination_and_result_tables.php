<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('name_bn', 120)->nullable();
            $table->string('code', 32)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_final_exam')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('grading_scales', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('name_bn', 120)->nullable();
            $table->decimal('max_gpa', 4, 2)->default(5.00);
            $table->boolean('is_default')->default(false)->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('grading_scale_ranges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grading_scale_id')->constrained('grading_scales')->cascadeOnDelete();
            $table->string('letter_grade', 16);
            $table->decimal('grade_point', 4, 2);
            $table->decimal('min_percentage', 5, 2);
            $table->decimal('max_percentage', 5, 2);
            $table->boolean('is_passing')->default(true);
            $table->string('remarks', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->foreignId('exam_type_id')->constrained('exam_types')->restrictOnDelete();
            $table->foreignId('grading_scale_id')->nullable()->constrained('grading_scales')->nullOnDelete();
            $table->string('name', 150);
            $table->string('name_bn', 150)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('pass_policy', 32)->default('component_and_total');
            $table->string('optional_subject_policy', 32)->default('bonus_above_2');
            $table->string('absent_policy', 32)->default('treat_as_fail_preserve_absent');
            $table->string('rounding_mode', 16)->default('half_up');
            $table->string('ranking_scope', 16)->default('class');
            $table->string('ranking_metric', 32)->default('gpa_then_total');
            $table->string('tie_handling', 32)->default('competition_rank');
            $table->boolean('allow_failed_in_merit')->default(false);
            $table->boolean('public_lookup_enabled')->default(true);
            $table->string('status', 32)->default('draft')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('unpublished_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('unpublished_at')->nullable();
            $table->string('unpublish_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['academic_session_id', 'school_class_id', 'status'], 'exams_session_class_status_idx');
        });

        Schema::create('exam_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->decimal('full_marks', 8, 2);
            $table->decimal('pass_marks', 8, 2);
            $table->boolean('is_optional')->default(false);
            $table->boolean('include_in_total')->default(true);
            $table->string('marks_status', 32)->default('draft');
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->unsignedInteger('display_order')->default(1);
            $table->timestamps();

            $table->unique(['exam_id', 'subject_id'], 'exam_subjects_unique');
        });

        Schema::create('exam_mark_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_subject_id')->constrained('exam_subjects')->cascadeOnDelete();
            $table->string('name', 64);
            $table->string('name_bn', 64)->nullable();
            $table->string('code', 32);
            $table->decimal('max_marks', 8, 2);
            $table->decimal('pass_marks', 8, 2)->nullable();
            $table->decimal('weight', 6, 4)->default(1.0000);
            $table->unsignedInteger('sort_order')->default(1);
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('student_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('exam_subject_id')->constrained('exam_subjects')->cascadeOnDelete();
            $table->foreignId('exam_mark_component_id')->constrained('exam_mark_components')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('enrollment_id')->constrained('enrollments')->restrictOnDelete();
            $table->decimal('marks_obtained', 8, 2)->nullable();
            $table->boolean('is_absent')->default(false);
            $table->string('remarks')->nullable();
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['exam_mark_component_id', 'student_id'], 'student_marks_unique');
            $table->index(['exam_id', 'student_id']);
        });

        Schema::create('exam_student_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('enrollment_id')->constrained('enrollments')->restrictOnDelete();
            $table->string('exam_roll', 32)->nullable()->index();
            $table->decimal('total_marks_obtained', 10, 2);
            $table->decimal('total_full_marks', 10, 2);
            $table->decimal('percentage', 6, 2);
            $table->decimal('gpa', 4, 2);
            $table->decimal('gpa_without_optional', 4, 2)->nullable();
            $table->string('letter_grade', 16);
            $table->string('result_status', 32)->index();
            $table->unsignedInteger('failed_subject_count')->default(0);
            $table->unsignedInteger('merit_position')->nullable();
            $table->unsignedInteger('section_merit_position')->nullable();
            $table->json('calculation_snapshot')->nullable();
            $table->timestamp('calculated_at');
            $table->timestamps();

            $table->unique(['exam_id', 'student_id'], 'exam_student_results_unique');
        });

        Schema::create('exam_subject_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_student_result_id')->constrained('exam_student_results')->cascadeOnDelete();
            $table->foreignId('exam_subject_id')->constrained('exam_subjects')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->boolean('is_optional')->default(false);
            $table->boolean('is_absent')->default(false);
            $table->decimal('marks_obtained', 8, 2);
            $table->decimal('full_marks', 8, 2);
            $table->decimal('percentage', 6, 2);
            $table->string('letter_grade', 16);
            $table->decimal('grade_point', 4, 2);
            $table->boolean('is_passed')->default(true);
            $table->json('component_breakdown')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_subject_results');
        Schema::dropIfExists('exam_student_results');
        Schema::dropIfExists('student_marks');
        Schema::dropIfExists('exam_mark_components');
        Schema::dropIfExists('exam_subjects');
        Schema::dropIfExists('exams');
        Schema::dropIfExists('grading_scale_ranges');
        Schema::dropIfExists('grading_scales');
        Schema::dropIfExists('exam_types');
    }
};
