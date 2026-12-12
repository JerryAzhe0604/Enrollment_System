<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)
                    ->default('student')
                    ->index();

            $table->string('account_status', 20)
                    ->default('active')
                    ->index();

            $table->string('university_id', 40)
                    ->nullable()
                    ->unique();

            $table->string('phone', 30)->nullable();
            $table->boolean('enrollment_eligible')->nullable();
            $table->string('eligibility_reason', 500)->nullable();
            $table->timestamp('password_set_at')->nullable();
            $table->unsignedInteger('auth_version')->default(1);
        });

        Schema::create('account_change_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('actor_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

            $table->foreignId('subject_user_id')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();

            $table->string('actor_name', 100);
            $table->string('subject_name', 100);
            $table->string('action', 60)->index();
            $table->json('old_values');
            $table->json('new_values');
            $table->string('reason', 500);
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void {
        Schema::dropIfExists('account_change_logs');

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['university_id']);

            $table->dropColumn([
                'role',
                'account_status',
                'university_id',
                'phone',
                'enrollment_eligible',
                'eligibility_reason',
                'password_set_at',
                'auth_version',
            ]);
        });
    }
};
