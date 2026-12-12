<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void {
        Schema::create('classes', function (Blueprint $table) {

            $table->increments('class_id');

            $table->unsignedInteger('course_id');

            $table->string('section', 20);

            $table->string('class_group', 10);

            $table->integer('capacity');

            $table->integer('lecturer_id');

            $table->string('status', 20);

            $table->foreign('course_id')
                    ->references('course_id')
                    ->on('courses')
                    ->onDelete('restrict')
                    ->onUpdate('cascade');

            $table->unique([
                'course_id',
                'section',
                'class_group'
            ]);
        });
    }

    public function down(): void {
        Schema::dropIfExists('classes');
    }
};
