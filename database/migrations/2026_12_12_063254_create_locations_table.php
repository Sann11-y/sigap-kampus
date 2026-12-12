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
        Schema::create('locations', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id();
            $table->string('building_name', 100);
            $table->string('floor', 50);
            $table->string('room_name', 150);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['building_name', 'floor', 'room_name']);
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
