<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void {


        Schema::create('enrollment_plans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')
                    ->constrained('users')
                    ->restrictOnDelete();

            $table->unsignedTinyInteger('study_year');
            $table->unsignedTinyInteger('semester');

            $table->string('status', 20)->default('draft');

            $table->timestamp('expires_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();

            $table->json('timetable_snapshot')->nullable();
            $table->unsignedSmallInteger('confirmed_credit_hours')
                    ->nullable();

            $table->timestamps();

            $table->unique(
                    ['student_id', 'study_year', 'semester'],
                    'enrollment_student_term_unique'
            );

            $table->index(
                    ['status', 'expires_at'],
                    'enrollment_plan_expiry_index'
            );
        });

        Schema::create('enrollment_selections', function (Blueprint $table) {
            $table->id();

            $table->foreignId('enrollment_plan_id')
                    ->constrained('enrollment_plans')
                    ->cascadeOnDelete();

            $table->unsignedInteger('course_id');
            $table->unsignedInteger('class_id');

            $table->string('section', 20);

            $table->timestamps();

            $table->foreign('course_id')
                    ->references('course_id')
                    ->on('courses')
                    ->restrictOnDelete();

            $table->foreign('class_id')
                    ->references('class_id')
                    ->on('classes')
                    ->restrictOnDelete();

            $table->unique(
                    ['enrollment_plan_id', 'course_id', 'section'],
                    'enrollment_course_section_unique'
            );
        });
    }

    public function down(): void {
        Schema::dropIfExists('enrollment_selections');
        Schema::dropIfExists('enrollment_plans');
    }
};
