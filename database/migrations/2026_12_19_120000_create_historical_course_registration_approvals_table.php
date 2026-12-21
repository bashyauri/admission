<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historical_course_registration_approvals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registered_course_id');
            $table->foreignId('academic_detail_id');
            $table->foreignId('department_course_id');
            $table->foreignUuid('approved_by');
            $table->string('academic_session', 50);
            $table->string('reason', 1000);
            $table->json('verified_course_snapshot');
            $table->timestamp('approved_at');
            $table->timestamps();
            $table->foreign('registered_course_id', 'hcr_registered_course_fk')->references('id')->on('registered_courses')->restrictOnDelete();
            $table->foreign('academic_detail_id', 'hcr_academic_detail_fk')->references('id')->on('academic_details')->restrictOnDelete();
            $table->foreign('department_course_id', 'hcr_department_course_fk')->references('id')->on('department_courses')->restrictOnDelete();
            $table->foreign('approved_by', 'hcr_approved_by_fk')->references('id')->on('users')->restrictOnDelete();
            $table->unique('registered_course_id', 'historical_reg_approval_once');
            $table->index(['academic_detail_id', 'academic_session'], 'historical_reg_student_session_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historical_course_registration_approvals');
    }
};
