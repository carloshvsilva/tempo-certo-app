<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('plural')->nullable();
            $table->string('emoji', 16)->default('✨');
            $table->unsignedInteger('minutes_per_unit')->default(5);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('emoji', 16)->default('⭐');
            $table->enum('type', ['obligation', 'bonus'])->default('obligation');
            $table->enum('period', ['morning', 'afternoon', 'evening', 'anytime'])->default('morning');
            $table->decimal('points', 8, 2)->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('task_daily_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->date('log_date');
            $table->enum('status', ['pending', 'waiting_approval', 'approved', 'dismissed'])->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['task_id', 'log_date']);
        });

        Schema::create('rewards', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('emoji', 16)->default('🎁');
            $table->unsignedInteger('duration_minutes')->default(30);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('infractions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('emoji', 16)->default('⚠️');
            $table->decimal('points_penalty', 8, 2)->default(2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->enum('entry_type', ['task_approved', 'infraction', 'reward_redeemed', 'manual_adjustment', 'info']);
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('short_label');
            $table->string('description');
            $table->string('emoji', 16)->default('📌');
            $table->decimal('amount_points', 10, 2)->default(0);
            $table->integer('total_minutes')->default(0);
            $table->string('currency_name_snapshot');
            $table->string('currency_plural_snapshot')->nullable();
            $table->string('currency_emoji_snapshot', 16)->default('✨');
            $table->unsignedInteger('minutes_per_unit_snapshot')->default(5);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('timer_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reward_id')->nullable()->constrained('rewards')->nullOnDelete();
            $table->string('label');
            $table->string('emoji', 16)->default('⏱️');
            $table->unsignedInteger('duration_minutes');
            $table->timestamp('started_at');
            $table->timestamp('ends_at');
            $table->timestamp('paused_at')->nullable();
            $table->integer('remaining_seconds_when_paused')->nullable();
            $table->enum('status', ['running', 'paused', 'finished'])->default('running');
            $table->timestamps();
        });

        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('timer_sessions');
        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('infractions');
        Schema::dropIfExists('rewards');
        Schema::dropIfExists('task_daily_logs');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('currencies');
    }
};
