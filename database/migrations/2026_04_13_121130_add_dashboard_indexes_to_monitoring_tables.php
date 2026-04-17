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
        Schema::table('monitor_runs', function (Blueprint $table) {
            $table->index(['status', 'started_at'], 'monitor_runs_status_started_at_idx');
            $table->index(['status', 'finished_at'], 'monitor_runs_status_finished_at_idx');
        });

        Schema::table('monitor_results', function (Blueprint $table) {
            $table->index(['is_success', 'started_at'], 'monitor_results_is_success_started_at_idx');
            $table->index(['started_at', 'status_code'], 'monitor_results_started_at_status_code_idx');
            $table->index(['started_at', 'route_name', 'path'], 'monitor_results_started_at_route_name_path_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('monitor_results', function (Blueprint $table) {
            $table->dropIndex('monitor_results_started_at_route_name_path_idx');
            $table->dropIndex('monitor_results_started_at_status_code_idx');
            $table->dropIndex('monitor_results_is_success_started_at_idx');
        });

        Schema::table('monitor_runs', function (Blueprint $table) {
            $table->dropIndex('monitor_runs_status_finished_at_idx');
            $table->dropIndex('monitor_runs_status_started_at_idx');
        });
    }
};
