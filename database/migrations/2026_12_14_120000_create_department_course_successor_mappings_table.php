<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('department_course_successor_mappings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('source_department_course_id');
            $table->unsignedBigInteger('successor_department_course_id');
            $table->string('effective_session');
            $table->foreignUuid('approved_by')->nullable();
            $table->text('remarks');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('source_department_course_id', 'dcs_map_source_fk')
                ->references('id')->on('department_courses')->restrictOnDelete();
            $table->foreign('successor_department_course_id', 'dcs_map_successor_fk')
                ->references('id')->on('department_courses')->restrictOnDelete();
            $table->foreign('approved_by', 'dcs_map_approver_fk')
                ->references('id')->on('users')->nullOnDelete();

            $table->index(['source_department_course_id', 'is_active'], 'dcs_map_source_active_idx');
            $table->index(['successor_department_course_id', 'effective_session'], 'dcs_map_successor_session_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('department_course_successor_mappings');
    }
};
