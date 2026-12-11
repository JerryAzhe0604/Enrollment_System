<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {

        // One enrolment plan per student, year and semester.
        Schema::create('enrollment_plans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->unsignedTinyInteger('study_year');
            $table->unsignedTinyInteger('semester');

            // draft or confirmed
            $table->string('status', 20)->default('draft');

            // Starts when the student first reserves a seat.
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();

            // Preserve the final timetable after confirmation.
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

        // Each selection reserves one seat in a class group.
        Schema::create('enrollment_selections', function (Blueprint $table) {
            $table->id();

            $table->foreignId('enrollment_plan_id')
                ->constrained('enrollment_plans')
                ->cascadeOnDelete();

            // Match the existing unsigned integer primary keys.
            $table->unsignedInteger('course_id');
            $table->unsignedInteger('class_id');

            // Lecture, Practical or Tutorial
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

            // Only one group for each class type of a course.
            $table->unique(
                ['enrollment_plan_id', 'course_id', 'section'],
                'enrollment_course_section_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollment_selections');
        Schema::dropIfExists('enrollment_plans');

    }
};