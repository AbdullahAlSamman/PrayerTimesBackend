<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Production's table came from an SQL dump imported by hand, so it may exist with no
        // row in `migrations`. Never try to recreate it.
        if (Schema::hasTable('prayers')) {
            return;
        }

        Schema::create('prayers', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prayers');
    }
};
