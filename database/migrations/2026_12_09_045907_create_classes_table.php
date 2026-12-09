<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classes', function (Blueprint $table) {

            $table->increments('class_id');

            $table->string('class_name', 100);

            $table->string('section', 20);

            $table->integer('capacity');

            $table->integer('lecturer_id');

            $table->string('status', 20);

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classes');
    }
};