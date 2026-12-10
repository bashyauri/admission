<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE disciplinary_actions MODIFY sanction_type ENUM('course_cancellation', 'repeat_session', 'suspension', 'rustication', 'expulsion') NOT NULL");
    }

    public function down(): void
    {
        DB::table('disciplinary_actions')
            ->where('sanction_type', 'rustication')
            ->update(['sanction_type' => 'suspension']);

        DB::statement("ALTER TABLE disciplinary_actions MODIFY sanction_type ENUM('course_cancellation', 'repeat_session', 'suspension', 'expulsion') NOT NULL");
    }
};
