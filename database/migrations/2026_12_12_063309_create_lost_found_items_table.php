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
        Schema::create('lost_found_items', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->id();
            $table->string('item_code', 30)->unique();
            $table->foreignId('reporter_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('locations')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->enum('type', ['lost', 'found']);
            $table->string('item_name', 150);
            $table->text('public_description');
            $table->date('incident_date');
            $table->string('storage_location', 200)->nullable();
            $table->string('item_photo_path')->nullable();
            $table->enum('status', [
                'dicari',
                'diamankan_di_sarpras',
                'proses_klaim',
                'sudah_dikembalikan',
            ])->default('dicari');
            $table->timestamps();

            $table->index(['type', 'status', 'created_at']);
            $table->index(['reporter_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lost_found_items');
    }
};
