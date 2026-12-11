<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('form_number', 64)->nullable()->unique()->after('admission_roll');
            $table->string('father_name_bn')->nullable()->after('father_name');
            $table->string('father_occupation', 120)->nullable()->after('father_name_bn');
            $table->string('father_nid', 50)->nullable()->after('father_occupation');
            $table->string('father_phone', 30)->nullable()->after('father_nid');
            $table->string('father_alt_phone', 30)->nullable()->after('father_phone');
            $table->string('father_village', 150)->nullable()->after('father_alt_phone');
            $table->string('father_post_office', 150)->nullable()->after('father_village');
            $table->string('father_upazila', 150)->nullable()->after('father_post_office');
            $table->string('father_district', 150)->nullable()->after('father_upazila');
            $table->string('mother_name_bn')->nullable()->after('mother_name');
            $table->string('mother_occupation', 120)->nullable()->after('mother_name_bn');
            $table->string('mother_nid', 50)->nullable()->after('mother_occupation');
            $table->string('mother_phone', 30)->nullable()->after('mother_nid');
            $table->string('mother_alt_phone', 30)->nullable()->after('mother_phone');
            $table->string('mother_village', 150)->nullable()->after('mother_alt_phone');
            $table->string('mother_post_office', 150)->nullable()->after('mother_village');
            $table->string('mother_upazila', 150)->nullable()->after('mother_post_office');
            $table->string('mother_district', 150)->nullable()->after('mother_upazila');
            $table->string('previous_school')->nullable()->after('address');
            $table->string('previous_result', 120)->nullable()->after('previous_school');
            $table->string('tc_number_date', 120)->nullable()->after('previous_result');
            $table->string('student_signature', 150)->nullable()->after('restricted_notes');
            $table->string('guardian_signature', 150)->nullable()->after('student_signature');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique(['form_number']);
            $table->dropColumn([
                'form_number',
                'father_name_bn',
                'father_occupation',
                'father_nid',
                'father_phone',
                'father_alt_phone',
                'father_village',
                'father_post_office',
                'father_upazila',
                'father_district',
                'mother_name_bn',
                'mother_occupation',
                'mother_nid',
                'mother_phone',
                'mother_alt_phone',
                'mother_village',
                'mother_post_office',
                'mother_upazila',
                'mother_district',
                'previous_school',
                'previous_result',
                'tc_number_date',
                'student_signature',
                'guardian_signature',
            ]);
        });
    }
};
