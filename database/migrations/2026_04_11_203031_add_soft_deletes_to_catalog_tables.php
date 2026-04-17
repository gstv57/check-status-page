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
        Schema::table('systems', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('system_routes', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('entities', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('monitors', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('entities', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('system_routes', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('systems', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
