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
        Schema::create('monitor_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monitor_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('system_route_id')->nullable()->constrained()->nullOnDelete();
            $table->string('route_name');
            $table->string('path', 2048);
            $table->text('full_url');
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->unsignedInteger('response_time_ms')->nullable();
            $table->boolean('is_success')->default(false)->index();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->text('final_url')->nullable();
            $table->string('error_type')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['monitor_run_id', 'status_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monitor_results');
    }
};
