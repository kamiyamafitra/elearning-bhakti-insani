<?php

use App\Support\BackfillScheduleTeachers;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_schedules', function (Blueprint $table) {
            $table->foreignId('teacher_id')->nullable()->after('class_id')->constrained('users')->nullOnDelete();
            $table->index(['teacher_id', 'day_of_week']);
        });

        (new BackfillScheduleTeachers)->run();
    }

    public function down(): void
    {
        Schema::table('class_schedules', function (Blueprint $table) {
            $table->dropForeign(['teacher_id']);
            $table->dropIndex(['teacher_id', 'day_of_week']);
            $table->dropColumn('teacher_id');
        });
    }
};
