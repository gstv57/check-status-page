<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->string('route_scope', 20)->default('all')->after('schedule_type');
        });

        DB::table('monitors')
            ->whereIn('id', DB::table('monitor_system_route')->select('monitor_id')->distinct())
            ->update(['route_scope' => 'selected']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->dropColumn('route_scope');
        });
    }
};
