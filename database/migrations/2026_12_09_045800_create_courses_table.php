<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void {
        Schema::create('courses', function (Blueprint $table) {

            $table->increments('course_id');

            $table->string('course_code', 20)->unique();

            $table->string('course_name', 100);

            $table->string('course_type', 20);

            $table->integer('credit_hour');

            // Study Year: Y1, Y2, Y3
            $table->string('year', 2);

            // Semester: S1, S2, S3
            $table->string('semester', 2);
        });
    }

    public function down(): void {
        Schema::dropIfExists('courses');
    }
};
