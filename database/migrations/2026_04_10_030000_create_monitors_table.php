<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('monitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entity_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('mode', 20);
            $table->string('local_base_url', 2048)->nullable();
            $table->string('schedule_type', 20);
            $table->unsignedInteger('interval_minutes')->nullable();
            $table->unsignedSmallInteger('timeout_seconds')->default(config('monitoring.default_timeout_seconds'));
            $table->unsignedSmallInteger('expected_status_from')->default(config('monitoring.default_expected_status_from'));
            $table->unsignedSmallInteger('expected_status_to')->default(config('monitoring.default_expected_status_to'));
            $table->boolean('is_active')->default(true);
            $table->timestamp('next_run_at')->nullable()->index();
            $table->timestamp('last_run_started_at')->nullable();
            $table->timestamp('last_run_finished_at')->nullable();
            $table->timestamps();

            $table->unique(['entity_id', 'name']);
            $table->index(['is_active', 'schedule_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monitors');
    }
};
