<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void {
        Schema::create('class_schedules', function (Blueprint $table) {

            $table->increments('schedule_id');

            $table->unsignedInteger('class_id');

            // First date of the 13-week class schedule
            $table->date('start_date');

            $table->string('day', 15);

            $table->time('start_time');

            $table->string('classroom', 30);

            $table->string('status', 20)
                    ->default('Active');

            $table->foreign('class_id')
                    ->references('class_id')
                    ->on('classes')
                    ->restrictOnDelete()
                    ->cascadeOnUpdate();
        });
    }

    public function down(): void {
        Schema::dropIfExists('class_schedules');
    }
};
