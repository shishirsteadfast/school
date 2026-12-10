<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotion_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('name_bn', 150)->nullable();
            $table->foreignId('source_session_id')->nullable()->constrained('academic_sessions')->nullOnDelete();
            $table->foreignId('destination_session_id')->nullable()->constrained('academic_sessions')->nullOnDelete();
            $table->foreignId('source_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->foreignId('destination_class_id')->nullable()->constrained('school_classes')->restrictOnDelete();
            $table->boolean('is_graduation')->default(false);
            $table->decimal('minimum_gpa', 4, 2)->nullable();
            $table->decimal('minimum_percentage', 5, 2)->nullable();
            $table->unsignedInteger('max_failed_subjects')->default(0);
            $table->boolean('require_all_compulsory_pass')->default(true);
            $table->boolean('allow_conditional_promotion')->default(false);
            $table->boolean('repeat_on_fail')->default(true);
            $table->boolean('require_approved_final_result')->default(true);
            $table->string('roll_generation_policy', 32)->default('merit_order');
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('promotion_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_rule_id')->constrained('promotion_rules')->restrictOnDelete();
            $table->foreignId('source_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->foreignId('destination_session_id')->nullable()->constrained('academic_sessions')->restrictOnDelete();
            $table->foreignId('source_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->foreignId('destination_class_id')->nullable()->constrained('school_classes')->restrictOnDelete();
            $table->foreignId('exam_id')->nullable()->constrained('exams')->nullOnDelete();
            $table->json('rule_snapshot');
            $table->foreignId('executed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('executed_at');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('promotion_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_batch_id')->constrained('promotion_batches')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('from_enrollment_id')->constrained('enrollments')->restrictOnDelete();
            $table->foreignId('to_enrollment_id')->nullable()->constrained('enrollments')->nullOnDelete();
            $table->string('decision', 32);
            $table->boolean('is_manual_override')->default(false);
            $table->string('override_reason')->nullable();
            $table->json('eligibility_snapshot')->nullable();
            $table->timestamps();

            $table->unique(['promotion_batch_id', 'student_id'], 'promotion_batch_student_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_records');
        Schema::dropIfExists('promotion_batches');
        Schema::dropIfExists('promotion_rules');
    }
};
