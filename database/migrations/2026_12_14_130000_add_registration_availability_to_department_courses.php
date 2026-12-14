<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('department_courses', function (Blueprint $table) {
            $table->boolean('is_registration_active')->default(true)->after('units');
        });
    }

    public function down(): void
    {
        Schema::table('department_courses', function (Blueprint $table) {
            $table->dropColumn('is_registration_active');
        });
    }
};
