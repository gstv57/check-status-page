<?php

use App\Models\System;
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
        Schema::create('system_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(System::class)->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('path', 2048);
            $table->timestamps();

            $table->unique(['system_id', 'name']);
            $table->index('path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_routes');
    }
};
