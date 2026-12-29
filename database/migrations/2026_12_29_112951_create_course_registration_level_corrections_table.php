<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_registration_level_corrections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_course_id')->constrained()->restrictOnDelete();
            $table->string('course_code', 100);
            $table->string('academic_session', 50)->nullable();
            $table->foreignId('from_level_id')->constrained('student_levels')->restrictOnDelete();
            $table->foreignId('to_level_id')->constrained('student_levels')->restrictOnDelete();
            $table->unsignedInteger('registration_count');
            $table->unsignedInteger('result_count');
            $table->text('reason');
            $table->json('registration_changes');
            $table->json('result_changes');
            $table->foreignUuid('corrected_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('corrected_at');
            $table->timestamps();

            $table->index(['course_code', 'academic_session'], 'registration_level_course_session_idx');
            $table->index(['corrected_by', 'corrected_at'], 'registration_level_corrector_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_registration_level_corrections');
    }
};
