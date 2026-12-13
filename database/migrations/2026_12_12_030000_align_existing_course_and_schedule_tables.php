<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void {
        if (!Schema::hasColumn('courses', 'year')) {
            Schema::table('courses', function (Blueprint $table) {
                $table->string('year', 2)->nullable();
            });
        }

        if (!Schema::hasColumn('courses', 'semester')) {
            Schema::table('courses', function (Blueprint $table) {
                $table->string('semester', 2)->nullable();
            });
        } elseif (Schema::getColumnType('courses', 'semester') !== 'varchar') {
            Schema::table('courses', function (Blueprint $table) {
                $table->string('semester', 2)->nullable()->change();
            });
        }

        for ($semester = 1; $semester <= 3; $semester++) {
            DB::table('courses')
                    ->where('semester', (string) $semester)
                    ->update(['semester' => 'S' . $semester]);
        }

        if (!Schema::hasColumn('class_schedules', 'start_date')) {
            Schema::table('class_schedules', function (Blueprint $table) {
                $table->date('start_date')->nullable();
            });
        }
    }

    public function down(): void {
        throw new RuntimeException(
                        'This compatibility migration cannot be rolled back automatically.'
                );
    }
};
