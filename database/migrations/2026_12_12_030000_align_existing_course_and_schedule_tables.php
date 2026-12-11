<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Older databases do not have the course year column.
        if (!Schema::hasColumn('courses', 'year')) {
            Schema::table('courses', function (Blueprint $table) {
                $table->string('year', 2)->nullable();
            });
        }

        // Support semester values such as S1, S2 and S3.
        // Fresh databases already use varchar, so skip the change.
        if (Schema::getColumnType('courses', 'semester') !== 'varchar') {
            Schema::table('courses', function (Blueprint $table) {
                $table->string('semester', 2)
                    ->nullable()
                    ->change();
            });
        }

        // Convert any old numeric semester values.
        for ($semester = 1; $semester <= 3; $semester++) {
            DB::table('courses')
                ->where('semester', (string) $semester)
                ->update([
                    'semester' => 'S' . $semester,
                ]);
        }

        // Older databases do not have the schedule start date.
        if (!Schema::hasColumn('class_schedules', 'start_date')) {
            Schema::table('class_schedules', function (Blueprint $table) {
                $table->date('start_date')->nullable();
            });
        }
    }

    public function down(): void
    {
        // These columns are required by the merged modules.
        throw new RuntimeException(
            'This compatibility migration cannot be rolled back automatically.'
        );
    }
};