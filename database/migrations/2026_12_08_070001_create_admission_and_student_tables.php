<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Allow household phone sharing for auto-provisioned dependent Student accounts
        // while keeping phone mandatory (NOT NULL) and indexed on users.
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_phone_unique');
            $table->index('phone', 'users_phone_index');
        });

        Schema::create('identifier_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('scope_key', 120)->unique();
            $table->unsignedBigInteger('last_value')->default(0);
            $table->timestamps();
        });

        Schema::create('guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->string('phone', 30)->unique();
            $table->string('email')->nullable();
            $table->string('occupation', 120)->nullable();
            $table->string('nid_number', 50)->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('student_id_code', 64)->unique();
            $table->string('admission_roll', 64)->nullable()->unique();
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->string('photo_path')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 32)->nullable();
            $table->string('phone', 30)->nullable()->index();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('blood_group', 16)->nullable();
            $table->date('admission_date')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->text('restricted_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('student_guardian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('guardian_id')->constrained('guardians')->cascadeOnDelete();
            $table->string('relationship', 64);
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_verified')->default(false)->index();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'guardian_id'], 'student_guardian_unique');
        });

        Schema::create('student_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('title', 150);
            $table->string('document_type', 64)->nullable();
            $table->string('file_path');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('student_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->string('reason')->nullable();
            $table->date('transfer_date')->nullable();
            $table->string('destination_school')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('academic_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('sections')->restrictOnDelete();
            $table->unsignedInteger('class_roll')->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->date('enrollment_date');
            $table->string('source_type', 32)->default('admission');
            $table->foreignId('source_enrollment_id')->nullable()->constrained('enrollments')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['academic_session_id', 'school_class_id', 'section_id'], 'enrollments_session_class_section_idx');
            $table->index(['student_id', 'academic_session_id'], 'enrollments_student_session_idx');
        });

        // Database-level active class roll uniqueness guard in MySQL 8
        DB::statement("
            ALTER TABLE enrollments
            ADD COLUMN active_roll_key VARCHAR(120)
            GENERATED ALWAYS AS (
                IF(status = 'active' AND class_roll IS NOT NULL,
                   CONCAT(academic_session_id, ':', school_class_id, ':', COALESCE(section_id, 0), ':', class_roll),
                   NULL)
            ) STORED,
            ADD UNIQUE KEY enrollments_active_roll_unique (active_roll_key)
        ");

        Schema::create('admission_applications', function (Blueprint $table) {
            $table->id();
            $table->string('application_no', 64)->unique();
            $table->foreignId('academic_session_id')->constrained('academic_sessions')->restrictOnDelete();
            $table->foreignId('requested_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->string('student_name');
            $table->string('student_name_bn')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 32)->nullable();
            $table->string('student_phone', 30)->nullable();
            $table->string('guardian_name');
            $table->string('guardian_name_bn')->nullable();
            $table->string('guardian_relationship', 64)->default('father');
            $table->string('guardian_phone', 30)->index();
            $table->string('guardian_email')->nullable();
            $table->text('address')->nullable();
            $table->string('previous_school')->nullable();
            $table->string('photo_path')->nullable();
            $table->json('extra_data')->nullable();
            $table->boolean('declaration_accepted')->default(false);
            $table->string('status', 32)->default('submitted')->index();
            $table->text('internal_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('admission_fee_status', 32)->default('not_applicable');
            $table->foreignId('approved_student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('admission_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_application_id')->constrained('admission_applications')->cascadeOnDelete();
            $table->string('document_type', 64);
            $table->string('original_name');
            $table->string('file_path');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_documents');
        Schema::dropIfExists('admission_applications');
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('student_status_histories');
        Schema::dropIfExists('student_documents');
        Schema::dropIfExists('student_guardian');
        Schema::dropIfExists('students');
        Schema::dropIfExists('guardians');
        Schema::dropIfExists('identifier_sequences');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_phone_index');
            $table->unique('phone', 'users_phone_unique');
        });
    }
};
